<?php
/**
 * Elementor widget for the map with events
 *
 * The control keys of earlier versions (latitude, longitude, country, categories, tags, the clustersize slider) are kept,
 * so existing widgets keep their settings. They are mapped to the component attributes in get_component_settings().
 */
namespace Waterfall_Events\Views\Elementor;
use Elementor\Controls_Manager as Controls_Manager;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Map extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Events\Views\Components\Map';

    /**
     * Loads the scripts for the map
     *
     * @return array Script handles
     */
    public function get_script_depends() {
        return ['google-maps-js', 'wfe-markercluster', 'wfe-scripts'];
    }

    public function get_name() {
        return 'wfe-map';
    }

    public function get_title() {
        return __( 'Events Map', 'wfe' );
    }

    public function get_icon() {
        return 'eicon-google-maps';
    }

    public function get_keywords() {
        return ['map', 'events', 'locations', 'google'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_elements', ['label' => esc_html__('Map Settings', 'wfe')] );

        $this->add_control( 'latitude', [
            'label'         => __('Latitude', 'wfe'),
            'description'   => __('The default latitude for the center of map. You can use google maps to determine the desired latitude.', 'wfe'),
            'type'          => Controls_Manager::TEXT,
            'default'       => '52.090736'
        ] );

        $this->add_control( 'longitude', [
            'label'         => __('Longitude', 'wfe'),
            'description'   => __('The default longitude for the center of map. You can use google maps to determine the desired longitude.', 'wfe'),
            'type'          => Controls_Manager::TEXT,
            'default'       => '5.121420'
        ] );

        $this->add_control( 'zoom', [
            'label'         => __('Zoom Level', 'wfe'),
            'description'   => __('The default zoom level of the map', 'wfe'),
            'type'          => Controls_Manager::SELECT,
            'default'       => 11,
            'options'       => range(0, 19)
        ] );

        $this->add_control( 'fit', [
            'label'         => __('Fit Map to Markers', 'wfe'),
            'description'   => __('Fits the map to existing markers, ignoring other settings.', 'wfe'),
            'type'          => Controls_Manager::SWITCHER,
            'default'       => '',
            'label_on'      => __('Yes', 'wfe'),
            'label_off'     => __('No', 'wfe'),
            'separator'     => 'before'
        ] );

        $this->add_control( 'cluster', [
            'label'         => __('Cluster Map Markers', 'wfe'),
            'description'   => __('Clusters map markers. Useful if you have many markers close to each other.', 'wfe'),
            'type'          => Controls_Manager::SWITCHER,
            'default'       => '',
            'label_on'      => __('Yes', 'wfe'),
            'label_off'     => __('No', 'wfe'),
            'separator'     => 'before'
        ] );

        $this->add_control( 'clustersize', [
            'label'         => __('Grid Size', 'wfe'),
            'description'   => __('The grid size for clusters. The larger the size, the sooner markers will cluster.', 'wfe'),
            'type'          => Controls_Manager::SLIDER,
            'default'       => ['size' => 60],
            'size_units'    => [''],
            'range'         => ['' => ['min' => 1, 'max' => 200, 'step' => 1]],
            'condition'     => ['cluster' => 'yes']
        ] );

        $this->end_controls_section();

        $this->start_controls_section( 'section_query', ['label' => esc_html__('Events', 'wfe')] );

        $this->add_select( 'period', __('Period', 'wfe'), wfe_get_period_options(), __('Only show upcoming or past events.', 'wfe') );
        $this->add_multiple( 'query_categories', __('Categories', 'wfe'), self::get_term_options('events_category'), __('Only show events in these categories.', 'wfe') );
        $this->add_multiple( 'query_tags', __('Tags', 'wfe'), self::get_term_options('events_tag'), __('Only show events with these tags.', 'wfe') );

        $this->end_controls_section();

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Filters', 'wfe')] );

        foreach( ['country' => __('Countries', 'wfe'), 'categories' => __('Categories', 'wfe'), 'tags' => __('Tags', 'wfe')] as $key => $label ) {

            $this->add_control( $key, [
                'label'         => sprintf( __('%s Filter', 'wfe'), $label ),
                'type'          => Controls_Manager::SWITCHER,
                'default'       => '',
                'label_on'      => __('Yes', 'wfe'),
                'label_off'     => __('No', 'wfe'),
                'separator'     => 'before'
            ] );

            $this->add_control( $key . '_label', [
                'label'         => sprintf( __('%s Filter Text', 'wfe'), $label ),
                'description'   => sprintf( __('The text if you want to select all %s', 'wfe'), $label ),
                'type'          => Controls_Manager::TEXT,
                'default'       => sprintf( __('All %s', 'wfe'), $label ),
                'condition'     => [$key => 'yes']
            ] );

        }

        $this->end_controls_section();

        $this->start_controls_section( 'section_style', ['label' => esc_html__('Styling', 'wfe'), 'tab' => Controls_Manager::TAB_STYLE] );

        $this->add_responsive_control( 'height', [
            'label'         => __('Map Height', 'wfe'),
            'type'          => Controls_Manager::SLIDER,
            'size_units'    => ['px', 'vh'],
            'range'         => ['px' => ['min' => 0, 'max' => 1000]],
            'selectors'     => ['{{WRAPPER}} .wfe-map-canvas' => 'height: {{SIZE}}{{UNIT}};']
        ] );

        $this->add_control( 'border_radius', [
            'label'         => __('Map Border Radius', 'wfe'),
            'type'          => Controls_Manager::DIMENSIONS,
            'size_units'    => ['px', '%'],
            'selectors'     => ['{{WRAPPER}} .wfe-map-canvas' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']
        ] );

        $this->add_control( 'filter_background', [
            'label'         => __('Filters Background', 'wfe'),
            'type'          => Controls_Manager::COLOR,
            'selectors'     => ['{{WRAPPER}} .wfe-map-filters select' => 'background-color: {{VALUE}};'],
            'separator'     => 'before'
        ] );

        $this->add_control( 'filter_color', [
            'label'         => __('Filters Text Color', 'wfe'),
            'type'          => Controls_Manager::COLOR,
            'selectors'     => ['{{WRAPPER}} .wfe-map-filters select' => 'color: {{VALUE}};']
        ] );

        $this->add_control( 'styles', [
            'label'         => __('Custom Map Styling', 'wfe'),
            'description'   => __('Optional map styling in JSON, for example generated by Snazzy Maps', 'wfe'),
            'type'          => Controls_Manager::CODE,
            'language'      => 'json',
            'default'       => '',
            'separator'     => 'before'
        ] );

        $this->end_controls_section();

    }

    /**
     * Converts the settings of the widget into the attributes of the map component
     *
     * @return array The settings
     */
    protected function get_component_settings() {

        $settings = $this->get_settings_for_display();

        $atts = [
            'lat'               => isset($settings['latitude']) ? $settings['latitude'] : '',
            'lng'               => isset($settings['longitude']) ? $settings['longitude'] : '',
            'zoom'              => isset($settings['zoom']) ? $settings['zoom'] : 11,
            'fit'               => ! empty($settings['fit']),
            'cluster'           => ! empty($settings['cluster']),
            'clustersize'       => isset($settings['clustersize']['size']) ? $settings['clustersize']['size'] : 60,
            'period'            => isset($settings['period']) ? $settings['period'] : 'all',
            'styles'            => isset($settings['styles']) ? $settings['styles'] : '',
            'height'            => 0 // The height is set with CSS
        ];

        foreach( ['country', 'categories', 'tags'] as $filter ) {
            $atts['filter_' . $filter]  = ! empty($settings[$filter]);
            $atts[$filter . '_label']   = isset($settings[$filter . '_label']) ? $settings[$filter . '_label'] : '';
        }

        foreach( ['categories', 'tags'] as $taxonomy ) {
            $atts[$taxonomy] = isset($settings['query_' . $taxonomy]) && is_array($settings['query_' . $taxonomy]) ? array_map('absint', $settings['query_' . $taxonomy]) : [];
        }

        // Lat and lng are not sanitized as numbers if they are empty, so fall back to the defaults
        foreach( ['lat' => 52.090736, 'lng' => 5.121420] as $key => $default ) {
            if( ! is_numeric($atts[$key]) ) {
                $atts[$key] = $default;
            }
        }

        return $atts;

    }

}
