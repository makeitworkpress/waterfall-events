<?php
/**
 * Our customizer configurations, which add settings for single events and event archives to the sections that the parent
 * theme adds for each post type (events_content and events_archives), as well as event colors and typography.
 *
 * The defaults of the layout fields are defined in wfe_get_layout_defaults(), so the customizer and the front-end fallbacks
 * are always the same. They are applied to the fields at the end of this file.
 *
 * Populates $colors_panel, $layout_panel and $typography_panel, which are added by Plugin::setup().
 */
defined( 'ABSPATH' ) or die('Go eat veggies!');

$colors_panel       = [];
$layout_panel       = [];
$typography_panel   = [];

$layout_defaults    = wfe_get_layout_defaults();

$positions = [
    ''          => __('Hidden', 'wfe'),
    'before'    => __('Before the content', 'wfe'),
    'after'     => __('After the content', 'wfe')
];

$single_fields  = [];
$archive_fields = [];

/**
 * Single events: the position of the components
 */
$single_fields[] = [
    'id'            => 'events_components_heading',
    'title'         => __('Event Components', 'wfe'),
    'description'   => __('Choose where the event components are displayed in single events, or hide them.', 'wfe'),
    'type'          => 'heading'
];

foreach( [
    'summary'       => __('Summary (short description, registration button and dates)', 'wfe'),
    'dates'         => __('Dates', 'wfe'),
    'price'         => __('Price', 'wfe'),
    'details'       => __('Details', 'wfe'),
    'organizers'    => __('Organizers', 'wfe'),
    'locations'     => __('Locations', 'wfe'),
    'addtocalendar' => __('Add to Calendar', 'wfe')
] as $component => $label ) {
    $single_fields[] = [
        'id'        => 'events_' . $component . '_position',
        'title'     => $label,
        'choices'   => $positions,
        'type'      => 'select'
    ];
}

$single_fields[] = [
    'id'            => 'events_components_style',
    'title'         => __('Style of Details, Organizers and Locations', 'wfe'),
    'choices'       => [
        'card'      => __('Card, with a background', 'wfe'),
        'plain'     => __('Plain, without a background', 'wfe')
    ],
    'type'          => 'select'
];

$single_fields[] = [
    'id'            => 'events_register_label',
    'title'         => __('Registration Button Label', 'wfe'),
    'description'   => __('The default label of registration buttons. Can be changed for each event.', 'wfe'),
    'type'          => 'input'
];

/**
 * Single events: the properties of each component
 */
$single_fields[] = [
    'id'            => 'events_summary_heading',
    'title'         => __('Event Summary', 'wfe'),
    'type'          => 'heading'
];

$single_fields[] = ['id' => 'events_summary_description', 'title' => __('Show the short description.', 'wfe'), 'type' => 'checkbox'];
$single_fields[] = ['id' => 'events_summary_register', 'title' => __('Show the registration button.', 'wfe'), 'type' => 'checkbox'];
$single_fields[] = ['id' => 'events_summary_dates', 'title' => __('Show the dates.', 'wfe'), 'type' => 'checkbox'];

$single_fields[] = [
    'id'            => 'events_dates_heading',
    'title'         => __('Event Dates', 'wfe'),
    'description'   => __('Applies to all dates within single events.', 'wfe'),
    'type'          => 'heading'
];

$single_fields[] = ['id' => 'events_dates_separator', 'title' => __('Separator between start and end', 'wfe'), 'type' => 'input'];
$single_fields[] = ['id' => 'events_dates_summarize', 'title' => __('Only show the first and last day of multi-day events.', 'wfe'), 'type' => 'checkbox'];
$single_fields[] = [
    'id'            => 'events_dates_upcoming',
    'title'         => __('Upcoming Dates of Recurring Events', 'wfe'),
    'description'   => __('The number of upcoming dates that are shown for recurring events. Lists of events show the next date.', 'wfe'),
    'input_attrs'   => ['min' => 1, 'max' => 50, 'step' => 1],
    'type'          => 'number'
];
$single_fields[] = ['id' => 'events_dates_recurrence', 'title' => __('Describe how recurring events repeat.', 'wfe'), 'type' => 'checkbox'];
$single_fields[] = [
    'id'            => 'events_calendar_label',
    'title'         => __('Add to Calendar Label', 'wfe'),
    'type'          => 'input'
];

$single_fields[] = [
    'id'            => 'events_details_heading',
    'title'         => __('Event Details', 'wfe'),
    'type'          => 'heading'
];

