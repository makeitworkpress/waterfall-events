<?php
/**
 * Serves iCalendar files, by adding ?wfe-ical=1 to the url of:
 *
 * - A single event, which downloads that event.
 * - The events archive or the archive of an event category, tag, location or organizer, which returns a feed of the upcoming
 *   (and recently ended) events in that archive. Calendar applications can subscribe to it with a webcal:// url.
 *
 * ?wfe-ical=feed on the home url returns the feed of all events, if the post type does not have an archive.
 * See wfe_get_ical_url() for the urls.
 */
namespace Waterfall_Events\Controllers;
use Waterfall_Events\Models\Ical as Ical_Model;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Ical extends \Waterfall_Events\Base {

    /**
     * Registers our hooks
     */
    protected function register() {
        $this->actions = [
            ['template_redirect', 'maybe_output', 5],
            // Cached feeds are refreshed when an event or one of its terms changes
            ['save_post_events', 'flush_cache'],
            ['deleted_post', 'flush_post_cache', 10, 2],
            ['set_object_terms', 'flush_terms_cache', 10, 4],
            ['edited_term', 'flush_term_cache', 10, 3],
            ['delete_term', 'flush_term_cache', 10, 3]
        ];
    }

    /**
     * The option that holds the version of the cached feeds. Raising it invalidates all cached feeds of a site.
     */
    const CACHE_VERSION_OPTION = 'wfe_ical_cache_version';

    /**
     * Invalidates the cached feeds of the current site
     */
    public function flush_cache() {

        global $wpdb;

        update_option( self::CACHE_VERSION_OPTION, (int) get_option(self::CACHE_VERSION_OPTION, 0) + 1 );

        // Without a persistent object cache, transients are stored as options, so the outdated feeds are removed right away
        if( ! wp_using_ext_object_cache() ) {
            $wpdb->query( $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                $wpdb->esc_like('_transient_wfe_ical_') . '%',
                $wpdb->esc_like('_transient_timeout_wfe_ical_') . '%'
            ) );
        }

    }

    /**
     * Invalidates the cached feeds when an event is deleted
     *
     * @param int           $post_id The ID of the deleted post
     * @param \WP_Post|null $post    The deleted post
     */
    public function flush_post_cache( $post_id, $post = null ) {
        if( $post instanceof \WP_Post && $post->post_type === 'events' ) {
            $this->flush_cache();
        }
    }

    /**
     * Invalidates the cached feeds when the terms of an event change
     *
     * @param int    $object_id The ID of the object
     * @param array  $terms     The terms
     * @param array  $tt_ids    The term taxonomy IDs
     * @param string $taxonomy  The taxonomy
     */
    public function flush_terms_cache( $object_id, $terms, $tt_ids, $taxonomy ) {
        if( in_array($taxonomy, wfe_get_taxonomies(), true) ) {
            $this->flush_cache();
        }
    }

    /**
     * Invalidates the cached feeds when one of our terms is edited or deleted, as names and locations are part of the feeds
     *
     * @param int    $term_id  The ID of the term
     * @param int    $tt_id    The term taxonomy ID
     * @param string $taxonomy The taxonomy
     */
    public function flush_term_cache( $term_id, $tt_id, $taxonomy ) {
        if( in_array($taxonomy, wfe_get_taxonomies(), true) ) {
            $this->flush_cache();
        }
    }

    /**
     * Whether the maintenance or coming soon mode of Elementor applies to the current visitor. This mirrors the conditions of
     * Elementor's Maintenance_Mode::template_redirect(), which runs later on template_redirect than our feeds do.
     *
     * @return bool
     */
    private function in_maintenance_mode() {

        $active = class_exists('\Elementor\Plugin', false) && get_option('elementor_maintenance_mode_mode') && get_option('elementor_maintenance_mode_template_id');

        if( $active ) {

            $exclude_mode = get_option( 'elementor_maintenance_mode_exclude_mode', [] );

            if( apply_filters('elementor/maintenance_mode/is_login_page', false) ) {
                $active = false;
            } elseif( $exclude_mode === 'logged_in' && is_user_logged_in() ) {
                $active = false;
            } elseif( $exclude_mode === 'custom' ) {

                $roles = (array) wp_get_current_user()->roles;

                if( is_multisite() && is_super_admin() ) {
                    $roles[] = 'super_admin';
                }

                if( array_intersect( $roles, (array) get_option('elementor_maintenance_mode_exclude_roles', []) ) ) {
                    $active = false;
                }

            }

        }

        return (bool) apply_filters( 'wfe_ical_maintenance_mode', $active );

    }

    /**
     * Outputs an iCalendar file if requested
     */
    public function maybe_output() {

        if( ! isset($_GET['wfe-ical']) ) {
            return;
        }

        $request = sanitize_key( wp_unslash($_GET['wfe-ical']) );

        // Visitors that see the maintenance page should not be able to read the events through the feeds
        if( $this->in_maintenance_mode() ) {
            return;
        }

        if( is_singular('events') ) {

            $post = get_queried_object();

            if( ! $post instanceof \WP_Post || post_password_required($post) ) {
                return;
            }

            $this->output( Ical_Model::build([$post->ID]), sanitize_file_name($post->post_name ? $post->post_name : 'event-' . $post->ID) . '.ics', true );

        }

        $term = is_tax( wfe_get_taxonomies() ) ? get_queried_object() : null;

        // Feeds are only served for the events archive, the archives of our terms and, as ?wfe-ical=feed, on the home page
        if( ! $term && ! is_post_type_archive('events') && ! ( $request === 'feed' && ( is_front_page() || is_home() ) ) ) {
            return;
        }

        $args = [
            'fields'            => 'ids',
            'has_password'      => false,
            'no_found_rows'     => true,
            'post_status'       => 'publish',
            'post_type'         => 'events',
            'posts_per_page'    => (int) apply_filters( 'wfe_ical_max_events', 500 ),
            'suppress_filters'  => true,
            // Upcoming events, and events that ended in the last month, so they do not disappear from calendars right away
            // The cutoff is rounded to the start of the day (UTC), so the cache key below stays the same during the day
            'meta_query'        => [['key' => 'wfe_end_date', 'value' => (int) ( floor(time() / DAY_IN_SECONDS) * DAY_IN_SECONDS ) - MONTH_IN_SECONDS, 'compare' => '>=', 'type' => 'NUMERIC']]
        ];

        if( $term instanceof \WP_Term ) {
            $args['tax_query'] = [['taxonomy' => $term->taxonomy, 'field' => 'term_id', 'terms' => [$term->term_id], 'include_children' => true]];
        }

        $args   = apply_filters( 'wfe_ical_feed_args', $args, $term );

        /**
         * Feeds are public and expensive to build, so they are cached for an hour. The key includes a version that is raised when
         * an event or one of its terms changes (see flush_cache()), so a saved event refreshes the feed, and the day, as events
         * that ended more than a month ago drop out. The last changed time of posts is not used, as that changes on every request
         * without a persistent object cache, which created a new transient for every request.
         */
        $key    = 'wfe_ical_' . md5( wp_json_encode([$args, (int) get_option(self::CACHE_VERSION_OPTION, 0), gmdate('Y-m-d'), get_locale()]) );
        $feed   = get_transient( $key );

        if( ! is_string($feed) ) {
            $name   = get_bloginfo('name') . ' - ' . ( $term instanceof \WP_Term ? $term->name : __('Events', 'wfe') );
            $feed   = Ical_Model::build( get_posts($args), html_entity_decode($name, ENT_QUOTES, get_bloginfo('charset')) );
            set_transient( $key, $feed, (int) apply_filters('wfe_ical_cache_time', HOUR_IN_SECONDS) );
        }

        $this->output( $feed, 'events.ics', false );

    }

    /**
     * Sends an iCalendar file and stops the request
     *
     * @param string $calendar The calendar
     * @param string $filename The name of the file
     * @param bool   $download Whether the file is downloaded, or shown inline for subscriptions
     */
    private function output( $calendar, $filename, $download ) {

        nocache_headers();

        header( 'Content-Type: text/calendar; charset=utf-8' );
        header( 'Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"' );
        header( 'X-Robots-Tag: noindex, nofollow' );

        echo $calendar; // The calendar is escaped by the iCalendar model, it is not HTML
        exit;

    }

}
