<?php
/**
 * Displays the details for a single event, such as the dates, price, terms, website and registration button
 */
namespace Waterfall_Events\Views\Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Details extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Event Details',
        'description'   => 'Displays the dates, price, categories, tags, website and registration button of an event.',
        'icon'          => 'info-outline',
        'keywords'      => ['details', 'information', 'dates', 'price', 'event']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'card-background'           => ['label' => __('Card Background', 'wfe'), 'type' => 'background'],
            'card-border'               => ['label' => __('Card Border Color', 'wfe'), 'type' => 'color'],
            'title-color'               => ['label' => __('Title Color', 'wfe'), 'type' => 'color'],
            'title-size'                => ['label' => __('Title Size', 'wfe'), 'type' => 'font-size'],
            'detail-title-color'        => ['label' => __('Detail Titles Color', 'wfe'), 'type' => 'color'],
            'detail-title-size'         => ['label' => __('Detail Titles Size', 'wfe'), 'type' => 'font-size'],
            'icon-color'                => ['label' => __('Icon Color', 'wfe'), 'type' => 'color'],
            'register-background'       => ['label' => __('Registration Button Background', 'wfe'), 'type' => 'background'],
            'register-color'            => ['label' => __('Registration Button Text Color', 'wfe'), 'type' => 'color'],
            'status-background'         => ['label' => __('Status Background', 'wfe'), 'type' => 'background'],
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
            'post_id'           => ['type' => 'integer', 'default' => 0, 'min' => 0],     // The event, defaults to the current post
            'title'             => ['type' => 'string', 'default' => ''],                 // Defaults to the customizer setting
            'titles'            => ['type' => 'boolean', 'default' => true],              // Show the titles above each detail
            'style'             => ['type' => 'string', 'default' => 'card', 'enum' => ['card', 'plain']],
            'dates'             => ['type' => 'boolean', 'default' => true],
            'price'             => ['type' => 'boolean', 'default' => true],
            'categories'        => ['type' => 'boolean', 'default' => true],
            'tags'              => ['type' => 'boolean', 'default' => true],
            'website'           => ['type' => 'boolean', 'default' => true],
            'register'          => ['type' => 'boolean', 'default' => true],
            'register_label'    => ['type' => 'string', 'default' => ''],                 // Defaults to the label of the event or the customizer
            'attendance'        => ['type' => 'boolean', 'default' => true],              // Show if the event is online, with the link to join
            'calendar'          => ['type' => 'boolean', 'default' => true],              // Show links to add the event to a calendar
            'upcoming'          => ['type' => 'integer', 'default' => 1, 'min' => 1, 'max' => 50] // The number of upcoming dates of recurring events
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        if( $attributes['title'] === '' ) {
            unset($attributes['title']);
        }

        $attributes['class'] = $attributes['style'] === 'card' ? 'wfe-card' : 'wfe-plain';
        unset($attributes['style']);

        return $attributes;

    }

    protected function initialize() {

        // Parameters
        $this->params = wp_parse_args( $this->params, [
            'attendance'        => true,
            'attendance_title'  => __('Attendance', 'wfe'),
            'calendar'          => false,
            'calendar_title'    => __('Add to Calendar', 'wfe'),
            'categories'        => true,
            'categories_title'  => __('Event Category', 'wfe'),
            'class'             => 'wfe-card', // Optional display class
            'dates'             => true,
            'dates_title'       => __('Event Date', 'wfe'),
            'post_id'           => 0, // The event, defaults to the current post
            'price'             => true,
            'price_title'       => __('Event Price', 'wfe'),
            'register'          => true,
            'register_label'    => '',
            'register_title'    => __('Event Registration', 'wfe'),
            'tags'              => true,
            'tags_title'        => __('Event Tags', 'wfe'),
            'title'             => $this->layout['events_details_title'],
            'titles'            => true, // Show titles or not
            'upcoming'          => 1, // The number of upcoming dates of recurring events
            'website'           => true,
            'website_title'     => __('Event Website', 'wfe')
        ] );

    }

    /**
     * Formats the details
     */
    protected function format() {

        $id = $this->get_event_id( $this->params['post_id'] );

        if( ! $id ) {
            return;
        }

        /**
         * Default props
         */
        $this->props    = [
            'attendance'    => false,
            'calendar'      => false,
            'class'     => $this->params['class'],
            'dates'     => false,
            'price'     => false,
            'terms'     => false,
            'website'   => false,
            'register'  => false
        ];

        /**
         * Default titles
         */
        if( $this->params['titles'] ) {
            foreach( ['attendance_title', 'calendar_title', 'dates_title', 'price_title', 'register_title', 'title', 'website_title'] as $prop ) {
                $this->props[$prop] = $this->params[$prop];
            }
        }

        /**
         * Dates
         */
        if( $this->params['dates'] ) {
            $this->props['dates'] = (new Dates(['post_id' => $id, 'upcoming' => max(1, (int) $this->params['upcoming'])] + $this->untrusted()))->render(false);
        }

        /**
         * Online events
         */
        if( $this->params['attendance'] ) {
            $this->props['attendance'] = self::get_attendance( $id );
        }

        /**
         * Add to calendar
         */
        if( $this->params['calendar'] ) {
            $this->props['calendar'] = (new Add_To_Calendar(['post_id' => $id] + $this->untrusted()))->render(false);
        }

        /**
         * Price
         */
        if( $this->params['price'] ) {
            $this->props['price'] = (new Price(['post_id' => $id] + $this->untrusted()))->render(false);
        }

        /**
         * Register
         */
        if( $this->params['register'] ) {
            $this->props['register'] = $this->get_register_button( $id, $this->params['register_label'] );
        }

        /**
         * Related terms to the event
         */
        $taxonomies = [];

        foreach( ['categories' => 'events_category', 'tags' => 'events_tag'] as $key => $taxonomy ) {

            if( ! $this->params[$key] ) {
                continue;
            }

            $taxonomies[$taxonomy] = [
                'after'     => '',
                'before'    => $this->params['titles'] ? '<h3>' . esc_html($this->params[$key . '_title']) . '</h3>' : '',
                'icon'      => '',
                'schema'    => '',
                'seperator' => ', '
            ];

        }

        if( $taxonomies ) {
            $this->props['terms'] = wpc_atom( 'termlist', ['id' => $id, 'taxonomies' => $taxonomies], false );
        }

        /**
         * The event website (external)
         */
        if( $this->params['website'] ) {
            $link                   = esc_url( (string) get_post_meta($id, 'wfe_website', true) );
            $label                  = untrailingslashit( preg_replace('/^https?:\/\/(www\.)?/i', '', $link) );
            $this->props['website'] = $link ? '<a href="' . $link  . '" target="_blank" rel="noopener" title="' . esc_attr($this->params['website_title']) . '">' . esc_html( $label ? $label : $link ) . '</a>' : '';
        }

    }

    /**
     * Returns how an online event is attended, with the link to join. Empty for events on location.
     *
     * @param int $id The ID of the event
     * @return string The HTML
     */
    public static function get_attendance( $id ) {

        $attendance = wfe_get_event_attendance( $id );

        if( $attendance === 'offline' ) {
            return '';
        }

        $labels = ['online' => __('Online event', 'wfe'), 'mixed' => __('Online and on location', 'wfe')];
        $url    = esc_url( (string) get_post_meta($id, 'wfe_online_url', true) );
        $html   = '<span class="wfe-attendance wfe-attendance-' . esc_attr($attendance) . '"><i class="fas fa-video" aria-hidden="true"></i>' . esc_html($labels[$attendance]) . '</span>';

        if( $url ) {
            $html .= ' <a class="wfe-attendance-link" href="' . $url . '" target="_blank" rel="noopener nofollow">' . esc_html__('Join online', 'wfe') . '</a>';
        }

        return $html;

    }

}
