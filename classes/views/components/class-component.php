<?php
/**
 * Contains the class abstraction for our components
 *
 * Components can be used in PHP (trusted input), and through Elementor widgets and blocks (untrusted input).
 * For the latter, each component defines a schema of attributes in get_atts(), in the same fashion as WP Components.
 * This schema is used to register the block attributes, to sanitize input from blocks and widgets and to map the input to parameters.
 */
namespace Waterfall_Events\Views\Components;
use ReflectionClass as ReflectionClass;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

abstract class Component {

    /**
     * The names of block attributes for attributes of components that are reserved by WordPress for blocks.
     * The style of a component, such as the display style of the rating, is display_style in blocks, as style holds the block supports.
     */
    const BLOCK_ALIASES = ['style' => 'display_style'];

    /**
     * Contains the block settings, such as the title, description, icon and keywords. If empty, no block is registered.
     * @access public
     */
    public static $block = [];

    /**
     * Contains our customizer layout options, including the defaults of this plugin
     * @access protected
     */
    protected $layout = [];

    /**
     * Contains our general options
     * @access protected
     */
    protected $options = [];

    /**
     * Contains the parameters for a component
     * @access public
     */
    public $params = [];

    /**
     * Contains the public properties, used in the template
     * @access public
     */
    public $props = [];

    /**
     * Contains the template
     * @access protected
     */
    protected $template = '';

    /**
     * Set up our parameters and component
     *
     * @param array     $params     The parameters for our component
     * @param boolean   $format     If we want to query and format by default
     * @param boolean   $render     If we want to render by default
     */
    public function __construct( $params = [], $format = true, $render = false ) {

        $this->layout   = wfe_get_layout();
        $this->options  = (array) wf_get_data('options');
        $this->params   = is_array($params) ? $params : [];

        $this->initialize();

        // If format is true, we query and format
        if( $format ) {
            $this->format();
        }

        // Default template
        $class          = strtolower( (new ReflectionClass($this))->getShortName() );
        $this->template = apply_filters( 'wfe_components_template_' . $class, WFE_PATH . 'templates/components/' . $class  . '.php' );
        $this->props    = apply_filters( 'wfe_components_props_' . $class, $this->props, $this->params );

        // If render is true, we render by default
        if( $render ) {
            $this->render();
        }

    }

    /**
     * This function initializes our components, and set its default parameters
     */
    abstract protected function initialize();

    /**
     * This function should be present at children - it queries components data from the database and formates its for use, setting the properties
     */
    abstract protected function format();

    /**
     * Returns the schema of the attributes that can be set through blocks and widgets.
     * Each attribute has a type (string, boolean, integer, number or array) and a default, and optionally:
     * - enum: the allowed values (string)
     * - items: the type of array items, integer (such as term ids) or string
     * - format: text (sanitize_text_field, the default), key (sanitize_key), textarea, url, json or locale for strings
     * - min, max: limits for integers and numbers
     *
     * @return array The attribute schema
     */
    public static function get_atts() {
        return [];
    }

    /**
     * The parts of the block of this component that can be styled in the block editor, such as the title or button of the items
     * in a list. Each part has a label, a css selector within the block and the styles it supports: color, background, typography
     * (including alignment), border and spacing (padding and margin). See MakeitWorkPress\WP_Components\Parts of the Waterfall theme.
     *
     * @return array The parts, as key => ['label' => '', 'selector' => '', 'supports' => [], 'variables' => [], 'properties' => []]
     */
    public static function get_parts() {
        return [];
    }

    /**
     * The supports of parts with text, boxes (such as cards) and buttons
     */
    const PART_TEXT     = ['color', 'typography', 'spacing'];
    const PART_BOX      = ['background', 'border', 'spacing'];
    const PART_BUTTON   = ['color', 'background', 'typography', 'border', 'spacing'];

