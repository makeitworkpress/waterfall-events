<?php
/**
 * Displays the location(s) for an event: either the custom location of the event, or the assigned location terms
 */
namespace Waterfall_Events\Views\Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Locations extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Event Locations',
        'description'   => 'Displays the location of an event, including the address, contact details and a map.',
        'icon'          => 'location',
        'keywords'      => ['location', 'address', 'venue', 'map', 'event']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'card-background'           => ['label' => __('Card Background', 'wfe'), 'type' => 'background'],
            'card-border'               => ['label' => __('Card Border Color', 'wfe'), 'type' => 'color'],
            'title-color'               => ['label' => __('Title Color', 'wfe'), 'type' => 'color'],
            'title-size'                => ['label' => __('Title Size', 'wfe'), 'type' => 'font-size'],
            'detail-title-color'        => ['label' => __('Detail Titles Color', 'wfe'), 'type' => 'color'],
            'detail-title-size'         => ['label' => __('Detail Titles Size', 'wfe'), 'type' => 'font-size'],
            'icon-color'                => ['label' => __('Icon Color', 'wfe'), 'type' => 'color'],
            'item-background'           => ['label' => __('List Item Background', 'wfe'), 'type' => 'background']
        ];
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'post_id'   => ['type' => 'integer', 'default' => 0, 'min' => 0],                 // The event, defaults to the current post
            'title'     => ['type' => 'string', 'default' => ''],                             // Defaults to the customizer setting
            'style'     => ['type' => 'string', 'default' => 'card', 'enum' => ['card', 'plain']],
            'map'       => ['type' => 'boolean', 'default' => true],                          // Show a map with the location(s)
            'zoom'      => ['type' => 'integer', 'default' => 12, 'min' => 1, 'max' => 20]
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        if( $attributes['title'] === '' ) {
            unset($attributes['title']);
        }

        $attributes['class'] = $attributes['style'] === 'card' ? 'wfe-card' : 'wfe-plain';
        unset($attributes['style']);

        return $attributes;

    }

    protected function initialize() {

        $this->params = wp_parse_args( $this->params, [
            'class'     => 'wfe-card',
            'map'       => $this->layout['events_locations_map'],
            'post_id'   => 0,
            'title'     => $this->layout['events_locations_title'],
            'zoom'      => $this->layout['events_locations_zoom']
        ] );

    }

    /**
     * Formats the details
     */
    protected function format() {

        $id = $this->get_event_id( $this->params['post_id'] );

        if( ! $id ) {
            return;
        }

        $fields     = ['city', 'country', 'number', 'lat', 'lng', 'postal_code', 'street'];
        $icon       = get_post_meta( $id, 'wfe_location_icon', true );
        $location   = get_post_meta( $id, 'wfe_location', true );
        $location   = is_array($location) ? $location : [];
        $locations  = [];

        /**
         * The custom location of the event, which is used instead of location terms if any of its fields is filled, as in
         * wfe_get_event_locations(). A location without coordinates is shown, but does not get a marker on the map.
         */
        $custom = array_filter( array_intersect_key($location, array_flip($fields)), function( $value ) {
            // The location field saves 0 as coordinates when no location has been picked
            return is_scalar($value) && ! empty($value) && trim( (string) $value ) !== '';
        } );

        if( $custom ) {

            $locations[] = $this->format_location( $location, [
                'icon'  => $icon ? (string) wp_get_attachment_url( (int) rtrim($icon, ',') ) : ''
            ] );

        } else {

            $location_terms = wp_get_post_terms( $id, 'events_location', ['fields' => 'id=>name'] );

            if( is_array($location_terms) ) {
                foreach( $location_terms as $term_id => $term_name ) {

                    $term_meta  = get_term_meta( $term_id, 'wfe_location_meta', true );
                    $term_meta  = is_array($term_meta) ? $term_meta : [];
                    $link       = get_term_link( (int) $term_id, 'events_location' );

                    $locations[$term_id] = $this->format_location( isset($term_meta['location']) && is_array($term_meta['location']) ? $term_meta['location'] : [], [
                        'email'     => isset($term_meta['email']) && is_email($term_meta['email']) ? $term_meta['email'] : '',
                        'icon'      => ! empty($term_meta['location_icon']) ? (string) wp_get_attachment_url( (int) rtrim($term_meta['location_icon'], ',') ) : '',
                        'link'      => is_wp_error($link) ? '' : $link,
                        'name'      => $term_name,
                        'phone'     => isset($term_meta['phone']) && is_scalar($term_meta['phone']) ? (string) $term_meta['phone'] : '',
                        'website'   => isset($term_meta['website']) && is_string($term_meta['website']) ? $term_meta['website'] : ''
                    ] );

                }
            }

        }

        // Locations without any address or name are not displayed
        $locations = array_filter( $locations, function( $location ) use ( $fields ) {
            return $location['name'] || array_filter( array_intersect_key($location, array_flip($fields)) );
        } );

        if( ! $locations ) {
            return;
        }

        $this->props = [
            'class'     => $this->params['class'],
            'locations' => $locations,
            'title'     => $this->params['title']
        ];

        if( ! $this->params['map'] ) {
            return;
        }

        $markers = [];

        foreach( $locations as $location ) {
            // Locations without coordinates are listed, but are not shown on the map
            if( is_numeric($location['lat']) && is_numeric($location['lng']) && ( (float) $location['lat'] || (float) $location['lng'] ) ) {
                $markers[] = ['lat' => (float) $location['lat'], 'lng' => (float) $location['lng'], 'icon' => $location['icon']];
            }
        }

        if( $markers ) {
            $this->props['map'] = wpc_atom( 'map', [
                'center'    => ['lat' => $markers[0]['lat'], 'lng' => $markers[0]['lng']],
                'fit'       => count($markers) > 1,
                'id'        => 'wfeLocationMap' . $id,
                'markers'   => $markers,
                'zoom'      => (int) $this->params['zoom']
            ], false );
        }

    }

    /**
     * Formats a location. The values are escaped here, as in earlier versions, so (custom) templates can print them directly.
     *
     * @param array $address The address, as saved by the location field
     * @param array $details Additional details, such as the name and contact details
     *
     * @return array The formatted location
     */
    private function format_location( $address, $details ) {

        $location = [];

        foreach( ['city', 'country', 'number', 'postal_code', 'street'] as $field ) {
            $location[$field] = isset($address[$field]) && is_scalar($address[$field]) ? esc_html($address[$field]) : '';
        }

        foreach( ['lat', 'lng'] as $field ) {
            $location[$field] = isset($address[$field]) && is_numeric($address[$field]) ? (float) $address[$field] : '';
        }

        $details = $details + ['email' => '', 'icon' => '', 'link' => '', 'name' => '', 'phone' => '', 'website' => ''];

        $location['email']      = esc_html( $details['email'] );
        $location['icon']       = esc_url( $details['icon'] );
        $location['link']       = esc_url( $details['link'] );
        $location['name']       = esc_html( $details['name'] );
        $location['phone']      = esc_html( $details['phone'] );
        $location['website']    = esc_url( $details['website'] );

        return $location;

    }

}
