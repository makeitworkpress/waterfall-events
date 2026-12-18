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

        $this->layout   = wfe_parse_layout( get_theme_mod('waterfall_layout') );
        $this->options  = (array) get_option( 'waterfall_options', [] );

        // Register our hooks
        $this->register();

        $this->apply_hooks( $this->actions );
        $this->apply_hooks( $this->filters, 'filter' );

    }

    /**
     * Reloads the layout values. Our classes are constructed on after_setup_theme, while the customizer only applies
     * the previewed values on wp_loaded. Views should call this before using the layout, so the preview reflects changes.
     */
    protected function refresh_layout() {

        static $refreshed = [];

        if( ! is_customize_preview() || isset($refreshed[static::class]) ) {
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
