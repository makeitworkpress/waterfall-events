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
            ['template_redirect', 'maybe_output', 5]
        ];
    }

    /**
     * Outputs an iCalendar file if requested
     */
    public function maybe_output() {

        if( ! isset($_GET['wfe-ical']) ) {
            return;
        }

        $request = sanitize_key( wp_unslash($_GET['wfe-ical']) );

        if( is_singular('events') ) {

            $post = get_queried_object();

            if( ! $post instanceof \WP_Post || post_password_required($post) ) {
                return;
            }

            $this->output( Ical_Model::build([$post->ID]), sanitize_file_name($post->post_name ? $post->post_name : 'event-' . $post->ID) . '.ics', true );

        }

        $term = is_tax( wfe_get_taxonomies() ) ? get_queried_object() : null;

        if( ! $term && ! is_post_type_archive('events') && $request !== 'feed' ) {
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
            'meta_query'        => [['key' => 'wfe_end_date', 'value' => time() - MONTH_IN_SECONDS, 'compare' => '>=', 'type' => 'NUMERIC']]
        ];

        if( $term instanceof \WP_Term ) {
            $args['tax_query'] = [['taxonomy' => $term->taxonomy, 'field' => 'term_id', 'terms' => [$term->term_id], 'include_children' => true]];
        }

        $args   = apply_filters( 'wfe_ical_feed_args', $args, $term );

        /**
         * Feeds are public and expensive to build, so they are cached for an hour. The key includes the last change of any post,
         * so a saved event refreshes the feed, and the day, as events that ended more than a month ago drop out.
         */
        $key    = 'wfe_ical_' . md5( wp_json_encode([$args, wp_cache_get_last_changed('posts'), gmdate('Y-m-d'), get_locale()]) );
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
