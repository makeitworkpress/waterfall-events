<?php
/**
 * Our metabox configurations
 */
defined( 'ABSPATH' ) or die('Go eat veggies!');

// The timezones for events, of which the timezone of the site is the default
$wfe_timezones = ['' => sprintf( __('Timezone of the site (%s)', 'wfe'), wp_timezone_string() )];

foreach( timezone_identifiers_list() as $wfe_timezone ) {
    $wfe_timezones[$wfe_timezone] = str_replace( ['/', '_'], [' / ', ' '], $wfe_timezone );
}

// Custom meta for the events post type
$event_meta  = [
    'frame'     => 'meta',
    'fields'    => [
        'context'   => 'normal',
        'id'        => 'wfe_events_meta',
        'priority'  => 'high',
        'screen'    => ['events'],
        'single'    => true,
        'title'     => __('Event Settings', 'wfe'),
        'type'      => 'post',
        'sections'  => [
            'general' => [
                'icon'      => 'settings',
                'id'        => 'general',
                'title'     => __('General Settings', 'wfe'),
                'fields'    => [
                    [
                        'columns'       => 'fourth',
                        'default'       => 'normal',
                        'description'   => __('The type of event.', 'wfe'),                        
                        'id'            => 'wfe_type',
                        'title'         => __('Type', 'wfe'),
                        'options'       => [
                            'normal'    => __('Regular', 'wfe'),
                            'multiday'  => __('Multi-day', 'wfe')
                        ],
                        'placeholder'   => __('Select a type', 'wfe'),
                        'type'          => 'select'
                    ],
                    [
                        'columns'       => 'fourth',
                        'id'            => 'wfe_description',
                        'title'         => __('Description', 'wfe'),
                        'description'   => __('Short description of the event.', 'wfe'),
                        'rows'          => 3,
                        'type'          => 'textarea'
                    ],                      
                    [
                        'columns'       => 'fourth',
                        'id'            => 'wfe_registration',
                        'title'         => __('Registration Link', 'wfe'),
                        'description'   => __('The registration link for the event.', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'url'
                    ],
                    [
                        'columns'       => 'fourth',
                        'id'            => 'wfe_registration_label',
                        'title'         => __('Registration Label', 'wfe'),
                        'description'   => __('The text displayed in the registration button, defaults to "Register".', 'wfe'),
                        'type'          => 'input'
                    ],                                                              
                    [
                        'description'   => __('Set-up multiple days and variable times for each day.', 'wfe'),
                        'dependency'    => ['source' => 'wfe_type', 'equation' => '=', 'value' => 'multiday'],
                        'id'            => 'wfe_multiday_date',
                        'title'         => __('Multiday Event Times', 'wfe'),
                        'type'          => 'repeatable',
                        'fields'        => [
                            [
                                'class'         => 'regular-text',
                                'columns'       => 'fourth',
                                'description'   => __('Add an optional event title for this day here.', 'wfe'),
                                'id'            => 'title',
                                'title'         => __('Day Title', 'wfe'),
                                'type'          => 'input'
                            ],                             
                            [
                                'columns'       => 'fourth',
                                'alt-format'    => 'j F Y',
                                'description'   => __('The date for this day', 'wfe'),
                                'id'            => 'date',
                                'title'         => __('Date', 'wfe'),
                                'type'          => 'datepicker'
                            ],
                            [
                                'class'         => 'medium-text',
                                'columns'       => 'fourth',
                                'description'   => __('The starting time for this day.', 'wfe'),
                                'id'            => 'starttime',
                                'title'         => __('Starting Time', 'wfe'),
                                'type'          => 'input',
                                'subtype'       => 'time'
                            ],  
                            [
                                'class'         => 'medium-text',
                                'columns'       => 'fourth',
                                'description'   => __('The ending time for this day.', 'wfe'),
                                'id'            => 'endtime',
                                'title'         => __('Ending Time', 'wfe'),
                                'type'          => 'input',
                                'subtype'       => 'time'
                            ]  
                        ]
                    ], 
                    [
                        'columns'       => 'fourth',
                        'alt-format'    => 'j F Y',
                        'description'   => __('The regular event starting date.', 'wfe'),
                        'id'            => 'wfe_startdate',
                        'title'         => __('Regular Starting Date', 'wfe'),
                        'type'          => 'datepicker'
                    ],
                    [
                        'class'         => 'medium-text',
                        'columns'       => 'fourth',
                        'description'   => __('The regular event starting time.', 'wfe'),
                        'id'            => 'wfe_starttime',
                        'title'         => __('Regular Starting Time', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'time'
                    ],  
                    [
                        'columns'       => 'fourth',
                        'alt-format'    => 'j F Y',
                        'description'   => __('The regular event ending date.', 'wfe'),
                        'id'            => 'wfe_enddate',
                        'title'         => __('Regular Ending Date', 'wfe'),
                        'type'          => 'datepicker'
                    ],
                    [
                        'class'         => 'medium-text',
                        'columns'       => 'fourth',
                        'description'   => __('The regular event ending time.', 'wfe'),
                        'id'            => 'wfe_endtime',
                        'title'         => __('Regular Ending Time', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'time'
                    ],
                    [
                        'columns'       => 'half',
                        'description'   => __('The timezone of the dates and times of this event. Only change this for events in another timezone than the site.', 'wfe'),
                        'id'            => 'wfe_timezone',
                        'title'         => __('Timezone', 'wfe'),
                        'type'          => 'select',
                        'options'       => $wfe_timezones
                    ],
                    [
                        'columns'       => 'fourth',
                        'default'       => 'scheduled',
                        'description'   => __('Visitors, calendars and search engines see if an event is cancelled or postponed.', 'wfe'),
                        'id'            => 'wfe_status',
                        'title'         => __('Status', 'wfe'),
                        'type'          => 'select',
                        'options'       => wfe_get_status_options()
                    ],
                    [
                        'columns'       => 'fourth',
                        'default'       => 'offline',
                        'description'   => __('Whether the event takes place on location, online or both.', 'wfe'),
                        'id'            => 'wfe_attendance',
                        'title'         => __('Attendance', 'wfe'),
                        'type'          => 'select',
                        'options'       => wfe_get_attendance_options()
                    ],
                    [
                        'columns'       => 'half',
                        'dependency'    => ['source' => 'wfe_attendance', 'equation' => '!=', 'value' => 'offline'],
                        'description'   => __('The link to join the event online, such as a livestream or video call. This link is public.', 'wfe'),
                        'id'            => 'wfe_online_url',
                        'title'         => __('Online Event Link', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'url'
                    ],                    
                    [
                        'id'            => 'heading_other',
                        'title'         => __('Other details', 'wfe'),
                        'type'          => 'heading'
                    ],                        
                    [
                        'class'         => 'small-text',
                        'columns'       => 'fourth',
                        'description'   => __('The currency for the event cost.', 'wfe'),
                        'id'            => 'wfe_currency',
                        'title'         => __('Currency', 'wfe'),
                        'type'          => 'input'
                    ],
                    [
                        'columns'       => 'fourth',
                        'description'   => __('The cost for the event.', 'wfe'),
                        'id'            => 'wfe_cost',
                        'title'         => __('Event Cost', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'number'
                    ],
                    [
                        'columns'       => 'half',
                        'id'            => 'wfe_website',
                        'title'         => __('Event Website', 'wfe'),
                        'description'   => __('The external website for the event.', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'url'
                    ]                    
                ]                 
            ],
            'recurrence' => [
                'icon'      => 'repeat',
                'id'        => 'recurrence',
                'title'     => __('Recurrence', 'wfe'),
                'fields'    => [
                    [
                        'columns'       => 'fourth',
                        'default'       => 'none',
                        'description'   => __('Repeats a regular event, starting at its starting date. Multi-day events can not repeat.', 'wfe'),
                        'id'            => 'wfe_recurrence',
                        'title'         => __('Repeat', 'wfe'),
                        'type'          => 'select',
                        'options'       => [
                            'none'      => __('Does not repeat', 'wfe'),
                            'daily'     => __('Daily', 'wfe'),
                            'weekly'    => __('Weekly', 'wfe'),
                            'monthly'   => __('Monthly', 'wfe'),
                            'yearly'    => __('Yearly', 'wfe')
                        ]
                    ],
                    [
                        'columns'       => 'fourth',
                        'default'       => 1,
                        'dependency'    => ['source' => 'wfe_recurrence', 'equation' => '!=', 'value' => 'none'],
                        'description'   => __('For example, 2 repeats every other week for weekly events.', 'wfe'),
                        'id'            => 'wfe_recurrence_interval',
                        'title'         => __('Repeat Every', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'number',
                        'min'           => 1,
                        'max'           => 99
                    ],
                    [
                        'columns'       => 'half',
                        'dependency'    => ['source' => 'wfe_recurrence', 'equation' => '=', 'value' => 'weekly'],
                        'description'   => __('The days on which the event repeats. Defaults to the weekday of the starting date.', 'wfe'),
                        'id'            => 'wfe_recurrence_weekdays',
                        'title'         => __('Repeat On', 'wfe'),
                        'type'          => 'checkbox',
                        'style'         => 'buttonset',
                        'options'       => [
                            'MO'    => ['label' => __('Mon', 'wfe')],
                            'TU'    => ['label' => __('Tue', 'wfe')],
                            'WE'    => ['label' => __('Wed', 'wfe')],
                            'TH'    => ['label' => __('Thu', 'wfe')],
                            'FR'    => ['label' => __('Fri', 'wfe')],
                            'SA'    => ['label' => __('Sat', 'wfe')],
                            'SU'    => ['label' => __('Sun', 'wfe')]
                        ]
                    ],
                    [
                        'columns'       => 'half',
                        'default'       => 'day',
                        'dependency'    => ['source' => 'wfe_recurrence', 'equation' => '=', 'value' => 'monthly'],
                        'description'   => __('Based on the starting date of the event.', 'wfe'),
                        'id'            => 'wfe_recurrence_monthly',
                        'title'         => __('Repeat Monthly On', 'wfe'),
                        'type'          => 'select',
                        'options'       => [
                            'day'       => __('The same day of the month, such as the 15th', 'wfe'),
                            'weekday'   => __('The same weekday, such as the second Tuesday', 'wfe'),
                            'last'      => __('The last weekday of the month, such as the last Tuesday', 'wfe')
                        ]
                    ],
                    [
                        'columns'       => 'fourth',
                        'default'       => 'never',
                        'dependency'    => ['source' => 'wfe_recurrence', 'equation' => '!=', 'value' => 'none'],
                        'id'            => 'wfe_recurrence_end',
                        'title'         => __('Ends', 'wfe'),
                        'type'          => 'select',
                        'options'       => [
                            'never'     => __('Never', 'wfe'),
                            'until'     => __('On a date', 'wfe'),
                            'count'     => __('After a number of times', 'wfe')
                        ]
                    ],
                    [
                        'columns'       => 'fourth',
                        'alt-format'    => 'j F Y',
                        'dependency'    => ['source' => 'wfe_recurrence_end', 'equation' => '=', 'value' => 'until'],
                        'description'   => __('The last date on which the event can take place.', 'wfe'),
                        'id'            => 'wfe_recurrence_until',
                        'title'         => __('Ends On', 'wfe'),
                        'type'          => 'datepicker'
                    ],
                    [
                        'columns'       => 'fourth',
                        'dependency'    => ['source' => 'wfe_recurrence_end', 'equation' => '=', 'value' => 'count'],
                        'description'   => __('The number of times the event takes place, including skipped dates.', 'wfe'),
                        'id'            => 'wfe_recurrence_count',
                        'title'         => __('Number of Times', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'number',
                        'min'           => 1,
                        'max'           => 999
                    ],
                    [
                        'dependency'    => ['source' => 'wfe_recurrence', 'equation' => '!=', 'value' => 'none'],
                        'description'   => __('Dates on which the event does not take place, such as holidays.', 'wfe'),
                        'id'            => 'wfe_recurrence_exceptions',
                        'title'         => __('Skipped Dates', 'wfe'),
                        'type'          => 'repeatable',
                        'fields'        => [
                            [
                                'columns'       => 'fourth',
                                'alt-format'    => 'j F Y',
                                'id'            => 'date',
                                'title'         => __('Date', 'wfe'),
                                'type'          => 'datepicker'
                            ]
                        ]
                    ]
                ]
            ],
            'location' => [
                'icon'      => 'place',
                'id'        => 'location',
                'title'     => __('Custom Location', 'wfe'),
                'fields'    => [
                    [
                        'columns'       => 'three-fourth',
                        'description'   => __('The custom event location, which can be used instead of assigning an event to a location.', 'wfe'),
                        'id'            => 'wfe_location',
                        'title'         => __('Custom Location', 'wfe'),
                        'type'          => 'location'
                    ], 
                    [
                        'columns'       => 'fourth',
                        'description'   => __('A custom map marker for this event. Replaces the default red marker used by Google Maps.', 'wfe'),
                        'id'            => 'wfe_location_icon',
                        'multiple'      => false,
                        'title'         => __('Custom Map Marker', 'wfe'),
                        'type'          => 'media'
                    ],
                ]
            ],
            'advanced' => [
                'icon'      => 'loop',
                'id'        => 'advanced',
                'title'     => __('Advanced', 'wfe'),
                'fields'    => [
                    [
                        'id'            => 'wfe_disable_components',
                        'description'   => __('This will disable the display of all event details so you can manually determine the look of the event.', 'wfe'),
                        'single'        => true,
                        'style'         => 'switcher switcher-disable',
                        'title'         => __('Disable Event Components', 'wfe'),
                        'type'          => 'checkbox',
                        'options'       => [
                            'disable' => ['label' => __('Disable Event Components', 'wfe')]
                        ]
                    ]                                                                                                 
                ]
            ]
        ]   
    ]
];

/**
 * If syncing is enabled in a multisite, settings to synchronize the event to other sites are added.
 *
 * Loading the events of other sites requires switching sites, so this only happens on the screens that edit or save events.
 */
if( is_multisite() && class_exists('Waterfall_Events\Controllers\Events') && Waterfall_Events\Controllers\Events::syncing_enabled() && wfe_is_event_edit_request() ) {

    $event_meta['fields']['sections']['advanced']['fields'][] = [
        'id'            => 'heading_sync',
        'title'         => __('Synchronize to other sites', 'wfe'),
        'type'          => 'heading'
    ];

    foreach( Waterfall_Events\Controllers\Events::get_other_sites() as $site ) {

        $blogname = $site->blogname ? $site->blogname : $site->domain . $site->path;

        $event_meta['fields']['sections']['advanced']['fields'][] = [
            'columns'       => 'half',
            'id'            => 'wfe_event_sync_' . $site->blog_id,
            'description'   => __('This will synchronize this event to another event at the given site. It will not synchronize taxonomies, such as Event Categories', 'wfe'),
            'single'        => true,
            'style'         => 'switcher switcher-enable',
            'title'         => sprintf( __('Synchronize Event to %s', 'wfe'), $blogname ),
            'type'          => 'checkbox',
            'options'       => [
                'disable' => ['label' => sprintf( __('Synchronize to %s', 'wfe'), $blogname )]
            ]
        ];

        // The options depend on the events that the current user may read, so they are cached per user
        $cache_key  = 'sync_options_' . $site->blog_id . '_' . get_current_user_id();
        $options    = wp_cache_get( $cache_key, 'wfe' );

        if( ! is_array($options) ) {

            $options = [];

            switch_to_blog( $site->blog_id );

            $posts = get_posts( [
                'no_found_rows'             => true,
                'orderby'                   => 'title',
                'order'                     => 'ASC',
                'post_status'               => ['publish', 'future', 'draft', 'pending', 'private'],
                'post_type'                 => 'events',
                'posts_per_page'            => (int) apply_filters( 'wfe_sync_max_events', 500 ),
                'suppress_filters'          => true,
                'update_post_meta_cache'    => false,
                'update_post_term_cache'    => false
            ] );

            // Events that are not published are only listed if the current user can read them on that site
            foreach( $posts as $post ) {
                if( $post->post_status === 'publish' || current_user_can('read_post', $post->ID) ) {
                    $options[$post->ID] = $post->post_title;
                }
            }

            restore_current_blog();

            wp_cache_set( $cache_key, $options, 'wfe', HOUR_IN_SECONDS );

        }

        $event_meta['fields']['sections']['advanced']['fields'][] = [
            'columns'       => 'half',
            'id'            => 'wfe_event_sync_target_' . $site->blog_id,
            'description'   => __('This will sync the event from this site to the target. If you leave this empty, it will automatically setup a new event at the given site', 'wfe'),
            'title'         => sprintf( __('Target Event on %s', 'wfe'), $blogname ),
            'placeholder'   => __('Select event', 'wfe'),
            'type'          => 'select',
            'options'       => $options
        ];

    }

}

/**
 * Custom meta fields for the organizer taxonomy
 */
$organizer_meta  = [
    'frame'     => 'meta',
    'fields'    => [
        'id'        => 'wfe_organizer_meta',
        'taxonomy'  => 'events_organizer',
        'title'     => __('Additional Organizer Settings', 'wfe'),
        'type'      => 'term',
        'sections'  => [
            'general' => [
                'id'        => 'general',
                'tabs'      => false,
                'title'     => __('Details', 'wfe'),
                'fields'    => [                    
                    [
                        'columns'       => 'third',
                        'id'            => 'email',
                        'title'         => __('Organizer Email', 'wfe'),
                        'description'   => __('The organizers email.', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'email'
                    ],                      
                    [
                        'columns'       => 'third',
                        'id'            => 'phone',
                        'title'         => __('Organizer Phone', 'wfe'),
                        'description'   => __('The organizers phone.', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'tel'
                    ],                      
                    [
                        'columns'       => 'third',
                        'id'            => 'website',
                        'title'         => __('Organizer Website', 'wfe'),
                        'description'   => __('The organizer website.', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'url'
                    ]
                ]
            ]
        ]
    ]
];

/**
 * Custom meta fields for the location taxonomy
 */
$location_meta  = [
    'frame'     => 'meta',
    'fields'    => [
        'id'        => 'wfe_location_meta',
        'taxonomy'  => 'events_location',
        'title'     => __('Additional Location Settings', 'wfe'),
        'type'      => 'term',
        'sections'  => [
            'general' => [
                'id'        => 'general',
                'tabs'      => false,
                'title'     => __('Details', 'wfe'),
                'fields'    => [ 
                    [
                        'id'            => 'location',
                        'title'         => __('Location', 'wfe'),
                        'description'   => __('The address for this location. Search for a location to automatically get the right details.', 'wfe'),
                        'type'          => 'location'
                    ],                                                          
                    [
                        'columns'       => 'third',
                        'id'            => 'email',
                        'title'         => __('Location Email', 'wfe'),
                        'description'   => __('The locations email.', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'email'
                    ],                      
                    [
                        'columns'       => 'third',
                        'id'            => 'phone',
                        'title'         => __('Location Phone', 'wfe'),
                        'description'   => __('The locations phone.', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'tel'
                    ],                      
                    [
                        'columns'       => 'third',
                        'id'            => 'website',
                        'title'         => __('Location Website', 'wfe'),
                        'description'   => __('The locations website.', 'wfe'),
                        'type'          => 'input',
                        'subtype'       => 'url'
                    ],
                    [
                        'description'   => __('A custom map marker for this location. Replaces the default red marker used by Google Maps.', 'wfe'),
                        'id'            => 'location_icon',
                        'multiple'      => false,
                        'title'         => __('Custom Map Marker', 'wfe'),
                        'type'          => 'media'
                    ],                      
                ]
            ]
        ]
    ]
];