<?php
/**
 * Displays the price of an event
 */
namespace Waterfall_Events\Views\Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Price extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Event Price',
        'description'   => 'Displays the price of an event.',
        'icon'          => 'tickets-alt',
        'keywords'      => ['price', 'cost', 'ticket', 'event']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'price-background'          => ['label' => __('Price Background', 'wfe'), 'type' => 'background'],
            'price-color'               => ['label' => __('Price Text Color', 'wfe'), 'type' => 'color'],
            'price-size'                => ['label' => __('Price Size', 'wfe'), 'type' => 'font-size']
        ];
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'post_id'   => ['type' => 'integer', 'default' => 0, 'min' => 0]  // The event, defaults to the current post
        ];
    }

    protected function initialize() {

        $this->params = wp_parse_args( $this->params, ['post_id' => 0] );

    }

    /**
     * Formats the details
     */
    protected function format() {

        $id = $this->get_event_id( $this->params['post_id'] );

        if( ! $id ) {
            return;
        }

        $price      = get_post_meta( $id, 'wfe_cost', true );
        $currency   = get_post_meta( $id, 'wfe_currency', true );

        // The template only renders if a price is set
        if( ! is_scalar($price) || (string) $price === '' ) {
            return;
        }

        // A price of 0 means the event is free
        if( is_numeric($price) && (float) $price == 0 ) {
            $this->props = [
                'currency'  => '',
                'price'     => (string) apply_filters( 'wfe_free_price_label', __('Free', 'wfe'), $id )
            ];
            return;
        }

        $this->props = [
            'currency'  => $currency ? $currency : (string) wf_get_data('options', 'events_currency'),
            'price'     => is_numeric($price) ? number_format_i18n( (float) $price, floor((float) $price) == (float) $price ? 0 : 2 ) : (string) $price
        ];

    }

}
