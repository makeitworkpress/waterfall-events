<?php
/**
 * This class adapts the hooks in our index.php template in the Waterfall theme, so event archives can be displayed as
 * the default archive of the theme, an events list, a map or a calendar.
 *
 * The display and its settings are determined by the customizer settings in Layout > Events Archives (see config/customizer.php).
 * The settings of the theme for archives, such as the columns and image size, also apply to the default display and events list.
 */
namespace Waterfall_Events\Views;
use Waterfall_Events\Views\Components as Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Archive_Events extends \Waterfall_Events\Base {

    /**
     * Whether the posts of the archive should be replaced by our display
     * @access private
     */
    private $replace_posts = false;

    /**
     * Register our hooks and actions
     */
    protected function register() {

        $this->actions = [
            ['pre_get_posts', 'modify_query'],
            ['waterfall_before_archive_posts', 'render_subscribe', 5],
            ['waterfall_before_archive_posts', 'before_posts'],
            ['wfe_archive_display', 'render_display']
        ];

        $this->filters = [
            ['body_class', 'body_class'],
            ['waterfall_archive_posts_args', 'posts_args', 20],
            ['components_molecule_path', 'posts_template', 10, 2]
        ];

    }

    /**
     * Whether an archive with events is displayed, such as the events archive or the archive of an event category
     *
     * @return bool
     */
    private function is_events_archive() {

        if( is_admin() || is_search() || is_singular() || ! function_exists('wf_get_archive_post_type') ) {
            return false;
        }

        return is_post_type_archive('events') || is_tax( wfe_get_taxonomies() );

    }

    /**
     * Returns the display type for the archive
     *
     * @return string The display, either default, events, map or calendar
     */
    private function get_display() {

        $this->refresh_layout();

        $display = $this->layout['events_archive_display'];

        return in_array($display, ['default', 'events', 'map', 'calendar'], true) ? $display : 'default';

    }

    /**
     * Sorts the events and limits them to upcoming or past events in the main query of event archives
     *
     * @param \WP_Query $query The query
     */
    public function modify_query( $query ) {

        if( is_admin() || ! $query->is_main_query() || $query->is_search() ) {
            return;
        }

        if( ! $query->is_post_type_archive('events') && ! $query->is_tax( wfe_get_taxonomies() ) ) {
            return;
        }

        $this->refresh_layout();

        // A sorting given in the url, such as by the archive filter, takes precedence
        if( $this->layout['events_archive_sort'] && ! $query->get('orderby') ) {
            foreach( wfe_add_sort_query_args( [], $this->layout['events_archive_sort'] ) as $key => $value ) {
                $query->set( $key, $value );
            }
        }

        if( in_array($this->layout['events_archive_period'], ['upcoming', 'past'], true) ) {
            $args = wfe_add_period_query_args( ['meta_query' => $query->get('meta_query')], $this->layout['events_archive_period'] );
            $query->set( 'meta_query', $args['meta_query'] );
        }

    }

    /**
     * Adds classes for the archive display
     *
     * @param array $classes The body classes
     * @return array The body classes
     */
    public function body_class( $classes ) {

        if( $this->is_events_archive() ) {
            $classes[] = 'wfe-archive-display-' . $this->get_display();
        }

        return $classes;

    }

    /**
     * Modifies the arguments for the posts in event archives
     *
     * @param   array $args The arguments for the posts molecule, as set by the theme
     * @return  array $args The modified arguments
     */
    public function posts_args( $args ) {

        if( ! $this->is_events_archive() ) {
            return $args;
        }

        $display = $this->get_display();

        if( $display === 'default' ) {
            return $args;
        }

        // The map and calendar replace the posts, unless the list of events is displayed below them
        if( in_array($display, ['map', 'calendar'], true) && ! $this->layout['events_archive_list'] ) {
            $this->replace_posts = true;
            return $args;
        }

        /**
         * The events list uses the archive settings of the theme, such as the columns and the image size,
         * and adds the details of each event, such as the dates and location.
         */
        $events = new Components\Events( [
            'categories'    => (bool) $this->layout['events_archive_events_categories'],
            'date'          => (bool) $this->layout['events_archive_events_date'],
            'location'      => (bool) $this->layout['events_archive_events_location'],
            'price'         => (bool) $this->layout['events_archive_events_price'],
            'register'      => (bool) $this->layout['events_archive_events_register'],
            'tags'          => (bool) $this->layout['events_archive_events_tags']
        ], false );

        $args['attributes']['class']    = trim( (isset($args['attributes']['class']) ? $args['attributes']['class'] : '') . ' wfe-events' );
        $args['attributes']['itemtype'] = '';

        if( ! empty($args['post_properties']['attributes']['itemtype']) ) {
            $args['post_properties']['attributes']['itemtype'] = 'http://schema.org/Event';
            $args['post_properties']['attributes']['itemprop'] = '';
        }

        $args['post_properties']['blog_schema']  = false;
        $args['post_properties']['footer_atoms'] = $events->get_footer_atoms() + ( isset($args['post_properties']['footer_atoms']) && is_array($args['post_properties']['footer_atoms']) ? $args['post_properties']['footer_atoms'] : [] );

        return $args;

    }

    /**
     * Replaces the template of the posts molecule with our display, if the posts are replaced by a map or calendar
     *
     * @param string $path      The path to the template
     * @param string $component The name of the component
     *
     * @return string The path to the template
     */
    public function posts_template( $path, $component ) {

        if( $component !== 'posts' || ! $this->replace_posts ) {
            return $path;
        }

        // Only the posts molecule of the archive itself is replaced
        $this->replace_posts = false;

        return WFE_PATH . 'templates/archive/display.php';

    }

    /**
     * Renders links to subscribe to the events of the archive in a calendar application, if enabled in the customizer
     */
    public function render_subscribe() {

        if( ! $this->is_events_archive() || ! $this->layout['events_archive_subscribe'] ) {
            return;
        }

        $term   = is_tax( wfe_get_taxonomies() ) ? get_queried_object() : null;
        $url    = wfe_get_ical_url( 0, $term instanceof \WP_Term ? $term : null );

        if( ! $url ) {
            return;
        }

        $webcal = preg_replace( '/^https?:\/\//i', 'webcal://', $url );

        echo '<p class="wfe-subscribe">'
            . '<i class="far fa-calendar-plus" aria-hidden="true"></i>'
            . '<a href="' . esc_url( $webcal, ['webcal'] ) . '" rel="nofollow">' . esc_html__('Subscribe to these events in your calendar', 'wfe') . '</a>'
            . ' <a class="wfe-subscribe-download" href="' . esc_url( $url ) . '" rel="nofollow" download>' . esc_html__('Download (.ics)', 'wfe') . '</a>'
            . '</p>';

    }

    /**
     * Displays the map or calendar above the list of events
     */
    public function before_posts() {

        if( ! $this->is_events_archive() || ! $this->layout['events_archive_list'] ) {
            return;
        }

        if( in_array($this->get_display(), ['map', 'calendar'], true) ) {
            $this->render_display();
        }

    }

    /**
     * Renders the map or calendar for the archive
     */
    public function render_display() {

        $display    = $this->get_display();
        $tax_query  = [];
        $term       = get_queried_object();

        // Term archives only show the events of the term
        if( $term instanceof \WP_Term && in_array($term->taxonomy, wfe_get_taxonomies(), true) ) {
            $tax_query[] = ['taxonomy' => $term->taxonomy, 'field' => 'term_id', 'terms' => [$term->term_id], 'include_children' => true];
        }

        echo '<div class="wfe-archive-display wfe-archive-display-' . esc_attr($display) . '">';

        if( $display === 'map' ) {

            $filters = [];

            foreach( Components\Map::get_filter_labels() as $filter => $label ) {
                if( $this->layout['events_archive_map_filter_' . $filter] ) {
                    $filters[$filter] = $label;
                }
            }

            $map = new Components\Map( apply_filters( 'wfe_archive_map_params', [
                'center'        => [
                    'lat'           => is_numeric($this->layout['events_archive_map_lat']) ? (float) $this->layout['events_archive_map_lat'] : 52.090736,
                    'lng'           => is_numeric($this->layout['events_archive_map_lng']) ? (float) $this->layout['events_archive_map_lng'] : 5.121420
                ],
                'cluster'       => (bool) $this->layout['events_archive_map_cluster'],
                'clustersize'   => absint( $this->layout['events_archive_map_clustersize'] ) ? absint( $this->layout['events_archive_map_clustersize'] ) : 60,
                'filters'       => $filters,
                'fit'           => (bool) $this->layout['events_archive_map_fit'],
                'period'        => $this->layout['events_archive_period'],
                'styles'        => (string) $this->layout['events_archive_map_styles'],
                'tax_query'     => $tax_query,
                'zoom'          => (int) $this->layout['events_archive_map_zoom']
            ] ) );

            $output = $map->render( false );

            echo $output ? $output : '<p class="wfe-archive-none">' . esc_html__( 'No events with a location are found.', 'wfe' ) . '</p>';

        }

        if( $display === 'calendar' ) {

            $calendar = new Components\Calendar( apply_filters( 'wfe_archive_calendar_params', [
                'display'       => $this->layout['events_archive_calendar_display'],
                'locale'        => $this->layout['events_archive_calendar_locale'],
                'source'        => $this->layout['events_archive_calendar_source'],
                'tax_query'     => $tax_query
            ] ) );

            $calendar->render();

        }

        echo '</div>';

    }

}
