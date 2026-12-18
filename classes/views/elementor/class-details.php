<?php
/**
 * Elementor widget for the details of an event, such as the dates, price, terms, website and registration button
 */
namespace Waterfall_Events\Views\Elementor;
use Elementor\Controls_Manager as Controls_Manager;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Details extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Events\Views\Components\Details';

    public function get_name() {
        return 'wfe-details';
    }

    public function get_title() {
        return __( 'Event Details', 'wfe' );
    }

    public function get_icon() {
        return 'eicon-info-box';
    }

    public function get_keywords() {
        return ['details', 'information', 'dates', 'price', 'event'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Details', 'wfe')] );

        $this->add_event_control();
        $this->add_style_control();
        $this->add_text( 'title', __('Title', 'wfe'), __('Leave empty to use the title from the customizer.', 'wfe') );
        $this->add_switcher( 'titles', __('Show Titles Above Details', 'wfe') );

        $this->end_controls_section();

        $this->start_controls_section( 'section_elements', ['label' => esc_html__('Elements', 'wfe')] );

        $this->add_switcher( 'dates', __('Show Dates', 'wfe') );
        $this->add_switcher( 'price', __('Show Price', 'wfe') );
        $this->add_switcher( 'categories', __('Show Categories', 'wfe') );
        $this->add_switcher( 'tags', __('Show Tags', 'wfe') );
        $this->add_switcher( 'website', __('Show Website', 'wfe') );
        $this->add_switcher( 'attendance', __('Show Online Attendance', 'wfe'), __('Shows if the event is online, with the link to join.', 'wfe') );
        $this->add_switcher( 'calendar', __('Show Add to Calendar', 'wfe') );
        $this->add_number( 'upcoming', __('Upcoming Dates of Recurring Events', 'wfe'), '', ['dates' => 'yes'] );
        $this->add_switcher( 'register', __('Show Registration Button', 'wfe') );
        $this->add_text( 'register_label', __('Registration Button Label', 'wfe'), __('Leave empty to use the label of the event or the customizer.', 'wfe'), ['register' => 'yes'] );

        $this->end_controls_section();

        $this->start_controls_section( 'section_style', ['label' => esc_html__('Box', 'wfe'), 'tab' => Controls_Manager::TAB_STYLE] );

        $this->add_box_style( '.wfe-details' );

        $this->end_controls_section();

        $this->start_controls_section( 'section_text_style', ['label' => esc_html__('Text', 'wfe'), 'tab' => Controls_Manager::TAB_STYLE] );

        $this->add_text_style( 'title', __('Title', 'wfe'), '.wfe-details > h2', false );
        $this->add_text_style( 'item_title', __('Detail Titles', 'wfe'), '.wfe-details-item h3' );
        $this->add_text_style( 'text', __('Text', 'wfe'), '.wfe-details-item' );
        $this->add_icon_style( '.wfe-details i' );

        $this->end_controls_section();

    }

}