$single_fields[] = ['id' => 'events_details_title', 'title' => __('Title', 'wfe'), 'type' => 'input'];
$single_fields[] = ['id' => 'events_details_titles', 'title' => __('Show titles above each detail.', 'wfe'), 'type' => 'checkbox'];

foreach( [
    'dates'         => __('Show the dates.', 'wfe'),
    'price'         => __('Show the price.', 'wfe'),
    'categories'    => __('Show the categories.', 'wfe'),
    'tags'          => __('Show the tags.', 'wfe'),
    'website'       => __('Show the website.', 'wfe'),
    'register'      => __('Show the registration button.', 'wfe'),
    'attendance'    => __('Show if the event is online, with the link to join.', 'wfe'),
    'calendar'      => __('Show links to add the event to a calendar.', 'wfe')
] as $detail => $label ) {
    $single_fields[] = ['id' => 'events_details_' . $detail, 'title' => $label, 'type' => 'checkbox'];
}

$single_fields[] = [
    'id'            => 'events_organizers_heading',
    'title'         => __('Event Organizers and Locations', 'wfe'),
    'type'          => 'heading'
];

$single_fields[] = ['id' => 'events_organizers_title', 'title' => __('Organizers Title', 'wfe'), 'type' => 'input'];
$single_fields[] = ['id' => 'events_locations_title', 'title' => __('Locations Title', 'wfe'), 'type' => 'input'];
$single_fields[] = ['id' => 'events_locations_map', 'title' => __('Show a map with the locations.', 'wfe'), 'type' => 'checkbox'];
$single_fields[] = [
    'id'            => 'events_locations_zoom',
    'title'         => __('Zoom Level of the Locations Map', 'wfe'),
    'input_attrs'   => ['min' => 1, 'max' => 20, 'step' => 1],
    'type'          => 'number'
];

/**
 * Archives: the display
 */
$archive_fields[] = [
    'id'            => 'events_archive_display_heading',
    'title'         => __('Event Archives', 'wfe'),
    'description'   => __('Applies to the events archive and the archives of event categories, tags, locations and organizers.', 'wfe'),
    'type'          => 'heading'
];

$archive_fields[] = [
    'id'            => 'events_archive_display',
    'title'         => __('Display', 'wfe'),
    'choices'       => [
        'default'   => __('Default archive of the theme', 'wfe'),
        'events'    => __('Events list, with event details', 'wfe'),
        'map'       => __('Map with events', 'wfe'),
        'calendar'  => __('Calendar with events', 'wfe')
    ],
    'type'          => 'select'
];

$archive_fields[] = [
    'id'            => 'events_archive_list',
    'title'         => __('Show the list of events below the map or calendar.', 'wfe'),
    'type'          => 'checkbox'
];

$archive_fields[] = [
    'id'            => 'events_archive_subscribe',
    'title'         => __('Show a link to subscribe to the events in a calendar application.', 'wfe'),
    'type'          => 'checkbox'
];

$archive_fields[] = [
    'id'            => 'events_archive_sort',
    'title'         => __('Sorting of Events', 'wfe'),
    'choices'       => ['' => __('Default sorting of the theme', 'wfe')] + wfe_get_sort_options(),
    'type'          => 'select'
];

$archive_fields[] = [
    'id'            => 'events_archive_period',
    'title'         => __('Period', 'wfe'),
    'choices'       => wfe_get_period_options(),
    'type'          => 'select'
];

/**
 * Archives: the events list
 */
$archive_fields[] = [
    'id'            => 'events_archive_events_heading',
    'title'         => __('Events List', 'wfe'),
    'description'   => __('The details shown for each event in the list. Applies to the events list display, and to the list below a map or calendar.', 'wfe'),
    'type'          => 'heading'
];

foreach( [
    'date'          => __('Show the dates.', 'wfe'),
    'location'      => __('Show the location.', 'wfe'),
    'price'         => __('Show the price.', 'wfe'),
    'categories'    => __('Show the categories.', 'wfe'),
    'tags'          => __('Show the tags.', 'wfe'),
    'register'      => __('Show the registration button.', 'wfe')
] as $element => $label ) {
    $archive_fields[] = ['id' => 'events_archive_events_' . $element, 'title' => $label, 'type' => 'checkbox'];
}

/**
 * Archives: the map
 */
$archive_fields[] = [
    'id'            => 'events_archive_map_heading',
    'title'         => __('Events Map', 'wfe'),
    'type'          => 'heading'
];

