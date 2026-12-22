<?php
/**
 * Utility functions for Waterfall Events
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

/**
 * Retrieves data saved through the Waterfall theme, such as the theme options or the customizer layout.
 * Uses wf_get_data from the theme if it is available, and falls back to the stored values otherwise.
 * The plugin itself calls wf_get_data directly, as it only runs with the theme. This function is kept for extensions.
 *
 * @param string        $type The type of data, such as options, layout or customizer
 * @param string|array  $keys A single key, multiple keys or nothing to retrieve all data of the type
 *
 * @return mixed The data
 */
function wfe_get_data( $type = 'options', $keys = '' ) {

    if( function_exists('wf_get_data') ) {
        return wf_get_data( $type, $keys );
    }

    switch( $type ) {
        case 'layout':
            $data = get_theme_mod( 'waterfall_layout' );
            break;
        case 'customizer':
            $data = get_theme_mod( 'waterfall_customizer' );
            break;
        default:
            $data = get_option( 'waterfall_options' );
    }

    $data = is_array($data) ? $data : [];

    if( is_array($keys) ) {
        $values = [];
        foreach( $keys as $key ) {
            $values[$key] = isset($data[$key]) ? $data[$key] : false;
        }
        return $values;
    }

    if( $keys ) {
        return isset($data[$keys]) ? $data[$keys] : false;
    }

    return $data;

}

/**
 * Returns the default customizer (layout) values used by this plugin.
 *
 * The customizer stores the layout as a single theme mod (waterfall_layout). wp-custom-fields saves the configured defaults
 * of fields without a value when the customizer is saved, but until then these values do not exist. On the front-end, the
 * customizer configurations are not loaded either. Hence, this is the single source for these defaults: they are used as
 * fallbacks in the views and as defaults in the customizer configurations (config/customizer.php).
 *
 * The defaults equal what events displayed before these settings existed, so the appearance does not change after an update.
 *
 * @param string $key Optional key to return a single default
 *
 * @return mixed All defaults, or the default for the given key (null if it does not exist)
 */
function wfe_get_layout_defaults( $key = '' ) {

    static $defaults = null;

    if( $defaults === null ) {
        $defaults = apply_filters( 'wfe_layout_defaults', [
            // Single events: the position of each component (before or after the content, or empty to hide it)
            'events_summary_position'               => 'before',
            'events_dates_position'                 => '',
            'events_price_position'                 => '',
            'events_details_position'               => 'after',
            'events_organizers_position'            => 'after',
            'events_locations_position'             => 'after',
            'events_addtocalendar_position'         => '',

            // Single events: the properties of the components
            'events_components_style'               => 'card',
            'events_register_label'                 => __('Register', 'wfe'),
            'events_summary_description'            => true,
            'events_summary_register'               => true,
            'events_summary_dates'                  => true,
            'events_dates_summarize'                => false,
            'events_dates_separator'                => '-',
            'events_dates_upcoming'                 => 5,
            'events_dates_recurrence'               => true,
            'events_calendar_label'                 => __('Add to calendar', 'wfe'),
            'events_details_title'                  => __('Details', 'wfe'),
            'events_details_titles'                 => true,
            'events_details_dates'                  => true,
            'events_details_price'                  => true,
            'events_details_register'               => true,
            'events_details_website'                => true,
            'events_details_categories'             => true,
            'events_details_tags'                   => true,
            'events_details_attendance'             => true,
            'events_details_calendar'               => true,
            'events_organizers_title'               => __('Organizers', 'wfe'),
            'events_locations_title'                => __('Locations', 'wfe'),
            'events_locations_map'                  => true,
            'events_locations_zoom'                 => 12,

            // Archives: the display and the query
            'events_archive_display'                => 'default',
            'events_archive_sort'                   => '',
            'events_archive_period'                 => 'all',
            'events_archive_list'                   => false,
            'events_archive_subscribe'              => false,

            // Archives: the events list
            'events_archive_events_location'        => true,
            'events_archive_events_date'            => true,
            'events_archive_events_price'           => false,
            'events_archive_events_categories'      => false,
            'events_archive_events_tags'            => false,
            'events_archive_events_register'        => false,

            // Archives: the map
            'events_archive_map_lat'                => '52.090736',
            'events_archive_map_lng'                => '5.121420',
            'events_archive_map_zoom'               => 11,
            'events_archive_map_fit'                => true,
            'events_archive_map_cluster'            => false,
            'events_archive_map_clustersize'        => 60,
            'events_archive_map_filter_country'     => true,
            'events_archive_map_filter_categories'  => false,
            'events_archive_map_filter_tags'        => false,
            'events_archive_map_styles'             => '',

            // Archives: the calendar
            'events_archive_calendar_display'       => 'month',
            'events_archive_calendar_locale'        => '',
            'events_archive_calendar_source'        => 'local'
        ] );
    }

    if( $key ) {
        return array_key_exists($key, $defaults) ? $defaults[$key] : null;
    }

    return $defaults;

}

