<?php
/**
 * Defines the base for plugin classes that executes hooks
 */
namespace Waterfall_Events;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

abstract class Base {

    /**
     * Contains our actions
     * @access protected
     */
    protected $actions = [];

    /**
     * Contains our filters
     * @access protected
     */
    protected $filters = [];

    /**
     * Contains our customizer layout data, including the defaults of this plugin
     * @access protected
     */
    protected $layout = [];

    /**
     * Contains our option data
     * @access protected
     */
    protected $options = [];

    public function __construct() {

        $this->load_data();

        // Register our hooks
        $this->register();

        $this->apply_hooks( $this->actions );
        $this->apply_hooks( $this->filters, 'filter' );

        /**
         * Our classes are constructed on after_setup_theme, while the customizer only applies the previewed values on wp_loaded.
         * Hence, the data is loaded again before the page is rendered, so the customizer preview reflects the changed settings.
         */
        if( is_customize_preview() ) {
            add_action( 'wp', [$this, 'refresh_data'], 0 );
        }

    }

    /**
     * Loads the customizer layout data, including the defaults of this plugin, and the theme options
     */
    private function load_data() {
        $this->layout   = wfe_parse_layout( get_theme_mod('waterfall_layout') );
        $this->options  = (array) get_option( 'waterfall_options', [] );
    }

    /**
     * Reloads the customizer layout data and the theme options, for example with the values previewed in the customizer
     */
    public function refresh_data() {
        $this->load_data();
    }

    /**
     * Reloads the layout values in the customizer preview.
     * The data is already reloaded on wp by refresh_data, so this is only kept for views and extensions that call it.
     */
    protected function refresh_layout() {

        static $refreshed = [];

        if( ! is_customize_preview() || isset($refreshed[static::class]) || did_action('wp') ) {
            return;
        }

        $this->layout               = wfe_get_layout();
        $refreshed[static::class]   = true;

    }

    /**
     * Applies filters and actions
     *
     * @param array  $hooks The hooks, as [hook, method, priority, arguments]
     * @param string $type  The type of hook, either action or filter
     */
    private function apply_hooks( array $hooks, $type = 'action' ) {

        foreach( $hooks as $hook ) {

            if( ! is_array($hook) ) {
                continue;
            }

            // We also support numerical keys
            foreach( ['hook' => 0, 'method' => 1, 'priority' => 2, 'arguments' => 3] as $argument => $key ) {
                if( isset($hook[$key]) ) {
                    $hook[$argument] = $hook[$key];
                    unset($hook[$key]);
                }
            }

            // Obviously, our action hook and method should be defined and the method should exist.
            if( ! isset($hook['hook']) || ! isset($hook['method']) || ! method_exists($this, $hook['method']) ) {
                continue;
            }

            // Set our additional arguments
            $priority   = isset($hook['priority']) ? $hook['priority'] : 10;
            $arguments  = isset($hook['arguments']) ? $hook['arguments'] : 1;

            if( $type === 'filter' ) {
                add_filter( $hook['hook'], [$this, $hook['method']], $priority, $arguments );
            } else {
                add_action( $hook['hook'], [$this, $hook['method']], $priority, $arguments );
            }

        }

    }

    /**
     *  Child classes can use this function to register their hooks and subsequent actions
     */
    abstract protected function register();

}
