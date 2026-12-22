<?php
/*
Plugin Name:  Waterfall Events
Plugin URI:   https://makeitwork.press/wordpress-plugins/waterfall-events/
Description:  The Waterfall Events plugin upgrades your Waterfall WordPress theme with event capabilities.
Version:      0.1.10
Author:       Make it WorkPress
Author URI:   https://makeitwork.press/
License:      GPL3
License URI:  https://www.gnu.org/licenses/gpl-3.0.html
Text Domain:  wfe
Domain Path:  /languages
Requires PHP: 8.1
*/

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

/**
 * Registers the autoloading for plugin classes
 *
 * Whether the Waterfall theme is available is checked from after_setup_theme on, in Plugin::setup(). Themes are loaded after
 * plugins, so the theme can not be detected reliably at this point. Earlier versions compared wp_get_theme()->template with
 * 'waterfall' here, but wp_get_theme() describes the stylesheet (child theme). If the stored child theme does not exist (anymore),
 * for example because it has been renamed, WordPress still loads the parent theme, while the template of that WP_Theme object
 * falls back to the name of the missing stylesheet. The plugin then stayed inactive on sites where the Waterfall theme
 * functioned normally, which happened on multisite sub sites in particular.
 */
spl_autoload_register( function( $class_name ) {

    // Only our own classes and our bundled vendor classes are resolved here
    if( strpos($class_name, 'Waterfall_Events\\') !== 0 && strpos($class_name, 'MakeitWorkPress\\') !== 0 ) {
        return;
    }

    $called_class       = str_replace( '\\', '/', str_replace( '_', '-', $class_name ) );

    $class_names        = explode( '/', preg_replace( '/^Waterfall-Events\//', '', $called_class ) );
    $final_class        = array_pop($class_names);
    $class_rel_path     = $class_names ? implode('/', $class_names) . '/class-' . $final_class : 'class-' . $final_class;
    $class_file         = __DIR__ .  '/classes/' . strtolower( $class_rel_path ) . '.php';

    if( strpos($class_name, 'Waterfall_Events\\') === 0 ) {

        if( file_exists($class_file) ) {
            require_once( $class_file );
        }

        return;

    }

    // Require Vendor (composer) classes
    if( ! isset($class_names[0]) || $class_names[0] !== 'MakeitWorkPress' || ! isset($class_names[1]) ) {
        return;
    }

    array_splice($class_names, 2, 0, 'src');
    $class_names[0] = strtolower($class_names[0]);
    $class_names[1] = strtolower($class_names[1]);

    $vendor_class_file = __DIR__ . '/vendor/' . implode('/', $class_names) . '/' . $final_class . '.php';

    if( file_exists($vendor_class_file) ) {
        require_once( $vendor_class_file );
    }

} );

/**
 * Defines our constants.
 *
 * The version is read straight from the plugin header above, so it only has to be maintained
 * in one place. get_file_data() lives in wp-includes/functions.php, which is loaded long before
 * plugins are, so it is safe to call this early.
 *
 * These are defined at file scope rather than on plugins_loaded, because during activation the
 * plugin file is included after that hook has already fired.
 */
defined( 'WFE_PATH' ) or define( 'WFE_PATH', plugin_dir_path( __FILE__ ) );
defined( 'WFE_URI' ) or define( 'WFE_URI', plugin_dir_url( __FILE__ ) );

if( ! defined('WFE_VERSION') ) {
    define( 'WFE_VERSION', ( function() {
        $header = get_file_data( __FILE__, ['version' => 'Version'] );
        return $header['version'] ? $header['version'] : '0.0.0';
    } )() );
}

/**
 * Boots our plugin
 */
add_action( 'plugins_loaded', function() {
    Waterfall_Events\Plugin::instance();
} );

/**
 * Schedules a flush of the rewrite rules upon activation.
 *
 * Our post type and taxonomies are registered on init by the parent theme, which is long after
 * this hook has run, so flushing here would store a set of rules that misses our event rules.
 * Instead we only invalidate the stored rewrite version, after which the actual flush happens
 * on wp_loaded through Plugin::maybe_flush_rewrite_rules().
 */
register_activation_hook( __FILE__, function() {
    delete_option( 'wfe_rewrite_version' );
} );

/**
 * Stops the daily extension of recurring events when the plugin is deactivated. It is scheduled again on activation.
 * When the plugin is deactivated for the whole network, this is done for every site of the network.
 */
register_deactivation_hook( __FILE__, function( $network_wide = false ) {

    if( ! is_multisite() || ! $network_wide ) {
        wp_clear_scheduled_hook( 'wfe_daily' );
        return;
    }

    foreach( get_sites(['fields' => 'ids', 'number' => 0]) as $site_id ) {
        switch_to_blog( $site_id );
        wp_clear_scheduled_hook( 'wfe_daily' );
        restore_current_blog();
    }

} );
