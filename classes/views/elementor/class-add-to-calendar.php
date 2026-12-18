<?php
/**
 * Elementor widget with links to add an event to a calendar
 */
namespace Waterfall_Events\Views\Elementor;
use Elementor\Controls_Manager as Controls_Manager;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Add_To_Calendar extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Events\Views\Components\Add_To_Calendar';

    public function get_name() {
        return 'wfe-add-to-calendar';
    }

    public function get_title() {
        return __( 'Add to Calendar', 'wfe' );
    }

    public function get_icon() {
        return 'eicon-calendar';
    }

    public function get_keywords() {
        return ['calendar', 'ical', 'google', 'outlook', 'event'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Add to Calendar', 'wfe')] );

        $this->add_event_control();
        $this->add_text( 'label', __('Label', 'wfe'), __('Leave empty to use the label from the customizer.', 'wfe') );
        $this->add_switcher( 'google', __('Google Calendar', 'wfe') );
        $this->add_switcher( 'outlook', __('Outlook.com', 'wfe') );
        $this->add_switcher( 'office365', __('Office 365', 'wfe') );
        $this->add_switcher( 'ical', __('Apple Calendar or other (.ics)', 'wfe') );

        $this->end_controls_section();

        $this->start_controls_section( 'section_style', ['label' => esc_html__('Add to Calendar', 'wfe'), 'tab' => Controls_Manager::TAB_STYLE] );

        $this->add_text_style( 'toggle', __('Toggle', 'wfe'), '.wfe-add-to-calendar-toggle', false );
        $this->add_text_style( 'links', __('Links', 'wfe'), '.wfe-add-to-calendar-links a' );

        $this->add_control( 'links_background', [
            'label'     => __('Links Background', 'wfe'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .wfe-add-to-calendar-links' => 'background-color: {{VALUE}};'],
            'separator' => 'before'
        ] );

        $this->end_controls_section();

    }

}
