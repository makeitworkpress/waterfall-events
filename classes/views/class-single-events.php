<?php
/**
 * This class adapts the hooks in our single.php template in the Waterfall theme, so the data from the event is loaded accordingly.
 *
 * Which components are displayed, where they are displayed and how they look is determined by the customizer settings in
 * Layout > Event Content (see config/customizer.php). The defaults are defined in wfe_get_layout_defaults().
 */
namespace Waterfall_Events\Views;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Single_Events extends \Waterfall_Events\Base {

    /**
     * The components that can be displayed in single events, in the order of display
     */
    const COMPONENTS = ['summary', 'dates', 'price', 'details', 'organizers', 'locations', 'addtocalendar'];

    /**
     * The classes of components whose class name differs from their key
     */
    const CLASSES = ['addtocalendar' => 'Add_To_Calendar'];

    /**
     * Registers our associated custom fields, actions and filters
     */
    protected function register() {

        $this->actions = [
            ['components_content_before', 'render_before'],
            ['components_content_after', 'render_after']
        ];

        $this->filters = [
            ['body_class', 'body_class'],
            ['the_content', 'keep_empty_content', PHP_INT_MAX]
        ];

    }

    /**
     * Keeps the content of an event without any content from being empty.
     *
     * The content atom of WP-Components does not render anything when the content is empty, including the
     * components_content_before and components_content_after hooks that our components are displayed in. Events often
     * have no content besides their event details, so a single space is returned instead, which renders an (empty) content
     * container with our components. This runs last, so other filters, such as those of page builders, take precedence.
     *
     * @param string $content The filtered content
     * @return string The content
     */
    public function keep_empty_content( $content ) {

        if( ! is_string($content) || trim($content) !== '' || doing_filter('get_the_excerpt') || ! in_the_loop() ) {
            return $content;
        }

        if( ! $this->rendering_queried_event() ) {
            return $content;
        }

        return ' ';

    }

    /**
     * Adds a class for the style of the components, so styles can target it
     *
     * @param array $classes The body classes
     * @return array The body classes
     */
    public function body_class( $classes ) {

        if( is_singular('events') ) {
            $classes[]= 'wfe-components-' . sanitize_html_class( $this->layout['events_components_style'] );
        }

        return $classes;

    }

    /**
     * Renders the components that are positioned before the content
     */
    public function render_before() {
        $this->render_components( 'before' );
    }

    /**
     * Renders the components that are positioned after the content
     */
    public function render_after() {
        $this->render_components( 'after' );
    }

    /**
     * Renders the components for a given position
     *
     * @param string $position The position, either before or after
     */
    private function render_components( $position ) {

        // The templates of block themes contain the blocks of these components, which can be arranged in the site editor
        if( wp_is_block_theme() || ! $this->rendering_queried_event() ) {
            return;
        }

        $components = apply_filters( 'wfe_single_components', self::COMPONENTS, $position );

        foreach( (array) $components as $component ) {

            if( ! isset($this->layout['events_' . $component . '_position']) || $this->layout['events_' . $component . '_position'] !== $position ) {
                continue;
            }

            $class = 'Waterfall_Events\Views\Components\\' . ( isset(self::CLASSES[$component]) ? self::CLASSES[$component] : ucfirst($component) );

            if( ! class_exists($class) ) {
                continue;
            }

            ( new $class( $this->get_params($component) ) )->render();

        }

    }

    /**
     * Returns the parameters for a component, based upon the customizer settings
     *
     * @param string $component The component
     * @return array The parameters
     */
    private function get_params( $component ) {

        $layout = $this->layout;
        $class  = $layout['events_components_style'] === 'plain' ? 'wfe-plain' : 'wfe-card';

        switch( $component ) {
            case 'summary':
                $params = [
                    'dates'             => (bool) $layout['events_summary_dates'],
                    'description'       => (bool) $layout['events_summary_description'],
                    'register'          => (bool) $layout['events_summary_register']
                ];
                break;
            case 'dates':
                $params = [
                    'recurrence'        => (bool) $layout['events_dates_recurrence'],
                    'separator'         => $layout['events_dates_separator'],
                    'summarize'         => (bool) $layout['events_dates_summarize'],
                    'upcoming'          => max( 1, absint($layout['events_dates_upcoming']) )
                ];
                break;
            case 'details':
                $params = [
                    'attendance'        => (bool) $layout['events_details_attendance'],
                    'calendar'          => (bool) $layout['events_details_calendar'],
                    'categories'        => (bool) $layout['events_details_categories'],
                    'class'             => $class,
                    'dates'             => (bool) $layout['events_details_dates'],
                    'price'             => (bool) $layout['events_details_price'],
                    'register'          => (bool) $layout['events_details_register'],
                    'tags'              => (bool) $layout['events_details_tags'],
                    'title'             => $layout['events_details_title'],
                    'titles'            => (bool) $layout['events_details_titles'],
                    'upcoming'          => max( 1, absint($layout['events_dates_upcoming']) ),
                    'website'           => (bool) $layout['events_details_website']
                ];
                break;
            case 'organizers':
                $params = [
                    'class'             => $class,
                    'title'             => $layout['events_organizers_title']
                ];
                break;
            case 'locations':
                $params = [
                    'class'             => $class,
                    'map'               => (bool) $layout['events_locations_map'],
                    'title'             => $layout['events_locations_title'],
                    'zoom'              => absint( $layout['events_locations_zoom'] ) ? absint( $layout['events_locations_zoom'] ) : 12
                ];
                break;
            case 'addtocalendar':
                $params = [
                    'label'             => $layout['events_calendar_label']
                ];
                break;
            default:
                $params = [];
        }

        $params['post_id'] = get_the_ID();

        return apply_filters( 'wfe_single_component_params', $params, $component );

    }

    /**
     * Determines whether we are rendering the content of the event that is actually being viewed.
     *
     * The components_content_before and components_content_after hooks are fired by the content
     * atom of WP-Components, for both the content and the excerpt type. On a single event that
     * atom therefore also runs for every event rendered within the page, such as the related
     * events, and our components would be repeated underneath each of those.
     *
     * is_singular() cannot tell those apart, because it describes the main query and stays true
     * for the whole request, while the global post is switched to the nested event. Comparing the
     * global post to the object of the main query does distinguish them.
     *
     * @return bool Whether our components should be rendered.
     */
    private function rendering_queried_event() {

        // Our components belong to a single event only
        if( ! is_singular('events') ) {
            return false;
        }

        $post = get_post();

        // Bail out for the nested loops, where the global post is not the event being viewed
        if( ! $post || (int) $post->ID !== (int) get_queried_object_id() ) {
            return false;
        }

        // Authors can disable the automatic output per event
        if( get_post_meta($post->ID, 'wfe_disable_components', true) ) {
            return false;
        }

        return true;

    }

}
