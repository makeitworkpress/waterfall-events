<?php
/**
 * Displays the organizers of a single event, including their contact details
 */
namespace Waterfall_Events\Views\Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Organizers extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Event Organizers',
        'description'   => 'Displays the organizers of an event and their contact details.',
        'icon'          => 'groups',
        'keywords'      => ['organizers', 'organizer', 'contact', 'event']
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
            'post_id'   => ['type' => 'integer', 'default' => 0, 'min' => 0],     // The event, defaults to the current post
            'title'     => ['type' => 'string', 'default' => ''],                 // Defaults to the customizer setting
            'style'     => ['type' => 'string', 'default' => 'card', 'enum' => ['card', 'plain']]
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

        // Parameters
        $this->params = wp_parse_args( $this->params, [
            'class'     => 'wfe-card',
            'post_id'   => 0,
            'title'     => $this->layout['events_organizers_title']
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

        // Organizers
        $organizers = wp_get_post_terms( $id, 'events_organizer', ['fields' => 'id=>name'] );

        if( ! $organizers || is_wp_error($organizers) ) {
            return;
        }

        $this->props = [
            'class'         => $this->params['class'],
            'organizers'    => [],
            'title'         => $this->params['title']
        ];

        foreach( $organizers as $term_id => $term_name ) {

            $meta = get_term_meta( $term_id, 'wfe_organizer_meta', true );
            $meta = is_array($meta) ? $meta : [];
            $link = get_term_link( (int) $term_id, 'events_organizer' );

            // The values are escaped here, as in earlier versions, so (custom) templates can print them directly
            $this->props['organizers'][] = [
                'email'     => isset($meta['email']) && is_email($meta['email']) ? esc_html($meta['email']) : '',
                'link'      => is_wp_error($link) ? '' : esc_url($link),
                'name'      => esc_html($term_name),
                'phone'     => isset($meta['phone']) && is_scalar($meta['phone']) ? esc_html($meta['phone']) : '',
                'website'   => isset($meta['website']) && is_string($meta['website']) ? esc_url($meta['website']) : ''
            ];

        }

    }

}
