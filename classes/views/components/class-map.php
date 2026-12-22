<?php
/**
 * Displays events in a (Google) map, with optional filters and marker clustering
 */
namespace Waterfall_Events\Views\Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Map extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Events Map',
        'description'   => 'Displays events in a map, which can be filtered by country, category and tag.',
        'icon'          => 'location-alt',
        'keywords'      => ['map', 'google', 'events', 'locations']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'filters'           => self::part( __('Filters', 'wfe'), '.wfe-map-filters select', self::PART_BUTTON ),
            'map'               => self::part( __('Map', 'wfe'), '.wfe-map-canvas', ['border'] ),
            'popup'             => self::part( __('Popup', 'wfe'), '.wfe-map-info-window', self::PART_TEXT ),
            'popup-titles'      => self::part( __('Popup Titles', 'wfe'), '.wfe-map-info-window h3, .wfe-map-info-window h3 a', self::PART_TEXT ),
            'popup-description' => self::part( __('Popup Description', 'wfe'), '.wfe-map-info-window-description', self::PART_TEXT ),
            'popup-meta'        => self::part( __('Popup Details', 'wfe'), '.wfe-map-info-window-meta, .wfe-map-info-window-locality, .wfe-map-info-window-dates', self::PART_TEXT ),
            'status'            => self::part( __('Status', 'wfe'), '.wfe-status', self::PART_BUTTON )
        ] + self::icon_register_parts();
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'lat'                   => ['type' => 'number', 'default' => 52.090736, 'min' => -90, 'max' => 90],
            'lng'                   => ['type' => 'number', 'default' => 5.121420, 'min' => -180, 'max' => 180],
            'zoom'                  => ['type' => 'integer', 'default' => 11, 'min' => 0, 'max' => 20],
            'fit'                   => ['type' => 'boolean', 'default' => false],             // Fit the map to the markers
            'cluster'               => ['type' => 'boolean', 'default' => false],
            'clustersize'           => ['type' => 'integer', 'default' => 60, 'min' => 1, 'max' => 200],
            'filter_country'        => ['type' => 'boolean', 'default' => true],
            'filter_categories'     => ['type' => 'boolean', 'default' => false],
            'filter_tags'           => ['type' => 'boolean', 'default' => false],
            'country_label'         => ['type' => 'string', 'default' => ''],
            'categories_label'      => ['type' => 'string', 'default' => ''],
            'tags_label'            => ['type' => 'string', 'default' => ''],
            'categories'            => ['type' => 'array', 'items' => 'integer', 'default' => []],    // Only show events in these categories
            'tags'                  => ['type' => 'array', 'items' => 'integer', 'default' => []],    // Only show events with these tags
            'period'                => ['type' => 'string', 'default' => 'all', 'enum' => ['all', 'upcoming', 'past']],
            'height'                => ['type' => 'integer', 'default' => 0, 'min' => 0, 'max' => 2000],  // The height in pixels, 0 for the default
            'styles'                => ['type' => 'string', 'default' => '', 'format' => 'json']        // JSON styles, for example from Snazzy Maps
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        $params = [
            'categories'    => $attributes['categories'],
            'center'        => ['lat' => $attributes['lat'], 'lng' => $attributes['lng']],
            'cluster'       => $attributes['cluster'],
            'clustersize'   => $attributes['clustersize'],
            'filters'       => [],
            'fit'           => $attributes['fit'],
            'height'        => $attributes['height'],
            'period'        => $attributes['period'],
            'styles'        => $attributes['styles'],
            'tags'          => $attributes['tags'],
            'zoom'          => $attributes['zoom']
        ];

        foreach( self::get_filter_labels() as $filter => $label ) {
            if( $attributes['filter_' . $filter] ) {
                $params['filters'][$filter] = $attributes[$filter . '_label'] !== '' ? $attributes[$filter . '_label'] : $label;
            }
        }

        return $params;

    }

    /**
     * Returns the default labels for the filters, which are shown as the first option for each filter
     *
     * @return array
     */
    public static function get_filter_labels() {
        return [
            'country'       => __('All countries', 'wfe'),
            'categories'    => __('All categories', 'wfe'),
            'tags'          => __('All tags', 'wfe')
        ];
    }

    protected function initialize() {

        $this->params = wp_parse_args( $this->params, [
            'categories'    => [],      // Only show events in these categories (term ids)
            'center'        => ['lat' => 52.090736, 'lng' => 5.121420],
            'cluster'       => false,   // Whether to cluster markers or not
            'clusterip'     => (string) wf_get_data('options', 'events_cluster_icon_path'), // Path to the custom cluster icons including trailing slash; icons should be named m1.png, m2.png, m3.png, m4.png, m5.png respectively and have similar sizes
            'clustersize'   => 60,      // The grid size of clusters. The lower, the later markers get clustered.
            'fit'           => false,   // Fits map to markers by default
            'filters'       => ['country' => __('All countries', 'wfe')], // categories, country, tags
            'height'        => 0,       // The height of the map in pixels, 0 for the default height
            'id'            => 'wfe-map-' . wp_unique_id(), // Unique ID for the map
            'markers'       => [],      // Custom markers, see get_markers() for the format
            'period'        => 'all',   // all, upcoming or past events
            'styles'        => '',      // JSON styles (for example from snazzy maps), which allows custom map styling
            'tags'          => [],      // Only show events with these tags (term ids)
            'tax_query'     => [],      // Additional taxonomy queries, such as for the term of an archive
            'zoom'          => 11
        ] );

    }

    /**
     * Formats the details
     */
    protected function format() {

        if( ! $this->params['markers'] ) {
            $this->params['markers'] = $this->get_markers();
        }

        $this->params['id'] = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $this->params['id'] );

        if( ! $this->params['id'] ) {
            $this->params['id'] = 'wfe-map-' . wp_unique_id();
        }

        // Without markers, there is no map. Editors get a hint in the block editor and Elementor.
        if( ! $this->params['markers'] ) {
            return;
        }

        $this->props = [
            'config'    => $this->get_config(),
            'filters'   => [],
            'height'    => absint( $this->params['height'] ),
            'id'        => $this->params['id']
        ];

        /**
         * Prepares our filters
         */
        foreach( (array) $this->params['filters'] as $filter => $label ) {

            if( $filter === 'categories' || $filter === 'tags' ) {

                $terms = get_terms( ['fields' => 'id=>name', 'hide_empty' => true, 'taxonomy' => $filter === 'tags' ? 'events_tag' : 'events_category'] );

                if( is_array($terms) && $terms ) {
                    $this->props['filters'][$filter] = ['label' => $label, 'values' => $terms];
                }

            }

            if( $filter === 'country' ) {

                $countries = [];

                foreach( $this->params['markers'] as $marker ) {
                    if( ! empty($marker['country']) ) {
                        $countries[$marker['country']] = $marker['country'];
                    }
                }

                if( $countries ) {
                    uasort( $countries, 'strcoll' );
                    $this->props['filters']['country'] = ['label' => $label, 'values' => $countries];
                }

            }

        }

        /**
         * Enqueues the google map script from WP-Components (integrated into the parent theme) and our markercluster script
         */
        if( ! wp_script_is('google-maps-js') && apply_filters('components_maps_script', true) ) {
            wp_enqueue_script( 'google-maps-js' );
        }

        if( $this->params['cluster'] ) {
            wp_enqueue_script( 'wfe-markercluster' );
        }

        wp_enqueue_script( 'wfe-scripts' );

    }

    /**
     * Retrieves the markers for all events with coordinates
     *
     * Format: ['categories' => [term ids], 'country' => '', 'icon' => '', 'lat' => 0, 'lng' => 0, 'tags' => [term ids], 'infoWindow' => [
     * 'buttonLabel', 'buttonLink', 'categories', 'city', 'country', 'dates' => [['endDate', 'endTime', 'startDate', 'startTime', 'title']],
     * 'description', 'eventLink', 'locationName', 'number', 'postalCode', 'street', 'tags', 'title']]
     *
     * The values are not escaped, as they are escaped by the script that builds the info windows.
     *
     * @return array The markers
     */
    private function get_markers() {

        $markers    = [];
        $args       = self::filter_query_args( [
            'fields'                    => 'ids',
            'no_found_rows'             => true,
            'post_status'               => 'publish',
            'post_type'                 => 'events',
            'posts_per_page'            => (int) apply_filters( 'wfe_map_max_events', 1000 ),
            'update_post_term_cache'    => true
        ], $this->params );

        $events = get_posts( apply_filters('wfe_map_query_args', $args, $this->params) );

        // Loads the posts, their meta and terms in a few queries, instead of several queries for each event
        _prime_post_caches( array_map('intval', $events), true, true );

        // The terms of an event as id => name, from the cache loaded above
        $terms_of = function( $id, $taxonomy ) {
            $terms = get_the_terms( $id, $taxonomy );
            return is_array($terms) ? wp_list_pluck( $terms, 'name', 'term_id' ) : [];
        };

        foreach( $events as $id ) {

            $categories = $terms_of( $id, 'events_category' );
            $tags       = $terms_of( $id, 'events_tag' );
            $dates      = new Dates( ['post_id' => $id] );
            $location   = get_post_meta( $id, 'wfe_location', true );
            $location   = ( is_array($location) ? $location : [] ) + ['icon' => get_post_meta($id, 'wfe_location_icon', true), 'name' => ''];
            $locations  = [];

            // Reformat location and icon data if we have an events_location term
            if( empty($location['lat']) || empty($location['lng']) ) {

                $location_terms = $terms_of( $id, 'events_location' );

                if( is_array($location_terms) ) {
                    foreach( $location_terms as $term_id => $term_name ) {
                        $term_meta              = get_term_meta( $term_id, 'wfe_location_meta', true );
                        $term_meta              = is_array($term_meta) ? $term_meta : [];
                        $locations[$term_id]    = ( isset($term_meta['location']) && is_array($term_meta['location']) ? $term_meta['location'] : [] ) + [
                            'icon' => isset($term_meta['location_icon']) ? $term_meta['location_icon'] : '',
                            'name' => $term_name
                        ];
                    }
                }

            } else {
                $locations[] = $location;
            }

            $button         = $this->get_register_label( $id );
            $description    = (string) get_post_meta( $id, 'wfe_description', true );
            $registration   = esc_url_raw( (string) get_post_meta($id, 'wfe_registration', true) );
            $status         = wfe_get_event_status( $id );
            $statuses       = wfe_get_status_options();

            // The array of data for the markers, for each location
            foreach( $locations as $location ) {

                $location = $location + ['city' => '', 'country' => '', 'icon' => '', 'lat' => '', 'lng' => '', 'name' => '', 'number' => '', 'postal_code' => '', 'street' => ''];

                // Events should have coordinates
                if( ! is_numeric($location['lat']) || ! is_numeric($location['lng']) ) {
                    continue;
                }

                $markers[] = [
                    'categories'    => array_map( 'intval', array_keys($categories) ),
                    'country'       => (string) $location['country'],
                    'icon'          => $location['icon'] ? esc_url_raw( (string) wp_get_attachment_url( (int) rtrim((string) $location['icon'], ',') ) ) : '',
                    'infoWindow'    => [
                        'buttonLabel'   => $button,
                        'buttonLink'    => $registration,
                        'categories'    => array_values( array_map( [$this, 'decode'], $categories ) ),
                        'city'          => (string) $location['city'],
                        'country'       => (string) $location['country'],
                        'dates'         => isset($dates->props['dates']) ? $dates->props['dates'] : [],
                        'description'   => $description ? $description : wp_strip_all_tags( get_the_excerpt($id) ),
                        'eventLink'     => (string) get_permalink( $id ),
                        'locationName'  => $this->decode( $location['name'] ),
                        'number'        => (string) $location['number'],
                        'postalCode'    => (string) $location['postal_code'],
                        'street'        => (string) $location['street'],
                        'tags'          => array_values( array_map( [$this, 'decode'], $tags ) ),
                        'status'        => $status !== 'scheduled' ? $statuses[$status] : '',
                        'title'         => $this->decode( get_the_title($id) )
                    ],
                    'lat'           => (float) $location['lat'],
                    'lng'           => (float) $location['lng'],
                    'tags'          => array_map( 'intval', array_keys($tags) )
                ];

            }

        }

        return $markers;

    }

    /**
     * Decodes the HTML entities of titles and names, as these are escaped again by the script
     *
     * @param string $value The value
     * @return string The decoded value
     */
    public function decode( $value ) {
        return html_entity_decode( (string) $value, ENT_QUOTES, get_bloginfo('charset') );
    }

    /**
     * Returns the configuration for the script
     *
     * @return array The configuration
     */
    private function get_config() {

        $styles = is_string($this->params['styles']) ? json_decode( $this->params['styles'], true ) : $this->params['styles'];

        return [
            'center'            => ['lat' => (float) $this->params['center']['lat'], 'lng' => (float) $this->params['center']['lng']],
            'cluster'           => (bool) $this->params['cluster'],
            'clusterIconPath'   => esc_url_raw( (string) $this->params['clusterip'] ),
            'clusterGridSize'   => absint( $this->params['clustersize'] ),
            'fit'               => (bool) $this->params['fit'],
            'markers'           => $this->params['markers'],
            'styles'            => is_array($styles) ? $styles : [],
            'zoom'              => (int) $this->params['zoom']
        ];

    }

    /**
     * Echoes the configuration as a global variable.
     *
     * The configuration is now added as a data attribute to the map itself, so this is no longer needed. It is kept for
     * custom code that relies on the global wfeMap{id} variable.
     */
    public function echo_config_JS() {

        if( empty($this->props['config']) ) {
            return;
        }

        echo '<script type="text/javascript">window[' . wfe_json( 'wfeMap' . $this->props['id'] ) . '] = ' . wfe_json( $this->props['config'] ) . ';</script>';

    }

}