/**
 * Merges saved layout values with our defaults, for values that are not saved yet
 *
 * @param mixed $layout The saved layout values
 * @return array The layout values including defaults
 */
function wfe_parse_layout( $layout ) {

    // Block themes, such as Waterfall with its block theme enabled, don't use the customizer. Its saved settings are kept for when it is used again.
    if( wp_is_block_theme() ) {
        $layout = [];
    }

    return ( is_array($layout) ? $layout : [] ) + wfe_get_layout_defaults();
}

/**
 * Returns the layout values, including our defaults
 *
 * @param string $key Optional key to retrieve a single value
 * @return mixed All layout values or the value for the given key (null if it does not exist)
 */
function wfe_get_layout( $key = '' ) {

    // The customizer previews changed values through the theme mod filters, which are only added on wp_loaded
    $layout = wfe_parse_layout( is_customize_preview() ? get_theme_mod('waterfall_layout') : wf_get_data('layout') );

    if( $key ) {
        return array_key_exists($key, $layout) ? $layout[$key] : null;
    }

    return $layout;

}

/**
 * Splits a comma separated value (or array) into a clean list of positive integers, such as post or term ids
 *
 * @param mixed $value The value, either an array or a comma separated string
 * @param int   $limit The maximum number of items, 0 for no limit
 *
 * @return array The list of integers
 */
function wfe_parse_id_list( $value, $limit = 0 ) {

    if( is_string($value) || is_numeric($value) ) {
        $value = explode( ',', (string) $value );
    }

    if( ! is_array($value) ) {
        return [];
    }

    $ids = array_values( array_unique( array_filter( array_map( 'absint', array_filter( $value, 'is_scalar' ) ) ) ) );

    return $limit ? array_slice( $ids, 0, $limit ) : $ids;

}

/**
 * Returns the taxonomies registered for events
 *
 * @return array The taxonomy names
 */
function wfe_get_taxonomies() {
    return ['events_category', 'events_tag', 'events_location', 'events_organizer'];
}

/**
 * Converts a time string as saved by our time fields (HH:MM) into seconds
 *
 * @param mixed $time The time
 * @return int|null The number of seconds since midnight, or null if the time is invalid
 */
function wfe_time_to_seconds( $time ) {

    if( ! is_string($time) || ! preg_match('/^(\d{1,2}):(\d{2})/', $time, $matches) ) {
        return null;
    }

    $hours      = (int) $matches[1];
    $minutes    = (int) $matches[2];

    if( $hours > 23 || $minutes > 59 ) {
        return null;
    }

    return $hours * HOUR_IN_SECONDS + $minutes * MINUTE_IN_SECONDS;

}

/**
 * Formats a time string as saved by our time fields (HH:MM) according to the time format of the site
 *
 * @param mixed $time The time
 * @return string The formatted time, or an empty string for invalid times
 */
function wfe_format_time( $time ) {

    $seconds = wfe_time_to_seconds( $time );

    if( $seconds === null ) {
        return '';
    }

    $format = wf_get_data('options', 'events_time_format');
    $format = $format ? $format : get_option('time_format');

    // The time is formatted without any timezone conversion, as it is a wall clock time
    return wp_date( $format, $seconds, new DateTimeZone('UTC') );

}

/**
 * Returns the date format used for events
 *
 * @return string The date format
 */
function wfe_get_date_format() {

    $format = wf_get_data('options', 'events_date_format');

    return $format ? $format : get_option('date_format');

}

/**
 * Returns the time format for events
 *
 * @return string The format
 */
function wfe_get_time_format() {

    $format = wf_get_data('options', 'events_time_format');

    return $format ? $format : get_option('time_format');

}

/**
 * Returns the start of the first and the end of the last occurrence of an event, as UTC timestamps
 *
 * @param int $id The ID of the event
 * @return array With start and end, 0 if the event has no dates
 */
function wfe_get_event_timestamps( $id ) {
    return Waterfall_Events\Models\Schedule::get( $id )->get_range();
}