$archive_fields[] = ['id' => 'events_archive_map_lat', 'title' => __('Latitude of the Map Center', 'wfe'), 'type' => 'input'];
$archive_fields[] = ['id' => 'events_archive_map_lng', 'title' => __('Longitude of the Map Center', 'wfe'), 'type' => 'input'];
$archive_fields[] = [
    'id'            => 'events_archive_map_zoom',
    'title'         => __('Zoom Level', 'wfe'),
    'input_attrs'   => ['min' => 0, 'max' => 20, 'step' => 1],
    'type'          => 'number'
];
$archive_fields[] = ['id' => 'events_archive_map_fit', 'title' => __('Fit the map to the markers.', 'wfe'), 'type' => 'checkbox'];
$archive_fields[] = ['id' => 'events_archive_map_cluster', 'title' => __('Cluster markers that are close to each other.', 'wfe'), 'type' => 'checkbox'];
$archive_fields[] = [
    'id'            => 'events_archive_map_clustersize',
    'title'         => __('Cluster Grid Size', 'wfe'),
    'description'   => __('The larger the size, the sooner markers cluster.', 'wfe'),
    'input_attrs'   => ['min' => 1, 'max' => 200, 'step' => 1],
    'type'          => 'number'
];
$archive_fields[] = ['id' => 'events_archive_map_filter_country', 'title' => __('Show a filter for countries.', 'wfe'), 'type' => 'checkbox'];
$archive_fields[] = ['id' => 'events_archive_map_filter_categories', 'title' => __('Show a filter for categories.', 'wfe'), 'type' => 'checkbox'];
$archive_fields[] = ['id' => 'events_archive_map_filter_tags', 'title' => __('Show a filter for tags.', 'wfe'), 'type' => 'checkbox'];
$archive_fields[] = [
    'selector'      => ['selector' => '.wfe-archive-display .wfe-map-canvas', 'property' => 'height'],
    'id'            => 'events_archive_map_height',
    'title'         => __('Map Height', 'wfe'),
    'type'          => 'dimension'
];
$archive_fields[] = [
    'id'            => 'events_archive_map_styles',
    'title'         => __('Custom Map Styling', 'wfe'),
    'description'   => __('Optional map styling in JSON, for example generated by Snazzy Maps.', 'wfe'),
    'type'          => 'textarea',
    'sanitize'      => function( $value ) {
        $decoded = json_decode( (string) $value, true );
        return is_array($decoded) ? wp_json_encode($decoded) : '';
    }
];

/**
 * Archives: the calendar
 */
$archive_fields[] = [
    'id'            => 'events_archive_calendar_heading',
    'title'         => __('Events Calendar', 'wfe'),
    'type'          => 'heading'
];

$archive_fields[] = [
    'id'            => 'events_archive_calendar_display',
    'title'         => __('Initial Display Style', 'wfe'),
    'choices'       => [
        'month'     => __('Month', 'wfe'),
        'week'      => __('Week', 'wfe'),
        'day'       => __('Day', 'wfe'),
        'list'      => __('List', 'wfe')
    ],
    'type'          => 'select'
];

$archive_fields[] = [
    'id'            => 'events_archive_calendar_locale',
    'title'         => __('Language', 'wfe'),
    'description'   => __('The language code of the calendar, such as nl or en-gb. Defaults to the language of the site.', 'wfe'),
    'type'          => 'input'
];

if( wfe_network_source_enabled() ) {
    $archive_fields[] = [
        'id'        => 'events_archive_calendar_source',
        'title'     => __('Source of Events', 'wfe'),
        'choices'   => [
            'local'     => __('Events from this Site', 'wfe'),
            'network'   => __('Events from all Sites', 'wfe')
        ],
        'type'      => 'select'
    ];
}

/**
 * Apply the shared defaults. Headings do not have a value.
 */
foreach( ['single_fields', 'archive_fields'] as $fields ) {
    foreach( $$fields as $key => $field ) {
        if( $field['type'] === 'heading' ) {
            ${$fields}[$key]['default'] = '';
            continue;
        }
        ${$fields}[$key]['default'] = array_key_exists($field['id'], $layout_defaults) ? $layout_defaults[$field['id']] : '';
    }
}

/**
 * Templates built with Elementor Pro replace our single and archive templates, so these settings do not apply there
 */