    /**
     * Returns the definition of a part
     *
     * @param string $label     The label
     * @param string $selector  The css selector within the block
     * @param array  $supports  The supported styles
     * @param array  $variables Styles that are set as css custom property on the block, as style => property
     *
     * @return array The part
     */
    protected static function part( $label, $selector, array $supports, array $variables = [] ) {
        return ['label' => $label, 'selector' => $selector, 'supports' => $supports, 'variables' => $variables];
    }

    /**
     * Returns the parts of a button: the button itself and its hover state
     *
     * @param string $key       The key of the part
     * @param string $label     The label
     * @param string $selector  The css selector of the button
     *
     * @return array The parts
     */
    protected static function button_parts( $key, $label, $selector ) {
        $hover = implode( ', ', array_map( function( $item ) { return trim($item) . ':hover'; }, explode( ',', $selector ) ) );

        return [
            $key            => self::part( $label, $selector, self::PART_BUTTON ),
            $key . '-hover' => self::part( sprintf( __('%s on Hover', 'wfe'), $label ), $hover, ['color', 'background', 'border'] )
        ];
    }

    /**
     * Returns the parts of event dates, as displayed by the dates component and in other components
     *
     * @return array The parts
     */
    protected static function dates_parts() {
        return [
            'dates'         => self::part( __('Dates', 'wfe'), '.wfe-dates', self::PART_TEXT ),
            'dates-days'    => self::part( __('Days', 'wfe'), '.wfe-dates-day', self::PART_TEXT ),
            'dates-times'   => self::part( __('Times', 'wfe'), '.wfe-dates-time, .wfe-dates-seperator', self::PART_TEXT ),
            'dates-titles'  => self::part( __('Date Titles', 'wfe'), '.wfe-dates-title', self::PART_TEXT ),
            'dates-extra'   => self::part( __('Recurrence and Timezone', 'wfe'), '.wfe-dates-recurrence, .wfe-dates-timezone', self::PART_TEXT ),
            'status'        => self::part( __('Status', 'wfe'), '.wfe-status', self::PART_BUTTON )
        ];
    }

    /**
     * Returns the parts of the price of an event
     *
     * @return array The parts
     */
    protected static function price_parts() {
        return [
            'price'             => self::part( __('Price', 'wfe'), '.wfe-price', self::PART_BUTTON ),
            'price-currency'    => self::part( __('Price Currency', 'wfe'), '.wfe-price-currency', self::PART_TEXT )
        ];
    }

    /**
     * Returns the parts of components with a card or plain style, such as the details, organizers and locations
     *
     * @return array The parts
     */
    protected static function card_parts() {
        return [
            'card'          => self::part( __('Card', 'wfe'), '.wfe-single-info', self::PART_BOX ),
            'title'         => self::part( __('Title', 'wfe'), '.wfe-single-info > h2', self::PART_TEXT ),
            'item-titles'   => self::part( __('Item Titles', 'wfe'), '.wfe-single-info h3, .wfe-single-info h3 a', self::PART_TEXT ),
            'links'         => self::part( __('Links', 'wfe'), '.wfe-single-info a:not(.atom-button)', self::PART_TEXT ),
            'links-hover'   => self::part( __('Links on Hover', 'wfe'), '.wfe-single-info a:not(.atom-button):hover', ['color'] )
        ];
    }

    /**
     * Returns the parts of the add to calendar links
     *
     * @return array The parts
     */
    protected static function calendar_links_parts() {
        // As specific as the links of cards, such as in the details, and defined after them, so these styles take precedence
        return self::button_parts( 'calendar-toggle', __('Add to Calendar Button', 'wfe'), '.wfe-add-to-calendar .wfe-add-to-calendar-toggle' ) + [
            'calendar-links-box'    => self::part( __('Add to Calendar Links Box', 'wfe'), '.wfe-add-to-calendar .wfe-add-to-calendar-links', self::PART_BOX ),
            'calendar-links'        => self::part( __('Add to Calendar Links', 'wfe'), '.wfe-add-to-calendar .wfe-add-to-calendar-links a', self::PART_TEXT ),
            'calendar-links-hover'  => self::part( __('Add to Calendar Links on Hover', 'wfe'), '.wfe-add-to-calendar .wfe-add-to-calendar-links a:hover', ['color'] )
        ];
    }