/**
 * Adds the query arguments for displaying upcoming or past events.
 *
 * Upcoming events are events that have not ended yet, so ongoing events are included. This uses the wfe_end_date meta,
 * which is saved for each event by Controllers\Events. Events saved before that meta existed fall back to their start date.
 *
 * @param array  $args   The query arguments
 * @param string $period The period, either all, upcoming or past
 *
 * @return array The query arguments
 */
function wfe_add_period_query_args( $args, $period = 'all' ) {

    if( ! in_array($period, ['upcoming', 'past'], true) ) {
        return $args;
    }

    $now        = time();
    $compare    = $period === 'upcoming' ? '>=' : '<';

    $clause     = [
        'relation' => 'OR',
        ['key' => 'wfe_end_date', 'value' => $now, 'compare' => $compare, 'type' => 'NUMERIC'],
        [
            'relation' => 'AND',
            ['key' => 'wfe_end_date', 'compare' => 'NOT EXISTS'],
            ['key' => 'wfe_sort_date', 'value' => $now, 'compare' => $compare, 'type' => 'NUMERIC']
        ]
    ];

    $args['meta_query']     = isset($args['meta_query']) && is_array($args['meta_query']) ? $args['meta_query'] : [];
    $args['meta_query'][]   = $clause;

    return $args;

}

/**
 * Adds the query arguments for sorting events
 *
 * @param array  $args The query arguments
 * @param string $sort The sorting, either event_date, event_date_desc, post_date or title
 *
 * @return array The query arguments
 */
function wfe_add_sort_query_args( $args, $sort = '' ) {

    switch( $sort ) {
        case 'post_date':
            $args['orderby']    = 'date';
            $args['order']      = 'DESC';
            break;
        case 'event_date':
        case 'event_date_desc':
            $order = $sort === 'event_date' ? 'ASC' : 'DESC';
            // Sorted by the next occurrence of each event, see Controllers\Occurrences::order_by_occurrence()
            if( class_exists('Waterfall_Events\\Controllers\\Occurrences') && Waterfall_Events\Controllers\Occurrences::can_sort() ) {
                $args['wfe_event_order']    = $order;
                $args['orderby']            = 'date';
                $args['order']              = $order;
                $args['suppress_filters']   = false;
            } else {
                $args['meta_key']           = 'wfe_sort_date';
                $args['orderby']            = 'meta_value_num';
                $args['order']              = $order;
            }
            break;
        case 'title':
            $args['orderby']    = 'title';
            $args['order']      = 'ASC';
            break;
    }

    return $args;

}

/**
 * Returns the sorting options for events
 *
 * @return array The options as key => label
 */
function wfe_get_sort_options() {
    return [
        'event_date'        => __('By Event Date (first upcoming first)', 'wfe'),
        'event_date_desc'   => __('By Event Date (latest first)', 'wfe'),
        'post_date'         => __('By Publication Date', 'wfe'),
        'title'             => __('By Event Title', 'wfe')
    ];
}

/**
 * Returns the period options for events
 *
 * @return array The options as key => label
 */
function wfe_get_period_options() {
    return [
        'all'       => __('All Events', 'wfe'),
        'upcoming'  => __('Upcoming and Ongoing Events', 'wfe'),
        'past'      => __('Past Events', 'wfe')
    ];
}

/**
 * Whether events from all sites in a network may be loaded in calendars
 *
 * @return bool
 */
function wfe_network_source_enabled() {
    return is_multisite() && (bool) wf_get_data( 'options', 'events_calendar_multisite_source' );
}

/**
 * Encodes data as JSON, so it can be safely printed within a script tag or a HTML attribute
 *
 * @param mixed $data The data
 * @return string The JSON
 */
function wfe_json( $data ) {
    return (string) wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
}

/**
 * Whether the current request edits or saves an event in the admin, such as the edit screen or the meta box save request
 * of the block editor. Used to only load expensive meta box settings when they are needed.
 *
 * @return bool
 */
function wfe_is_event_edit_request() {

    global $pagenow;

    if( ! is_admin() || ! in_array($pagenow, ['post.php', 'post-new.php'], true) ) {
        return false;
    }

    if( $pagenow === 'post-new.php' ) {
        return isset($_GET['post_type']) && sanitize_key( wp_unslash($_GET['post_type']) ) === 'events';
    }

    $post_id = 0;

    if( isset($_GET['post']) ) {
        $post_id = absint( wp_unslash($_GET['post']) );
    } elseif( isset($_POST['post_ID']) ) {
        $post_id = absint( wp_unslash($_POST['post_ID']) );
    }

    return $post_id && get_post_type($post_id) === 'events';

}

/**
 * Returns the statuses of events
 *
 * @return array The statuses as key => label
 */
