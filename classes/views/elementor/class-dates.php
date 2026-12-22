<?php
/**
 * Elementor widget for the dates and times of an event
 */
namespace Waterfall_Events\Views\Elementor;
use Elementor\Controls_Manager as Controls_Manager;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Dates extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Events\Views\Components\Dates';

    public function get_name() {
        return 'wfe-dates';
    }

    public function get_title() {
        return __( 'Event Dates', 'wfe' );
    }

    public function get_icon() {
        return 'eicon-calendar';
    }

    public function get_keywords() {
        return ['dates', 'date', 'time', 'event', 'when'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Dates', 'wfe')] );

        $this->add_event_control();
        $this->add_text( 'separator', __('Separator', 'wfe'), __('The separator between the start and end. Leave empty to use the separator from the customizer.', 'wfe') );
        $this->add_switcher( 'summarize', __('Summarize Multi-day Events', 'wfe'), __('Only shows the first and last day of multi-day events.', 'wfe') );
        $this->add_number( 'upcoming', __('Upcoming Dates of Recurring Events', 'wfe'), __('The number of upcoming dates that are shown for recurring events.', 'wfe') );
        $this->add_switcher( 'recurrence', __('Describe Recurrence', 'wfe'), __('Describes how recurring events repeat.', 'wfe') );
        $this->add_switcher( 'status', __('Show Status', 'wfe'), __('Shows if an event is cancelled, postponed or rescheduled.', 'wfe') );

        $this->end_controls_section();

        $this->start_controls_section( 'section_style', ['label' => esc_html__('Dates', 'wfe'), 'tab' => Controls_Manager::TAB_STYLE] );

        $this->add_text_style( 'dates', __('Dates', 'wfe'), '.wfe-dates', false );
        $this->add_text_style( 'title', __('Day Title', 'wfe'), '.wfe-dates-title' );
        $this->add_icon_style( '.wfe-dates i' );

        $this->add_control( 'status_background', [
            'label'     => __('Status Label Background', 'wfe'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .wfe-status' => 'background-color: {{VALUE}};'],
            'separator' => 'before'
        ] );

        $this->end_controls_section();

    }

}