    /**
     * Returns the parts of the icons and the registration button, which are part of several components
     *
     * @return array The parts
     */
    protected static function icon_register_parts() {
        return [
            'icons' => self::part( __('Icons', 'wfe'), '.fa, .fas, .far', self::PART_TEXT )
        ] + self::button_parts( 'register', __('Registration Button', 'wfe'), '.wfe-registration-btn' );
    }

    /**
     * Returns the parts of the items in a list of posts, which uses the posts molecule of WP Components
     *
     * @return array The parts
     */
    protected static function list_parts() {
        return [
            'item'          => self::part( __('Items', 'wfe'), '.molecule-post', self::PART_BOX ),
            'image'         => self::part( __('Images', 'wfe'), '.entry-image img', ['border'] ),
            'title'         => self::part( __('Titles', 'wfe'), '.entry-title, .entry-title a', self::PART_TEXT ),
            'title-hover'   => self::part( __('Titles on Hover', 'wfe'), '.entry-title a:hover', ['color'] ),
            'text'          => self::part( __('Text', 'wfe'), '.entry-content, .entry-content .atom-content', self::PART_TEXT )
        ] + self::button_parts( 'button', __('Buttons', 'wfe'), '.entry-footer > .atom-button' ) + [
            'pagination'    => self::part( __('Pagination', 'wfe'), '.atom-pagination .page-numbers', self::PART_BUTTON ),
            'pagination-current' => self::part( __('Current Page', 'wfe'), '.atom-pagination .page-numbers.current', ['color', 'background', 'border'] )
        ];
    }

    /**
     * Converts the attributes of a block into the attributes of the component, see BLOCK_ALIASES.
     * Blocks saved before the alias was introduced may still have the attribute of the component, such as a style of text.
     *
     * @param array $attributes The block attributes
     * @param array $saved      The attributes as saved in the content
     *
     * @return array The attributes of the component
     */
    public static function from_block_attributes( array $attributes, array $saved = [] ) {

        foreach( self::BLOCK_ALIASES as $key => $alias ) {

            // The attribute of WordPress, such as the style object of the block supports, is not an attribute of the component
            unset( $attributes[$key] );

            if( ! array_key_exists($key, static::get_atts()) ) {
                continue;
            }

            if( isset($attributes[$alias]) ) {
                $attributes[$key] = $attributes[$alias];
            }

            if( isset($saved[$key]) && is_string($saved[$key]) && ( ! isset($saved[$alias]) || $saved[$alias] === '' ) ) {
                $attributes[$key] = $saved[$key];
            }

            unset( $attributes[$alias] );
        }

        return $attributes;

    }

    /**
     * Returns the attributes in the format used by register_block_type
     *
     * @return array The block attributes
     */
    public static function get_block_attributes() {

        $attributes = [];

        foreach( static::get_atts() as $key => $att ) {

            // Attributes that are used by WordPress for blocks, such as style for the block supports, have another name
            $key = isset(self::BLOCK_ALIASES[$key]) ? self::BLOCK_ALIASES[$key] : $key;

            $attribute = ['type' => $att['type'], 'default' => $att['default']];

            if( $att['type'] === 'array' ) {
                $attribute['items'] = ['type' => isset($att['items']) && $att['items'] === 'integer' ? 'integer' : 'string'];
            }

            if( isset($att['enum']) ) {
                $attribute['enum'] = $att['enum'];
            }

            $attributes[$key] = $attribute;

        }

        return $attributes;

    }

