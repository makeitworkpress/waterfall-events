<?php
/**
 * Displays the summary of a single event: the short description, the registration button and the (summarized) dates
 */
namespace Waterfall_Events\Views\Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Summary extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Event Summary',
        'description'   => 'Displays the short description, registration button and dates of an event.',
        'icon'          => 'text-page',
        'keywords'      => ['summary', 'description', 'register', 'event']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'summary-size'              => ['label' => __('Description Size', 'wfe'), 'type' => 'font-size'],
            'dates-size'                => ['label' => __('Dates Size', 'wfe'), 'type' => 'font-size'],
            'icon-color'                => ['label' => __('Icon Color', 'wfe'), 'type' => 'color'],
            'register-background'       => ['label' => __('Registration Button Background', 'wfe'), 'type' => 'background'],
            'register-color'            => ['label' => __('Registration Button Text Color', 'wfe'), 'type' => 'color'],
            'status-background'         => ['label' => __('Status Background', 'wfe'), 'type' => 'background']
        ];
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'post_id'           => ['type' => 'integer', 'default' => 0, 'min' => 0],     // The event, defaults to the current post
            'description'       => ['type' => 'boolean', 'default' => true],
            'register'          => ['type' => 'boolean', 'default' => true],
            'register_label'    => ['type' => 'string', 'default' => ''],                 // Defaults to the label of the event or the customizer
            'dates'             => ['type' => 'boolean', 'default' => true]
        ];
    }

    protected function initialize() {

        // Parameters
        $this->params = wp_parse_args( $this->params, [
            'dates'             => true,
            'description'       => true,
            'post_id'           => 0,
            'register'          => true,
            'register_label'    => ''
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

        $this->props = [
            'dates'         => '',
            'description'   => '',
            'register'      => ''
        ];

        if( $this->params['description'] ) {
            $this->props['description'] = (string) get_post_meta( $id, 'wfe_description', true );
        }

        if( $this->params['register'] ) {
            $this->props['register'] = $this->get_register_button( $id, $this->params['register_label'] );
        }

        if( $this->params['dates'] ) {
            $this->props['dates'] = (new Dates(['post_id' => $id, 'summarize' => true] + $this->untrusted()))->render(false);
        }

        if( ! array_filter($this->props) ) {
            $this->props = [];
        }

    }

}
