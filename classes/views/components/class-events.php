<?php
/**
 * Displays events in a list or grid, using the posts molecule of WP Components
 */
namespace Waterfall_Events\Views\Components;
use WP_Query as WP_Query;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Events extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Events List',
        'description'   => 'Displays events in a list or grid, including their dates, location and other details.',
        'icon'          => 'list-view',
        'keywords'      => ['events', 'list', 'grid', 'agenda', 'upcoming']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'icon-color'                => ['label' => __('Icon Color', 'wfe'), 'type' => 'color'],
            'register-background'       => ['label' => __('Registration Button Background', 'wfe'), 'type' => 'background'],
            'register-color'            => ['label' => __('Registration Button Text Color', 'wfe'), 'type' => 'color'],
            'price-background'          => ['label' => __('Price Background', 'wfe'), 'type' => 'background'],
            'price-color'               => ['label' => __('Price Text Color', 'wfe'), 'type' => 'color']
        ];
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'inherit'           => ['type' => 'boolean', 'default' => false],                          // Uses the main query on event archives, such as in the archive templates of the site editor
            'view'              => ['type' => 'string', 'default' => 'list', 'enum' => ['list', 'grid']],
            'columns'           => ['type' => 'string', 'default' => 'full', 'enum' => ['full', 'half', 'third', 'fourth', 'fifth']],
            'gap'               => ['type' => 'string', 'default' => 'default', 'enum' => ['default', 'none', 'tiny', 'small', 'medium', 'large', 'huge']],
            'number'            => ['type' => 'integer', 'default' => 10, 'min' => 1, 'max' => 100],
            'sort'              => ['type' => 'string', 'default' => 'event_date', 'enum' => ['event_date', 'event_date_desc', 'post_date', 'title']],
            'period'            => ['type' => 'string', 'default' => 'all', 'enum' => ['all', 'upcoming', 'past']],
            'filter_categories' => ['type' => 'array', 'items' => 'integer', 'default' => []],      // Only show events in these categories
            'filter_tags'       => ['type' => 'array', 'items' => 'integer', 'default' => []],      // Only show events with these tags
            'pagination'        => ['type' => 'boolean', 'default' => false],
            'none'              => ['type' => 'string', 'default' => ''],
            'excerpt'           => ['type' => 'boolean', 'default' => false],
            'location'          => ['type' => 'boolean', 'default' => true],
            'date'              => ['type' => 'boolean', 'default' => true],
            'price'             => ['type' => 'boolean', 'default' => false],
            'categories'        => ['type' => 'boolean', 'default' => false],
            'tags'              => ['type' => 'boolean', 'default' => false],
            'register'          => ['type' => 'boolean', 'default' => false],
            'title_tag'         => ['type' => 'string', 'default' => 'h3', 'enum' => ['h2', 'h3', 'h4', 'h5', 'h6', 'p']],
            'image_size'        => ['type' => 'string', 'default' => 'thumbnail', 'format' => 'key'],
            'image_float'       => ['type' => 'string', 'default' => 'left', 'enum' => ['left', 'right', 'center', 'none']],
            'image_enlarge'     => ['type' => 'boolean', 'default' => false],
            'appear'            => ['type' => 'string', 'default' => 'bottom', 'enum' => ['', 'bottom', 'top', 'left', 'right']],
            'height'            => ['type' => 'integer', 'default' => 0, 'min' => 0, 'max' => 2000]
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        $query = self::filter_query_args( [
            'posts_per_page'    => $attributes['number'],
            'post_status'       => 'publish',
            'post_type'         => 'events'
        ], [
            'categories'        => $attributes['filter_categories'],
            'period'            => $attributes['period'],
            'tags'              => $attributes['filter_tags']
        ] );

        // Only registered image sizes can be used
        if( ! in_array($attributes['image_size'], get_intermediate_image_sizes(), true) && $attributes['image_size'] !== 'full' ) {
            $attributes['image_size'] = 'thumbnail';
        }

        $attributes['query'] = $query;

        // On event archives, the events of the main query are displayed, with its pagination
        if( $attributes['inherit'] && self::is_events_archive() ) {
            $attributes['query']        = $GLOBALS['wp_query'];
            $attributes['pagination']   = true;
        }

        unset( $attributes['inherit'], $attributes['number'], $attributes['period'], $attributes['filter_categories'], $attributes['filter_tags'] );

        return $attributes;

    }

    /**
     * Whether the main query displays events, such as the event archive and the archives of event categories, tags, locations and organizers.
     * Previews in the block editor don't have such a query.
     *
     * @return bool
     */
    public static function is_events_archive() {
        if( wp_doing_ajax() || ( defined('REST_REQUEST') && REST_REQUEST ) || ! isset($GLOBALS['wp_query']) || ! $GLOBALS['wp_query'] instanceof \WP_Query ) {
            return false;
        }

        return is_post_type_archive('events') || is_tax( wfe_get_taxonomies() );
    }

    protected function initialize() {

        $this->params = wp_parse_args( $this->params, [
            'appear'        => 'bottom',    // How a post appears, bottom, left, right, top or false
            'categories'    => false,       // Show the event category
            'columns'       => 'full',      // Accepts full, half, third, fourth or fifth
            'date'          => true,        // Shows the event date
            'excerpt'       => false,       // Show an excerpt or not
            'gap'           => 'default',   // Gap between items, accepts default, none, tiny, small, medium, large, huge
            'height'        => '',          // The minimum height of the element in pixel
            'image_enlarge' => false,       // Enlarge the featured image
            'image_float'   => 'left',      // Default float of image (left, right, center or none)
            'image_size'    => 'thumbnail', // Size of the image used
            'location'      => true,        // Show the location of the event in the list
            'none'          => '',          // Optional text that is shown when no events are found
            'pagination'    => false,       // Shows the pagination
            'price'         => false,       // Show the price of an event
            'query'         => null,        // Accepts a WP_Query object or an array of query_args
            'register'      => false,       // Show the registration button for an event
            'schema'        => true,        // If enabled, adds the events as a list to the structured data (JSON-LD) of the page
            'sort'          => '',          // Sort by post_date, event_date, event_date_desc or title
            'tags'          => false,       // Show the event tag
            'title_tag'     => 'h3',        // The tag used for the title
            'view'          => 'list'       // List or grid display
        ] );

    }

    /**
     * Formats the details
     */
    protected function format() {

        $no_schema = isset($this->options['scheme_post_types_disable']) && is_array($this->options['scheme_post_types_disable']) ? $this->options['scheme_post_types_disable'] : [];
        $schema    = $this->params['schema'] && ! in_array('events', $no_schema, true);

        // Default query arguments
        if( ! $this->params['query'] ) {
            $this->params['query'] = [
                'posts_per_page'  => get_option('posts_per_page'),
                'post_status'     => 'publish',
                'post_type'       => 'events',
            ];
        }

        // Sorting only applies to query arguments, a query object is already executed
        if( is_array($this->params['query']) && $this->params['sort'] && ! isset($this->params['query']['orderby']) ) {
            $this->params['query'] = wfe_add_sort_query_args( $this->params['query'], $this->params['sort'] );
        }

        $this->props = [
            'attributes'        => [
                'class'           => 'wfe-events',
            ],
            'grid_gap'        => $this->params['gap'],
            'none'            => $this->params['none'] ? $this->params['none'] : __('No events are found', 'wfe'),
            'pagination'      => $this->params['pagination'] ? ['type' => 'numbers'] : false,
            'post_properties' => [
              'appear'          => $this->params['appear'],
              'attributes'      => [
                'style'           => [
                  'min-height'    => $this->params['height'] ? absint($this->params['height']) . 'px' : ''
                ]
              ],
              'content_atoms'   => $this->params['excerpt'] ? ['content' => ['atom' => 'content', 'properties' => ['type' => 'excerpt']]] : [],
              'footer_atoms'    => [],
              'grid'            => $this->params['columns'],
              'header_atoms'    => [
                  'title'         => [
                      'atom'        => 'title',
                      'properties'  => [
                        'attributes'  => ['class' => 'entry-title'],
                        'link'        => 'post',
                        'tag'         => $this->params['title_tag']
                      ]
                  ]
              ],
              'image'           => [
                'attributes'      => [
                  'class'           => 'entry-image'
                ],
                'enlarge'         => $this->params['image_enlarge'],
                'float'           => $this->params['image_float'],
                'link'            => 'post',
                'size'            => $this->params['image_size']
              ]
            ],
            'query'           => $this->params['query'] instanceof WP_Query ? $this->params['query'] : null,
            'query_args'      => is_array($this->params['query']) ? $this->params['query'] : [],
            'schema'          => $schema,
            'view'            => $this->params['view']
        ];

        $this->props['post_properties']['footer_atoms'] = $this->get_footer_atoms();

    }

    /**
     * Returns the atoms that display the location and details of each event
     *
     * @return array The atoms
     */
    public function get_footer_atoms() {

        $atoms = [];

        if( $this->params['location'] ) {
            $atoms['location'] = [
                'atom'        => 'callback',
                'properties'  => [
                    'callback' => [$this, 'render_location']
                ]
            ];
        }

        // Event details
        if( $this->params['date'] || $this->params['price'] || $this->params['tags'] || $this->params['categories'] || $this->params['register'] ) {
            $atoms['details'] = [
                'atom'        => 'callback',
                'properties'  => [
                    'callback' => [$this, 'render_details']
                ]
            ];
        }

        return $atoms;

    }

    /**
     * Since we are using WP-Components, the render view is overwritten
     *
     * @param boolean   $render  If set to false, returns the given template
     * @return string|null The rendered events if $render is false
     */
    public function render( $render = true ) {

        if( ! $this->props ) {
            return $render ? null : '';
        }

        if( $render ) {
            wpc_molecule( 'posts', $this->props );
            return null;
        }

        return (string) wpc_molecule( 'posts', $this->props, false );

    }

    /**
     * Renders our event details
     */
    public function render_details() {

        $id = get_the_ID();

        if( ! $id ) {
            return;
        }

        $details = new Details( [
            'categories'        => $this->params['categories'],
            'class'             => 'wfe-events-item-details',
            'dates'             => $this->params['date'],
            'post_id'           => $id,
            'price'             => $this->params['price'],
            'register'          => $this->params['register'],
            'tags'              => $this->params['tags'],
            'titles'            => false,
            'website'           => false
        ] );

        $details->render();

    }

    /**
     * Renders the location for an event
     * (the primary location or a custom location)
     */
    public function render_location() {

        $id = get_the_ID();

        if( ! $id ) {
            return;
        }

        $location       = '';
        $meta_location  = get_post_meta( $id, 'wfe_location', true );
        $meta_location  = ( is_array($meta_location) ? $meta_location : [] ) + ['city' => '', 'country' => ''];

        // Use the custom location of the event, and the location terms otherwise
        if( $meta_location['city'] || $meta_location['country'] ) {
            $location = $meta_location['city'] ? $meta_location['city'] : $meta_location['country'];
        } else {
            $term_locations = wp_get_post_terms( $id, 'events_location', ['fields' => 'names'] );

            if( is_array($term_locations) && $term_locations ) {
                $location = implode( ', ', $term_locations );
            }
        }

        if( $location ) {
            echo '<div class="wfe-events-item-location"><i class="fas fa-map-marker"></i><span>' . esc_html( html_entity_decode($location, ENT_QUOTES, get_bloginfo('charset')) ) . '</span></div>';
        }

    }

}
