<?php
/**
 * This class controls how data moves in and out from events
 * While technically not really a controller, it is named as such
 *
 * - Saves the start of the first occurrence (wfe_sort_date) and the end of the last occurrence (wfe_end_date) of events,
 *   used for filtering upcoming and past events, and the occurrences themselves (see Controllers\Occurrences), used for
 *   sorting. Existing events are migrated in batches.
 * - Synchronizes events to other sites in a multisite network, if enabled in the options.
 */
namespace Waterfall_Events\Controllers;
use Waterfall_Events\Models\Schedule as Schedule;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Events extends \Waterfall_Events\Base {

    /**
     * The version of the saved event dates. Raise it to recalculate the dates of all events.
     */
    const DATES_VERSION = 2;

    /**
     * The number of events migrated per request
     */
    const MIGRATION_BATCH = 100;

    /**
     * Meta keys that are never copied to synchronized events
     */
    const SYNC_SKIP_META = ['_edit_lock', '_edit_last', '_thumbnail_id', '_wp_old_slug', '_wp_old_date', '_encloseme', '_pingme', '_wp_trash_meta_status', '_wp_trash_meta_time', 'wfe_location_icon'];

    /**
     * Checks if we are already syncing. Prevents infinite loops
     */
    private $syncing = false;

    /**
     * Registers our hooks. Is automatically performed upon initialization, as we extend the Base class
     */
    protected function register() {
        $this->actions = [
            ['init', 'register_meta'],
            ['wp_loaded', 'migrate_event_dates'],
            // After the meta boxes are saved, which happens on save_post with priority 10
            ['save_post', 'save_event', 15, 2]
        ];
    }

    /**
     * Registers our meta. The synchronisation targets are exposed in the REST API, so they are recognized by the block editor
     * and the values can be updated in JavaScript (see assets/scripts/wfe-admin.ts).
     */
    public function register_meta() {

        foreach( ['wfe_sort_date', 'wfe_end_date', 'wfe_recurring_open'] as $key ) {
            register_post_meta( 'events', $key, [
                'auth_callback'     => '__return_false', // Calculated on save, never set directly
                'show_in_rest'      => false,
                'single'            => true,
                'type'              => 'integer'
            ] );
        }

        if( ! is_multisite() || ! self::syncing_enabled() ) {
            return;
        }

        foreach( self::get_other_sites() as $site ) {
            register_post_meta( 'events', 'wfe_event_sync_target_' . $site->blog_id, [
                'auth_callback'     => function( $allowed, $meta_key, $post_id ) {
                    return current_user_can( 'edit_post', $post_id );
                },
                'sanitize_callback' => function( $value ) {
                    return $value ? (string) absint($value) : '';
                },
                'show_in_rest'      => true,
                'single'            => true,
                'type'              => 'string'
            ] );
        }

    }

    /**
     * Whether syncing events throughout a network is enabled
     *
     * @return bool
     */
    public static function syncing_enabled() {
        return is_multisite() && (bool) wfe_get_data( 'options', 'events_enable_syncing' );
    }

    /**
     * Returns the other sites in the network
     *
     * @return \WP_Site[]
     */
    public static function get_other_sites() {

        if( ! is_multisite() ) {
            return [];
        }

        $sites = get_sites( [
            'archived'      => 0,
            'deleted'       => 0,
            'number'        => (int) apply_filters( 'wfe_sync_max_sites', 100 ),
            'site__not_in'  => [get_current_blog_id()],
            'spam'          => 0
        ] );

        return is_array($sites) ? $sites : [];

    }

    /**
     * Saves the dates of an event: the start of the first and the end of the last occurrence as meta, and all occurrences
     * in the occurrences table. Events without a date get 0 as start and end, so they are still included when sorting by date.
     * Recurring events without an end are marked with wfe_recurring_open, so their occurrences are extended daily.
     *
     * @param int $id The post ID
     */
    public static function save_event_dates( $id ) {

        if( ! $id ) {
            return;
        }

        Schedule::flush( $id );

        $schedule       = Schedule::get( $id );
        $occurrences    = $schedule->get_occurrences();
        $range          = $schedule->get_range();

        foreach( ['wfe_sort_date' => $range['start'], 'wfe_end_date' => $range['end']] as $key => $value ) {
            if( get_post_meta($id, $key, true) === '' || (int) get_post_meta($id, $key, true) !== (int) $value ) {
                update_post_meta( $id, $key, (int) $value );
            }
        }

        if( $schedule->open ) {
            update_post_meta( $id, 'wfe_recurring_open', '1' );
        } else {
            delete_post_meta( $id, 'wfe_recurring_open' );
        }

        Occurrences::save( $id, $occurrences );

    }

    /**
     * Saves the dates and occurrences of existing events after an update, in batches of events per request.
     * A short lock prevents simultaneous requests from doing the same work.
     */
    public function migrate_event_dates() {

        global $wpdb;

        if( (int) get_option('wfe_dates_version') >= self::DATES_VERSION || ! Occurrences::is_ready() || get_transient('wfe_migrating_dates') ) {
            return;
        }

        set_transient( 'wfe_migrating_dates', 1, MINUTE_IN_SECONDS );

        // Visitors only carry a small batch, so their page loads are not slowed down much
        $batch  = is_admin() || wp_doing_cron() || ( defined('WP_CLI') && WP_CLI ) ? self::MIGRATION_BATCH : 10;
        $cursor = (int) get_option( 'wfe_dates_cursor' );
        $events = $wpdb->get_col( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'events' AND ID > %d ORDER BY ID ASC LIMIT %d",
            $cursor,
            $batch
        ) );

        foreach( $events as $id ) {
            self::save_event_dates( (int) $id );
        }

        if( count($events) < $batch ) {
            update_option( 'wfe_dates_version', self::DATES_VERSION );
            delete_option( 'wfe_dates_cursor' );
        } else {
            update_option( 'wfe_dates_cursor', (int) end($events), false );
        }

        delete_transient( 'wfe_migrating_dates' );

    }

    /**
     * Saves the dates of an event and synchronizes it to other sites
     *
     * @param int      $id   The ID of the saved post
     * @param \WP_Post $post The saved post
     */
    public function save_event( $id, $post ) {

        if( ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) || wp_is_post_revision($id) || wp_is_post_autosave($id) ) {
            return;
        }

        if( ! $post instanceof \WP_Post || $post->post_type !== 'events' ) {
            return;
        }

        // Saving the dates is required for sorting, so it also happens if posts are saved programmatically
        self::save_event_dates( $id );

        // Synchronized events are also saved, which should not synchronize them again
        if( $this->syncing || $post->post_status === 'auto-draft' || ! self::syncing_enabled() ) {
            return;
        }

        if( ! current_user_can('edit_post', $id) ) {
            return;
        }

        $this->sync_event( $id, $post );

    }

    /**
     * Synchronizes an event to the sites for which synchronisation is enabled in the event settings.
     * Taxonomies are not synchronized.
     *
     * @param int      $id   The ID of the event
     * @param \WP_Post $post The event
     */
    private function sync_event( $id, $post ) {

        $sites = [];

        foreach( self::get_other_sites() as $site ) {
            if( get_post_meta($id, 'wfe_event_sync_' . $site->blog_id, true) ) {
                $sites[] = $site;
            }
        }

        if( ! $sites ) {
            return;
        }

        // Read all data before switching, as attachments and meta are stored per site
        $featured_image = $this->get_attachment_data( (int) get_post_thumbnail_id($id) );
        $marker_image   = $this->get_attachment_data( (int) rtrim( (string) get_post_meta($id, 'wfe_location_icon', true), ',' ) );
        $meta           = [];

        foreach( (array) get_post_meta($id) as $key => $values ) {
            if( in_array($key, self::SYNC_SKIP_META, true) || strpos($key, 'wfe_event_sync_') === 0 || ! isset($values[0]) ) {
                continue;
            }
            $meta[$key] = maybe_unserialize( $values[0] );
        }

        $this->syncing = true;

        foreach( $sites as $site ) {

            $target_id = absint( get_post_meta($id, 'wfe_event_sync_target_' . $site->blog_id, true) );

            switch_to_blog( $site->blog_id );

            $synced_id = $this->sync_to_current_site( $post, $target_id, $meta, $featured_image, $marker_image );

            restore_current_blog();

            if( $synced_id && $synced_id !== $target_id ) {
                update_post_meta( $id, 'wfe_event_sync_target_' . $site->blog_id, (string) $synced_id );
            }

        }

        $this->syncing = false;

    }

    /**
     * Creates or updates the synchronized event on the current (switched) site
     *
     * @param \WP_Post   $post           The source event
     * @param int        $target_id      The ID of the synchronized event on this site, 0 to create one
     * @param array      $meta           The meta of the source event
     * @param array|bool $featured_image The data of the featured image
     * @param array|bool $marker_image   The data of the marker image
     *
     * @return int The ID of the synchronized event, or 0 if it could not be saved
     */
    private function sync_to_current_site( $post, $target_id, $meta, $featured_image, $marker_image ) {

        $target = $target_id ? get_post( $target_id ) : null;

        // A target that has been removed or is not an event is replaced by a new event
        if( ! $target || $target->post_type !== 'events' ) {
            $target_id = 0;
        }

        // The user should be able to edit events on the target site
        if( $target_id ? ! current_user_can('edit_post', $target_id) : ! current_user_can('edit_posts') ) {
            return 0;
        }

        $data = [
            'post_content'  => $post->post_content,
            'post_excerpt'  => $post->post_excerpt,
            'post_status'   => $post->post_status,
            'post_title'    => $post->post_title,
            'post_type'     => 'events'
        ];

        if( $target_id ) {
            $data['ID'] = $target_id;
        }

        // wp_insert_post expects slashed data
        $synced_id = wp_insert_post( wp_slash($data), true );

        if( is_wp_error($synced_id) || ! $synced_id ) {
            return 0;
        }

        foreach( $meta as $key => $value ) {
            if( in_array($key, ['wfe_sort_date', 'wfe_end_date', 'wfe_recurring_open'], true) ) {
                continue;
            }
            update_post_meta( $synced_id, $key, wp_slash($value) );
        }

        // The dates are calculated again, as the timezone of the site may differ
        self::save_event_dates( $synced_id );

        if( $featured_image ) {
            $featured_id = $this->upload_attachment( $featured_image );
            if( $featured_id ) {
                set_post_thumbnail( $synced_id, $featured_id );
            }
        }

        if( $marker_image ) {
            $marker_id = $this->upload_attachment( $marker_image );
            if( $marker_id ) {
                update_post_meta( $synced_id, 'wfe_location_icon', (string) $marker_id );
            }
        }

        return (int) $synced_id;

    }

    /**
     * Retrieves the attachment data that is needed to copy it to another site. Should be called on the site of the attachment.
     *
     * @param int $attachment_id The ID for the attachment
     * @return bool|array The attachment data, or false if there is no attachment
     */
    private function get_attachment_data( $attachment_id = 0 ) {

        if( ! $attachment_id ) {
            return false;
        }

        $attachment = get_post( $attachment_id );

        if( ! $attachment || $attachment->post_type !== 'attachment' ) {
            return false;
        }

        $file   = get_attached_file( $attachment_id );
        $url    = wp_get_attachment_url( $attachment_id );

        if( ! $url ) {
            return false;
        }

        return [
            'name'  => $attachment->post_name,
            'size'  => $file && file_exists($file) ? (int) filesize($file) : 0,
            'url'   => $url
        ];

    }

    /**
     * Returns the ID of an existing similar attachment on the current site, or sideloads the attachment
     *
     * @param array $attachment The attachment data, see get_attachment_data()
     * @return int The id of the attachment, or 0 if it could not be uploaded
     */
    private function upload_attachment( $attachment ) {

        $existing = get_page_by_path( $attachment['name'], OBJECT, 'attachment' );

        // If the sizes and names are similar, the file is most likely the same
        if( $existing ) {
            $file = get_attached_file( $existing->ID );
            if( $file && file_exists($file) && (int) filesize($file) === (int) $attachment['size'] ) {
                return (int) $existing->ID;
            }
        }

        if( ! function_exists('media_sideload_image') ) {
            require_once( ABSPATH . 'wp-admin/includes/media.php' );
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            require_once( ABSPATH . 'wp-admin/includes/image.php' );
        }

        $upload = media_sideload_image( $attachment['url'], 0, null, 'id' );

        return ! is_wp_error($upload) && is_numeric($upload) ? (int) $upload : 0;

    }

}