if( ! function_exists('wf_elementor_theme_has_location') || ! wf_elementor_theme_has_location('single', 'events') ) {
    $layout_panel['fields']['sections']['events_content']['fields'] = $single_fields;
}

if( ! function_exists('wf_elementor_theme_has_location') || ! wf_elementor_theme_has_location('archive', 'events') ) {
    $layout_panel['fields']['sections']['events_archives']['fields'] = $archive_fields;
}

/**
 * Colors
 */
$colors_panel['fields']['sections'][] = [
    'id'        => 'waterfall_events_colors',
    'title'     => __('Events Colors', 'wfe'),
    'fields'    => [
        [
            'selector'      => ['selector' => '.wfe-card', 'property' => 'background-color'],
            'id'            => 'events_card_background',
            'title'         => __('Card Background', 'wfe'),
            'description'   => __('The background of event details, organizers and locations in the card style.', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => ['selector' => '.wfe-card', 'property' => 'border-color'],
            'id'            => 'events_card_border',
            'title'         => __('Card Border', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => ['selector' => '.wfe-locations-list li, .wfe-organizers-list li', 'property' => 'background-color'],
            'id'            => 'events_item_background',
            'title'         => __('Organizer and Location Background', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => '.wfe-single-info > h2',
            'id'            => 'events_component_titles',
            'title'         => __('Component Titles', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => '.wfe-single-info h3',
            'id'            => 'events_detail_titles',
            'title'         => __('Detail Titles', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => '.wfe-dates i, .wfe-details i, .wfe-locations i, .wfe-organizers i, .wfe-map-info-window i',
            'id'            => 'events_icons',
            'title'         => __('Icons', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => ['selector' => '.wfe-registration-btn', 'property' => 'background-color'],
            'id'            => 'events_register_background',
            'title'         => __('Registration Button Background', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => '.wfe-registration-btn',
            'id'            => 'events_register_color',
            'title'         => __('Registration Button Text', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => ['selector' => '.wfe-status', 'property' => 'background-color'],
            'id'            => 'events_status_background',
            'title'         => __('Status Label Background', 'wfe'),
            'description'   => __('The label of cancelled, postponed and rescheduled events.', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => '.wfe-price',
            'id'            => 'events_price_color',
            'title'         => __('Price', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => ['selector' => '.wfe-calendar .fc-event, .wfe-calendar .fc-daygrid-event-dot', 'property' => 'background-color'],
            'id'            => 'events_calendar_event_background',
            'title'         => __('Calendar Events Background', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => ['selector' => '.wfe-calendar .fc-event, .wfe-calendar .fc-daygrid-event-dot', 'property' => 'border-color'],
            'id'            => 'events_calendar_event_border',
            'title'         => __('Calendar Events Border', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => ['selector' => '.wfe-calendar .fc-button-primary', 'property' => 'background-color'],
            'id'            => 'events_calendar_buttons',
            'title'         => __('Calendar Buttons', 'wfe'),
            'type'          => 'colorpicker'
        ],
        [
            'selector'      => ['selector' => '.wfe-calendar .fc-day-today', 'property' => 'background-color'],
            'id'            => 'events_calendar_today',
            'title'         => __('Calendar Current Day', 'wfe'),
            'type'          => 'colorpicker'
        ]
    ]
];

/**
 * Typography
 */
$typography_panel['fields']['sections'][] = [
    'id'        => 'waterfall_events_typography',
    'title'     => __('Events', 'wfe'),
    'fields'    => [
        [
            'selector'      => '.wfe-summary-description',
            'id'            => 'events_summary_typography',
            'title'         => __('Summary Description', 'wfe'),
            'type'          => 'typography'
        ],
        [
            'selector'      => '.wfe-single-info > h2',
            'id'            => 'events_component_titles_typography',
            'title'         => __('Component Titles', 'wfe'),
            'type'          => 'typography'
        ],
        [
            'selector'      => '.wfe-single-info h3',
            'id'            => 'events_detail_titles_typography',
            'title'         => __('Detail, Organizer and Location Titles', 'wfe'),
            'type'          => 'typography'
        ],
        [
            'selector'      => '.wfe-dates',
            'id'            => 'events_dates_typography',
            'title'         => __('Dates', 'wfe'),
            'type'          => 'typography'
        ],
        [
            'selector'      => '.wfe-price',
            'id'            => 'events_price_typography',
            'title'         => __('Price', 'wfe'),
            'type'          => 'typography'
        ]
    ]
];
