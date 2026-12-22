<?php
/**
 * Stores the occurrences of events in a table, so events can be sorted by their next occurrence in queries.
 *
 * Each site has its own table ({prefix}wfe_occurrences), with a row for each occurrence of an event: one for normal and
 * multiday events, and one for each date of recurring events. The table is filled when events are saved (see
 * Controllers\Events::save_event_dates()), and the occurrences of recurring events without an end are extended daily.
 *
 * Filtering on upcoming and past events uses the wfe_sort_date and wfe_end_date meta, which hold the start of the first and
 * the end of the last occurrence. Sorting by the next occurrence depends on the current time, so it uses this table.
 */
namespace Waterfall_Events\Controllers;
use Waterfall_Events\Models\Schedule as Schedule;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Occurrences extends \Waterfall_Events\Base {

    /**
     * The version of the table structure
     */
    const DB_VERSION = 1;

    /**
     * The name of the daily cron event
     */
    const CRON = 'wfe_daily';

    /**
     * Registers our hooks
     */
    protected function register() {

        $this->actions = [
            ['init', 'maybe_install', 1],
            ['init', 'schedule_cron'],
            ['before_delete_post', 'delete_event'],
            [self::CRON, 'extend_open_events']
        ];

        $this->filters = [
            ['posts_clauses', 'order_by_occurrence', 10, 2]
        ];

    }

    /**
     * Returns the name of the table for the current site
     *
     * @return string
     */
    public static function table() {
        global $wpdb;
        return $wpdb->prefix . 'wfe_occurrences';
    }

    /**
     * Whether the table of the current site is installed
     *
     * @return bool
     */
    public static function is_ready() {
        return (int) get_option( 'wfe_db_version' ) >= self::DB_VERSION;
    }

    /**
     * Whether events can be sorted with the table, which requires the occurrences of all existing events to be saved
     *
     * @return bool
     */
    public static function can_sort() {
        return self::is_ready() && (int) get_option( 'wfe_dates_version' ) >= Events::DATES_VERSION;
    }

    /**
     * Installs the table if needed. Runs on every site, as each site has its own table.
     */
    public function maybe_install() {

        if( ! self::is_ready() ) {
            self::install();
        }

    }

    /**
     * Creates or updates the table
     */
    public static function install() {

        global $wpdb;

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );

        $table = self::table();

        dbDelta( "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id bigint(20) unsigned NOT NULL,
  start_utc bigint(20) NOT NULL,
  end_utc bigint(20) NOT NULL,
  all_day tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY event_start (event_id,start_utc),
  KEY start_utc (start_utc),
  KEY end_utc (end_utc)
) {$wpdb->get_charset_collate()};" );

        if( $wpdb->get_var( $wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)) ) === $table ) {
            update_option( 'wfe_db_version', self::DB_VERSION );
            // Occurrences are filled by the migration of event dates
            delete_option( 'wfe_dates_version' );
        }

    }

    /**
     * Replaces the occurrences of an event
     *
     * @param int   $id          The ID of the event
     * @param array $occurrences The occurrences, see Schedule::get_occurrences()
     */
    public static function save( $id, $occurrences ) {

        global $wpdb;

        if( ! self::is_ready() ) {
            return;
        }

        $table = self::table();

        $wpdb->delete( $table, ['event_id' => (int) $id], ['%d'] );

        foreach( array_chunk($occurrences, 100) as $chunk ) {

            $values = [];

            foreach( $chunk as $occurrence ) {
                $values[] = $wpdb->prepare( '(%d, %d, %d, %d)', $id, $occurrence['start'], $occurrence['end'], $occurrence['all_day'] ? 1 : 0 );
            }

            $wpdb->query( "INSERT INTO {$table} (event_id, start_utc, end_utc, all_day) VALUES " . implode(', ', $values) );

        }

    }

    /**
     * Removes the occurrences of a deleted event
     *
     * @param int $id The ID of the deleted post
     */
    public function delete_event( $id ) {

        global $wpdb;

        if( self::is_ready() && get_post_type($id) === 'events' ) {
            $wpdb->delete( self::table(), ['event_id' => (int) $id], ['%d'] );
        }

    }

    /**
     * Schedules the daily extension of recurring events
     */
    public function schedule_cron() {

        if( ! wp_next_scheduled(self::CRON) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
        }

    }

    /**
     * Extends the occurrences of recurring events that continue after the horizon, as the horizon moves with time
     */
    public function extend_open_events() {

        $events = get_posts( [
            'fields'            => 'ids',
            'meta_query'        => [
                'open'  => ['key' => 'wfe_recurring_open', 'value' => '1'],
                'end'   => ['key' => 'wfe_end_date', 'type' => 'NUMERIC']
            ],
            'no_found_rows'     => true,
            'post_status'       => 'any',
            'post_type'         => 'events',
            'posts_per_page'    => (int) apply_filters( 'wfe_extend_max_events', 500 ),
            'suppress_filters'  => true,
            // The series with the earliest last occurrence first, as those have not been extended yet, so each series gets its turn
            'orderby'           => ['end' => 'ASC']
        ] );

        foreach( $events as $id ) {
            Events::save_event_dates( $id );
        }

    }

    /**
     * Sorts events by their next occurrence, or by their last occurrence if they have ended.
     * Applies to queries with the wfe_event_order query variable, see wfe_add_sort_query_args().
     *
     * @param array     $clauses The clauses of the query
     * @param \WP_Query $query   The query
     *
     * @return array The clauses
     */
    public function order_by_occurrence( $clauses, $query ) {

        global $wpdb;

        $order = strtoupper( (string) $query->get('wfe_event_order') );

        if( ! in_array($order, ['ASC', 'DESC'], true) || ! self::can_sort() ) {
            return $clauses;
        }

        $now    = time();
        $table  = self::table();
        $id     = "{$wpdb->posts}.ID";

        // Correlated subqueries use the event_start index and only read the occurrences of the matched events
        $next   = "(SELECT MIN(start_utc) FROM {$table} WHERE event_id = {$id} AND end_utc >= {$now})";
        $last   = "(SELECT MAX(start_utc) FROM {$table} WHERE event_id = {$id})";

        $clauses['orderby'] = "COALESCE({$next}, {$last}, 0) {$order}, {$id} {$order}";

        return $clauses;

    }

}