function wfe_get_status_options() {
    return [
        'scheduled'     => __('Scheduled', 'wfe'),
        'cancelled'     => __('Cancelled', 'wfe'),
        'postponed'     => __('Postponed', 'wfe'),
        'rescheduled'   => __('Rescheduled', 'wfe')
    ];
}

/**
 * Returns the status of an event
 *
 * @param int $id The ID of the event
 * @return string The status, scheduled by default
 */
function wfe_get_event_status( $id ) {

    $status = (string) get_post_meta( $id, 'wfe_status', true );

    return array_key_exists($status, wfe_get_status_options()) ? $status : 'scheduled';

}

/**
 * Returns the ways of attending events
 *
 * @return array The attendance modes as key => label
 */
function wfe_get_attendance_options() {
    return [
        'offline'   => __('On location', 'wfe'),
        'online'    => __('Online', 'wfe'),
        'mixed'     => __('Online and on location', 'wfe')
    ];
}

/**
 * Returns how an event is attended
 *
 * @param int $id The ID of the event
 * @return string The attendance mode, offline by default
 */
function wfe_get_event_attendance( $id ) {

    $attendance = (string) get_post_meta( $id, 'wfe_attendance', true );

    return array_key_exists($attendance, wfe_get_attendance_options()) ? $attendance : 'offline';

}

/**
 * Returns the locations of an event: its custom location, or the locations it is assigned to
 *
 * @param int $id The ID of the event
 * @return array The locations, each with name, street, number, postal_code, city, country, lat and lng
 */
function wfe_get_event_locations( $id ) {

    $defaults   = ['name' => '', 'street' => '', 'number' => '', 'postal_code' => '', 'city' => '', 'country' => '', 'lat' => '', 'lng' => ''];
    $location   = get_post_meta( $id, 'wfe_location', true );
    $locations  = [];

    if( is_array($location) && array_filter( array_intersect_key($location, $defaults) ) ) {
        $locations[] = array_intersect_key( $location, $defaults ) + $defaults;
    }

    if( ! $locations ) {

        $terms = get_the_terms( $id, 'events_location' ); // Uses the term cache, unlike wp_get_post_terms()

        foreach( is_array($terms) ? $terms : [] as $term ) {
            $meta           = get_term_meta( $term->term_id, 'wfe_location_meta', true );
            $address        = is_array($meta) && isset($meta['location']) && is_array($meta['location']) ? $meta['location'] : [];
            $locations[]    = ['name' => html_entity_decode( $term->name, ENT_QUOTES, get_bloginfo('charset') )] + array_intersect_key( $address, $defaults ) + $defaults;
        }

    }

    return array_map( function( $location ) {
        return array_map( 'strval', $location );
    }, $locations );

}

/**
 * Formats a location as a single line, such as "Venue, Street 1, 1234 AB City, Country"
 *
 * @param array $location The location, see wfe_get_event_locations()
 * @return string The location
 */
function wfe_format_location_line( $location ) {

    $parts = [
        $location['name'],
        trim( $location['street'] . ' ' . $location['number'] ),
        trim( $location['postal_code'] . ' ' . $location['city'] ),
        $location['country']
    ];

    return implode( ', ', array_unique( array_filter($parts) ) );

}

/**
 * Returns the url of the iCalendar file of an event, or of the events in an archive
 *
 * @param int $id The ID of the event, or 0 for all upcoming events
 * @param \WP_Term|null $term The term of the archive, for the events of a category, tag, location or organizer
 *
 * @return string The url
 */
function wfe_get_ical_url( $id = 0, $term = null ) {

    if( $id ) {
        return add_query_arg( 'wfe-ical', '1', get_permalink($id) );
    }

    if( $term instanceof WP_Term ) {
        $link = get_term_link( $term );
        return is_wp_error($link) ? '' : add_query_arg( 'wfe-ical', '1', $link );
    }

    $link = get_post_type_archive_link( 'events' );

    return $link ? add_query_arg( 'wfe-ical', '1', $link ) : add_query_arg( 'wfe-ical', 'feed', home_url('/') );

}

/**
 * Returns the short description of an event, used in calendars, the map and schema
 *
 * @param int $id The ID of the event
 * @return string The description, without HTML
 */
function wfe_get_event_description( $id ) {

    $description = (string) get_post_meta( $id, 'wfe_description', true );

    if( ! $description ) {
        $description = get_the_excerpt( $id );
    }

    return trim( html_entity_decode( wp_strip_all_tags($description), ENT_QUOTES, get_bloginfo('charset') ) );

}
