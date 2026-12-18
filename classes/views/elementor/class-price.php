<?php
/**
 * Elementor widget for the price of an event
 */
namespace Waterfall_Events\Views\Elementor;
use Elementor\Controls_Manager as Controls_Manager;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Price extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Events\Views\Components\Price';

    public function get_name() {
        return 'wfe-price';
    }

    public function get_title() {
        return __( 'Event Price', 'wfe' );
    }

    public function get_icon() {
        return 'eicon-price-list';
    }

    public function get_keywords() {
        return ['price', 'cost', 'ticket', 'event'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Price', 'wfe')] );

        $this->add_event_control();

        $this->end_controls_section();

        $this->start_controls_section( 'section_style', ['label' => esc_html__('Price', 'wfe'), 'tab' => Controls_Manager::TAB_STYLE] );

        $this->add_control( 'price_background', [
            'label'     => __('Background Color', 'wfe'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .wfe-price' => 'background-color: {{VALUE}};']
        ] );

        $this->add_text_style( 'price', __('Price', 'wfe'), '.wfe-price' );

        $this->add_control( 'price_border_radius', [
            'label'         => __('Border Radius', 'wfe'),
            'type'          => Controls_Manager::DIMENSIONS,
            'size_units'    => ['px', '%'],
            'selectors'     => ['{{WRAPPER}} .wfe-price' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
            'separator'     => 'before'
        ] );

        $this->end_controls_section();

    }

}
