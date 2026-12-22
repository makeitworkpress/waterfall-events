<?php
/**
 * Elementor widget for the summary of an event: the short description, registration button and dates
 */
namespace Waterfall_Events\Views\Elementor;
use Elementor\Controls_Manager as Controls_Manager;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Summary extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Events\Views\Components\Summary';

    public function get_name() {
        return 'wfe-summary';
    }

    public function get_title() {
        return __( 'Event Summary', 'wfe' );
    }

    public function get_icon() {
        return 'eicon-text';
    }

    public function get_keywords() {
        return ['summary', 'description', 'register', 'event'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Summary', 'wfe')] );

        $this->add_event_control();
        $this->add_switcher( 'description', __('Show Short Description', 'wfe') );
        $this->add_switcher( 'register', __('Show Registration Button', 'wfe') );
        $this->add_text( 'register_label', __('Registration Button Label', 'wfe'), __('Leave empty to use the label of the event or the customizer.', 'wfe'), ['register' => 'yes'] );
        $this->add_switcher( 'dates', __('Show Dates', 'wfe') );

        $this->end_controls_section();

        $this->start_controls_section( 'section_style', ['label' => esc_html__('Summary', 'wfe'), 'tab' => Controls_Manager::TAB_STYLE] );

        $this->add_text_style( 'description', __('Description', 'wfe'), '.wfe-summary-description', false );
        $this->add_text_style( 'dates', __('Dates', 'wfe'), '.wfe-summary-meta .wfe-dates' );

        $this->add_control( 'button_background', [
            'label'     => __('Button Background', 'wfe'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .wfe-registration-btn' => 'background-color: {{VALUE}};'],
            'separator' => 'before'
        ] );

        $this->add_control( 'button_color', [
            'label'     => __('Button Text Color', 'wfe'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .wfe-registration-btn' => 'color: {{VALUE}};']
        ] );

        $this->end_controls_section();

    }

}
