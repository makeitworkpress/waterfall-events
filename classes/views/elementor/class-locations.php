<?php
/**
 * Elementor widget for the location(s) of an event
 */
namespace Waterfall_Events\Views\Elementor;
use Elementor\Controls_Manager as Controls_Manager;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Locations extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Events\Views\Components\Locations';

    public function get_name() {
        return 'wfe-locations';
    }

    public function get_title() {
        return __( 'Event Locations', 'wfe' );
    }

    public function get_icon() {
        return 'eicon-map-pin';
    }

    public function get_keywords() {
        return ['location', 'address', 'venue', 'map', 'event'];
    }

    /**
     * Loads the scripts for the map
     *
     * @return array Script handles
     */
    public function get_script_depends() {
        return ['google-maps-js'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Locations', 'wfe')] );

        $this->add_event_control();
        $this->add_style_control();
        $this->add_text( 'title', __('Title', 'wfe'), __('Leave empty to use the title from the customizer.', 'wfe') );
        $this->add_switcher( 'map', __('Show Map', 'wfe') );
        $this->add_number( 'zoom', __('Map Zoom Level', 'wfe'), '', ['map' => 'yes'] );

        $this->end_controls_section();

        $this->start_controls_section( 'section_style', ['label' => esc_html__('Box', 'wfe'), 'tab' => Controls_Manager::TAB_STYLE] );

        $this->add_box_style( '.wfe-locations' );

        $this->end_controls_section();

        $this->start_controls_section( 'section_text_style', ['label' => esc_html__('Text', 'wfe'), 'tab' => Controls_Manager::TAB_STYLE] );

        $this->add_text_style( 'title', __('Title', 'wfe'), '.wfe-locations > h2', false );
        $this->add_text_style( 'name', __('Location Name', 'wfe'), '.wfe-locations-list h3, {{WRAPPER}} .wfe-locations-list h3 a' );
        $this->add_text_style( 'address', __('Address', 'wfe'), '.wfe-location-address, {{WRAPPER}} .wfe-location-address a' );
        $this->add_icon_style( '.wfe-locations i' );

        $this->add_control( 'item_background', [
            'label'     => __('Location Background', 'wfe'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .wfe-locations-list li' => 'background-color: {{VALUE}};'],
            'separator' => 'before'
        ] );

        $this->add_responsive_control( 'map_height', [
            'label'         => __('Map Height', 'wfe'),
            'type'          => Controls_Manager::SLIDER,
            'size_units'    => ['px', 'vh'],
            'range'         => ['px' => ['min' => 100, 'max' => 1000]],
            'selectors'     => ['{{WRAPPER}} .components-maps-canvas' => 'height: {{SIZE}}{{UNIT}};'],
            'separator'     => 'before'
        ] );

        $this->end_controls_section();

    }

}
