<?php
/**
 * Elementor widget for the organizers of an event
 */
namespace Waterfall_Events\Views\Elementor;
use Elementor\Controls_Manager as Controls_Manager;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Organizers extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Events\Views\Components\Organizers';

    public function get_name() {
        return 'wfe-organizers';
    }

    public function get_title() {
        return __( 'Event Organizers', 'wfe' );
    }

    public function get_icon() {
        return 'eicon-person';
    }

    public function get_keywords() {
        return ['organizers', 'organizer', 'contact', 'event'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Organizers', 'wfe')] );

        $this->add_event_control();
        $this->add_style_control();
        $this->add_text( 'title', __('Title', 'wfe'), __('Leave empty to use the title from the customizer.', 'wfe') );

        $this->end_controls_section();

        $this->start_controls_section( 'section_style', ['label' => esc_html__('Box', 'wfe'), 'tab' => Controls_Manager::TAB_STYLE] );

        $this->add_box_style( '.wfe-organizers' );

        $this->end_controls_section();

        $this->start_controls_section( 'section_text_style', ['label' => esc_html__('Text', 'wfe'), 'tab' => Controls_Manager::TAB_STYLE] );

        $this->add_text_style( 'title', __('Title', 'wfe'), '.wfe-organizers > h2', false );
        $this->add_text_style( 'name', __('Organizer Name', 'wfe'), '.wfe-organizers-list h3, {{WRAPPER}} .wfe-organizers-list h3 a' );
        $this->add_text_style( 'meta', __('Contact Details', 'wfe'), '.wfe-organizers-meta, {{WRAPPER}} .wfe-organizers-meta a' );
        $this->add_icon_style( '.wfe-organizers i' );

        $this->add_control( 'item_background', [
            'label'     => __('Organizer Background', 'wfe'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .wfe-organizers-list li' => 'background-color: {{VALUE}};'],
            'separator' => 'before'
        ] );

        $this->end_controls_section();

    }

}
