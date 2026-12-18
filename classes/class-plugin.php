<?php
/**
 * Boots our plugin and makes it's internal data accessible
 */
namespace Waterfall_Events;
use Waterfall as Waterfall;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Plugin {

    /**
     * Determines whether a class has already been instanciated.
     * @access private
     */
    private static $instance = null;

    /**
     * The parent theme instance
     * @access private
     */
    private $parent = null;

    /**
     * The updater  instance
     * @access public
     */
    public $updater = null;

    /**
     * Initial constructor
     */
    private function __construct() {}

    /**
     * Retrieve and return the single instance
     */
    public static function instance() {

        if ( ! isset( self::$instance ) ) {
            self::$instance = new self();
            self::$instance->launch();
        }

        return self::$instance;

    }

    /**
     * Returns the instance of the parent theme, if the Waterfall theme is loaded
     *
     * @return Waterfall|null
     */
    public function get_parent() {
        return $this->parent;
    }

    /**
     * Launches our plugin by loading and applying the configurations
     */
    private function launch() {

        // Load the language and utility functions, before anything else
        load_plugin_textdomain( 'wfe', false, apply_filters('wfe_language_path', dirname( plugin_basename(WFE_PATH . 'waterfall-events.php') ) . '/languages') );

        require_once( WFE_PATH . 'functions/utilities.php' );

        // Hook configurations, just before the main theme does
        add_action( 'after_setup_theme', [$this, 'setup'], 5 );

        /**
         * Adds our updater, which should also work if the theme is not active (yet)
         */
        if( class_exists('MakeitWorkPress\WP_Updater\Boot') ) {
            $this->updater = \MakeitWorkPress\WP_Updater\Boot::instance();
            $this->updater->add( ['type' => 'plugin', 'source' => 'https://github.com/makeitworkpress/waterfall-events'] );
        }

    }

    /**
     * Checks if the Waterfall theme (or a child theme of it) is loaded in the current request.
     *
     * This is only reliable from after_setup_theme, because themes are loaded after plugins. Our modules depend on the theme,
     * so this is the only condition for the plugin to work. The theme is not loaded when:
     * - another theme is active, or previewed in the customizer
     * - WordPress is installing or upgrading (wp_installing()). Network activated plugins are still loaded then, but themes are not.
     *   This happens for each site of a network when the network database is upgraded (wp-admin/network/upgrade.php).
     * - the theme has been paused by the recovery mode
     * - WP-CLI runs with --skip-themes
     *
     * Note that the theme can not be detected with wp_get_theme(). That function describes the stylesheet, which is the child theme.
     * If the child theme stored for a site does not exist (anymore), WordPress still loads the parent theme, but the template of
     * that WP_Theme object falls back to the name of the missing child theme.
     *
     * @return bool
     */
    public static function theme_is_loaded() {
        return class_exists( 'Waterfall', false ) && method_exists( 'Waterfall', 'instance' ) && function_exists( 'wf_get_data' );
    }

    /**
     * Informs the user that the parent theme is not available, without breaking the request
     */
    private function theme_notice() {

        if( defined('WP_DEBUG') && WP_DEBUG && ! wp_installing() ) {
            error_log( 'Waterfall Events: the Waterfall theme is not loaded in this request, so the plugin has been skipped.' );
        }

        // No notices while WordPress is installing or upgrading, because themes are never loaded then
        if( wp_installing() || ! is_admin() ) {
            return;
        }

        add_action( 'admin_notices', function() {

            if( ! current_user_can('activate_plugins') ) {
                return;
            }

            echo '<div class="notice notice-error"><p>' . esc_html__('The Waterfall theme is not present or activated. The Waterfall Events plugin requires the Waterfall theme (or a child theme of it) to function.', 'wfe') . '</p></div>';

        } );

    }

    /**
     * Flushes the rewrite rules once, so our event permalinks work without visiting the
     * permalink settings screen manually.
     *
     * This is hooked onto wp_loaded rather than onto the activation hook, because our post type
     * and taxonomies are only registered on init. Flushing any earlier would store a set of
     * rules that misses our event rules entirely.
     *
     * The stored version acts as the marker, which means this runs at most once per site per
     * plugin version. That also covers a network wide activation, where the activation hook only
     * runs for a single site, as well as updates that change one of our rewrite slugs.
     */
    public function maybe_flush_rewrite_rules() {

        if( get_option('wfe_rewrite_version') === WFE_VERSION ) {
            return;
        }

        /**
         * Our rules can only be generated once our post type is actually registered. If it is not,
         * the parent theme did not process our configurations and we should try again on a later
         * request rather than storing an incomplete set of rules.
         */
        if( ! post_type_exists('events') ) {
            return;
        }

        flush_rewrite_rules( false );

        update_option( 'wfe_rewrite_version', WFE_VERSION );

    }

    /**
     * Loads our configurations and modules
     */
    public function setup() {

        // The parent theme should be loaded. If not, our plugin stays dormant instead of causing a fatal error.
        if( ! self::theme_is_loaded() ) {
            $this->theme_notice();
            return;
        }

        // Loads our parent instance
        $this->parent = Waterfall::instance();

        // Our configurations are injected into the configuration handler of the parent theme, so it has to be present
        if( ! isset($this->parent->config) || ! is_object($this->parent->config) || ! method_exists($this->parent->config, 'add') ) {
            $this->theme_notice();
            return;
        }

        // Remove the attachment rules, killing our event category archives
        add_filter( 'rewrite_rules_array', function( $rules ) {
            unset($rules['events/[^/]+/([^/]+)/?$']);
            return $rules;
        } );

        // Flushes our rewrite rules after activation or after an update that changed our rules
        add_action( 'wp_loaded', [$this, 'maybe_flush_rewrite_rules'] );

        // Registers the scripts and styles that are only loaded when a component needs them
        add_action( 'init', [$this, 'register_assets'] );

        /**
         * Launch the various modules of our plugin
         */
        $modules = [
            'Waterfall_Events\Controllers\Events',
            'Waterfall_Events\Controllers\Ical',
            'Waterfall_Events\Controllers\Occurrences',
            'Waterfall_Events\Views\Archive_Events',
            'Waterfall_Events\Views\Blocks',
            'Waterfall_Events\Views\Schema',
            'Waterfall_Events\Views\Single_Events'
        ];

        foreach( $modules as $module ) {
            if( class_exists($module) ) {
                new $module();
            }
        }

        /**
         * Configurations (hook onto the parent theme)
         */

        // Load our general configurations, which populate $configurations
        $configurations = [];

        require( WFE_PATH . 'config/general.php' );

        // Some configurations only load in certain contexts
        if( is_admin() ) {
            require( WFE_PATH . 'config/meta.php' );
            require( WFE_PATH . 'config/options.php' );

            $configurations['options']['event_meta']     = $event_meta;
            $configurations['options']['organizer_meta'] = $organizer_meta;
            $configurations['options']['location_meta']  = $location_meta;
            $configurations['options']['options']        = $options;
        }

        // Add customizer settings
        if( is_customize_preview() ) {
            require( WFE_PATH . 'config/customizer.php' );

            foreach( ['colors_panel' => $colors_panel, 'layout_panel' => $layout_panel, 'typography_panel' => $typography_panel] as $panel => $settings ) {
                if( $settings ) {
                    $configurations['options'][$panel] = $settings;
                }
            }
        }

        $configurations = apply_filters( 'waterfall_events_configurations', $configurations );

        // Only a set of predefined configurations can be added
        foreach( (array) $configurations as $name => $values ) {

            if( ! in_array($name, ['register', 'options', 'enqueue', 'elementor'], true) || ! is_array($values) ) {
                continue;
            }

            $this->parent->config->add( $name, $values );

        }

    }

    /**
     * Registers the scripts and styles of the map and calendar components. They are enqueued by the components, Elementor
     * widgets and block editor previews that use them, instead of on every page. Registered on init, so they are available
     * on the front-end, in the admin and within the block editor.
     */
    public function register_assets() {

        $assets = [
            'wfe-markercluster'         => ['script', 'assets/vendor/markercluster/index.min.js', []],
            'wfe-fullcalendar'          => ['script', 'assets/vendor/fullcalendar/main.min.js', []],
            'wfe-fullcalendar-locales'  => ['script', 'assets/vendor/fullcalendar/locales-all.min.js', ['wfe-fullcalendar']],
            'wfe-fullcalendar-css'      => ['style', 'assets/vendor/fullcalendar/main.min.css', []],
            'wfe-scripts'               => ['script', 'assets/js/waterfall-events.min.js', []]
        ];

        foreach( $assets as $handle => $asset ) {

            list( $type, $src, $deps ) = $asset;

            // The version changes when the file changes, so browsers do not use outdated cached versions
            $version = file_exists(WFE_PATH . $src) ? (string) filemtime(WFE_PATH . $src) : WFE_VERSION;

            if( $type === 'script' ) {
                wp_register_script( $handle, WFE_URI . $src, $deps, $version, true );
            } else {
                wp_register_style( $handle, WFE_URI . $src, $deps, $version );
            }

        }

        wp_localize_script( 'wfe-scripts', 'wfe', [
            'debug' => defined('WP_DEBUG') && WP_DEBUG,
            'url'   => WFE_URI
        ] );

    }

}