    /**
     * Sanitizes untrusted input, such as block attributes and Elementor settings, against the attribute schema.
     * Unknown keys are dropped and missing keys get their default value.
     *
     * @param array $input The input
     *
     * @return array The sanitized attributes
     */
    public static function sanitize_attributes( $input ) {

        $input      = is_array($input) ? $input : [];
        $attributes = [];

        foreach( static::get_atts() as $key => $att ) {
            $attributes[$key] = array_key_exists($key, $input) ? self::sanitize_value( $input[$key], $att ) : $att['default'];
        }

        return $attributes;

    }

    /**
     * Sanitizes a single value according to its schema
     *
     * @param mixed $value  The value
     * @param array $att    The schema for this value
     *
     * @return mixed The sanitized value
     */
    private static function sanitize_value( $value, $att ) {

        switch( $att['type'] ) {
            case 'boolean':
                // Also supports the 'yes' and '' values of Elementor switchers and the 'true' and 'false' strings from shortcodes
                return is_bool($value) ? $value : filter_var( $value, FILTER_VALIDATE_BOOLEAN );
            case 'integer':
                $value = is_numeric($value) ? intval($value) : intval($att['default']);
                break;
            case 'number':
                $value = is_numeric($value) ? floatval($value) : floatval($att['default']);
                break;
            case 'array':
                if( isset($att['items']) && $att['items'] === 'integer' ) {
                    return wfe_parse_id_list( $value, 200 );
                }

                $value = is_array($value) ? array_values( array_filter($value, 'is_scalar') ) : [];
                $value = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $value ) ) ) );

                return isset($att['enum']) ? array_values( array_intersect($value, $att['enum']) ) : $value;
            default:

                if( ! is_scalar($value) ) {
                    return $att['default'];
                }

                $value = self::sanitize_string( (string) $value, isset($att['format']) ? $att['format'] : 'text' );

                if( isset($att['enum']) && ! in_array($value, $att['enum'], true) ) {
                    return $att['default'];
                }

                return $value;
        }

        // Limits for integers and numbers
        if( isset($att['min']) && $value < $att['min'] ) {
            $value = $att['min'];
        }

        if( isset($att['max']) && $value > $att['max'] ) {
            $value = $att['max'];
        }

        return $value;

    }

    /**
     * Sanitizes a string according to its format
     *
     * @param string $value  The value
     * @param string $format The format
     *
     * @return string The sanitized string
     */
    private static function sanitize_string( $value, $format ) {

        switch( $format ) {
            case 'key':
                return sanitize_key( $value );
            case 'textarea':
                return sanitize_textarea_field( $value );
            case 'url':
                return esc_url_raw( $value );
            case 'json':
                // Map styles: only a valid JSON array is accepted, which is encoded again so nothing but JSON can be printed
                $decoded = json_decode( $value, true );
                return is_array($decoded) ? (string) wp_json_encode( $decoded ) : '';
            case 'locale':
                return preg_match( '/^[a-z]{2,3}(-[a-z]{2,4})?$/i', $value ) ? $value : '';
            default:
                return sanitize_text_field( $value );
        }

    }

    /**
     * Converts sanitized attributes into the parameters for the component.
     * By default, the attributes equal the parameters. Components can override this.
     *
     * @param array $attributes The sanitized attributes
     *
     * @return array The parameters
     */
    protected static function attributes_to_params( $attributes ) {
        return $attributes;
    }

    /**
     * Renders a component from untrusted attributes, such as block attributes or Elementor widget settings
     *
     * @param array $attributes The attributes, as defined in get_atts()
     *
     * @return string The rendered component
     */
    public static function render_attributes( $attributes ) {

        $params     = static::attributes_to_params( static::sanitize_attributes($attributes) );
        $params     = array_merge( $params, ['untrusted' => true] );
        $component  = new static( $params );

        return (string) $component->render(false);

    }

    /**
     * Renders a component
     *
     * @param boolean   $render  If set to false, returns the given template
     * @return string|null The rendered template if $render is false
     */
    public function render( $render = true ) {

        if( ! $this->props || ! file_exists($this->template) ) {
            return $render ? null : '';
        }

        // Cast our object properties into the template variables, so they are accessible by the template file.
        $props = $this->props;

        foreach( $this->props as $key => $value ) {
            if( is_string($key) && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $key) && ! in_array($key, ['this', 'props', 'render'], true) ) {
                ${$key} = $value;
            }
        }

        if( ! $render ) {
            ob_start();
        }

        require( $this->template );

        if( ! $render ) {
            return ob_get_clean();
        }

        return null;

    }

    /**
     * Returns the id of the event for single event components.
     *
     * Uses the given id, or the current post. The post should be an event that may be viewed by the current visitor, so that
     * blocks and widgets, which can be edited by contributors, can not be used to display the data of private or draft events.
     *
     * @param mixed $id The given id
     * @return int The event id, or 0 if there is no valid event
     */
    protected function get_event_id( $id = 0 ) {

        $id = $id ? absint($id) : (int) get_the_ID();

        if( ! $id || get_post_type($id) !== 'events' ) {
            return 0;
        }

        if( ! empty($this->params['untrusted']) && ! is_post_publicly_viewable($id) && ! current_user_can('read_post', $id) ) {
            return 0;
        }

        // The details of password protected events are only shown after the password is entered, like the content
        if( post_password_required($id) ) {
            return 0;
        }

        return $id;

    }

    /**
     * Passes on whether our parameters are untrusted to nested components
     *
     * @return array
     */
    protected function untrusted() {
        return empty($this->params['untrusted']) ? [] : ['untrusted' => true];
    }

    /**
     * Returns the label of the registration button for an event
     *
     * @param int    $id    The event id
     * @param string $label The label set for the component
     *
     * @return string The label
     */
    protected function get_register_label( $id, $label = '' ) {

        $custom = get_post_meta( $id, 'wfe_registration_label', true );

        if( $custom ) {
            return $custom;
        }

        if( $label ) {
            return $label;
        }

        return $this->layout['events_register_label'] ? $this->layout['events_register_label'] : __('Register', 'wfe');

    }

    /**
     * Returns the registration button of an event
     *
     * @param int    $id    The event id
     * @param string $label The label set for the component
     *
     * @return string The button, or an empty string if the event has no registration link
     */
    protected function get_register_button( $id, $label = '' ) {

        $link = esc_url_raw( (string) get_post_meta($id, 'wfe_registration', true) );

        if( ! $link ) {
            return '';
        }

        return (string) wpc_atom( 'button', [
            'attributes'    => ['class' => 'wfe-registration-btn primary', 'href' => $link, 'target' => '_blank', 'rel' => 'noopener'],
            'label'         => esc_html( $this->get_register_label($id, $label) )
        ], false );

    }

    /**
     * Adds taxonomy and period filters to query arguments
     *
     * @param array $args   The query arguments
     * @param array $params The parameters, which may contain categories, tags (term ids), period and tax_query
     *
     * @return array The query arguments
     */
    protected static function filter_query_args( $args, $params ) {

        $tax_query = isset($params['tax_query']) && is_array($params['tax_query']) ? $params['tax_query'] : [];

        foreach( ['categories' => 'events_category', 'tags' => 'events_tag'] as $key => $taxonomy ) {

            $terms = isset($params[$key]) ? wfe_parse_id_list($params[$key]) : [];

            if( $terms ) {
                $tax_query[] = ['taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $terms];
            }

        }

        if( $tax_query ) {
            $args['tax_query'] = array_merge( ['relation' => 'AND'], $tax_query );
        }

        return wfe_add_period_query_args( $args, isset($params['period']) ? $params['period'] : 'all' );

    }

}
