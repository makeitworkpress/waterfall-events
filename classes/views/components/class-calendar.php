<?php
/**
 * Displays all the events in a calendar view (using FullCalendar.io)
 */
namespace Waterfall_Events\Views\Components;
use Waterfall_Events\Models\Schedule as Schedule;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Calendar extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Events Calendar',
        'description'   => 'Displays events in a monthly, weekly, daily or list calendar.',
        'icon'          => 'calendar',
        'keywords'      => ['calendar', 'agenda', 'events', 'month', 'week']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        // The calendar uses the css custom properties of FullCalendar where it has these, such as for the colors of buttons and events
        return [
            'calendar'          => self::part( __('Calendar', 'wfe'), '.fc', ['color', 'background', 'typography', 'border'], ['background' => '--fc-page-bg-color', 'borderColor' => '--fc-border-color'] ),
            'title'             => self::part( __('Title', 'wfe'), '.fc .fc-toolbar-title', self::PART_TEXT ),
            'buttons'           => self::part( __('Buttons', 'wfe'), '.fc .fc-button', self::PART_BUTTON, ['color' => '--fc-button-text-color', 'background' => '--fc-button-bg-color', 'borderColor' => '--fc-button-border-color'] ),
            'buttons-hover'     => self::part( __('Buttons on Hover', 'wfe'), '.fc .fc-button-primary:hover', ['color', 'background', 'border'], ['background' => '--fc-button-hover-bg-color', 'borderColor' => '--fc-button-hover-border-color'] ),
            'buttons-active'    => self::part( __('Active Buttons', 'wfe'), '.fc .fc-button-primary:not(:disabled).fc-button-active, .fc .fc-button-primary:not(:disabled):active', ['color', 'background', 'border'], ['background' => '--fc-button-active-bg-color', 'borderColor' => '--fc-button-active-border-color'] ),
            'weekdays'          => self::part( __('Weekdays', 'wfe'), '.fc .fc-col-header-cell', ['background'] ),
            'weekdays-text'     => self::part( __('Weekday Names', 'wfe'), '.fc .fc-col-header-cell-cushion', self::PART_TEXT ),
            'days'              => self::part( __('Days', 'wfe'), '.fc .fc-daygrid-day', ['background'] ),
            'day-numbers'       => self::part( __('Day Numbers', 'wfe'), '.fc .fc-daygrid-day-number', self::PART_TEXT ),
            'other-days'        => self::part( __('Days of Other Months', 'wfe'), '.fc .fc-day-other', ['background'] ),
            'other-day-numbers' => self::part( __('Day Numbers of Other Months', 'wfe'), '.fc .fc-day-other .fc-daygrid-day-number', self::PART_TEXT ),
            'today'             => self::part( __('Today', 'wfe'), '', ['background'], ['background' => '--fc-today-bg-color'] ),
            'today-number'      => self::part( __('Day Number of Today', 'wfe'), '.fc .fc-day-today .fc-daygrid-day-number', self::PART_TEXT ),
            'events'            => self::part( __('Events', 'wfe'), '.fc .fc-event', self::PART_BUTTON, ['color' => '--fc-event-text-color', 'background' => '--fc-event-bg-color', 'borderColor' => '--fc-event-border-color'] ),
            'event-titles'      => self::part( __('Event Titles', 'wfe'), '.fc .fc-event-title, .fc .fc-list-event-title a', self::PART_TEXT ),
            'event-times'       => self::part( __('Event Times', 'wfe'), '.fc .fc-event-time, .fc .fc-list-event-time', self::PART_TEXT ),
            'more-links'        => self::part( __('More Events Links', 'wfe'), '.fc .fc-daygrid-more-link', self::PART_TEXT ),
            'list-days'         => self::part( __('List Day Headers', 'wfe'), '.fc .fc-list-day-cushion, .fc .fc-list-day-cushion a', ['color', 'background', 'typography'] ),
            'list-hover'        => self::part( __('List Events on Hover', 'wfe'), '', ['background'], ['background' => '--fc-list-event-hover-bg-color'] ),
            'time-labels'       => self::part( __('Times in Week and Day Views', 'wfe'), '.fc .fc-timegrid-slot-label, .fc .fc-timegrid-axis', self::PART_TEXT ),
            'now'               => self::part( __('Current Time Line', 'wfe'), '', ['color'], ['color' => '--fc-now-indicator-color'] )
        ];
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'display'       => ['type' => 'string', 'default' => 'month', 'enum' => ['month', 'week', 'day', 'list']],
            'locale'        => ['type' => 'string', 'default' => '', 'format' => 'locale'],     // Defaults to the language of the site
            'source'        => ['type' => 'string', 'default' => 'local', 'enum' => ['local', 'network']],
            'categories'    => ['type' => 'array', 'items' => 'integer', 'default' => []],      // Only show events in these categories
            'tags'          => ['type' => 'array', 'items' => 'integer', 'default' => []]       // Only show events with these tags
        ];
    }

    /**
     * Initialize the component
     */
    protected function initialize() {

        $this->params = wp_parse_args( $this->params, [
            'categories'    => [],                          // Only show events in these categories (term ids)
            'display'       => 'month',                     // month, week, day or list
            'id'            => 'wfe-calendar-' . wp_unique_id(), // Unique ID for the calendar
            'locale'        => '',                          // Add a custom language to load locales (use locales supported by fullcalendar, e.g. fr, nl)
            'source'        => 'local',                     // Sources events from the local site or all sites in a network ('local' or 'network')
            'tags'          => [],                          // Only show events with these tags (term ids)
            'tax_query'     => []                           // Additional taxonomy queries, such as for the term of an archive
        ] );

    }

    /**
     * Formats the details
     */
    protected function format() {

        $views = [
            'month' => 'dayGridMonth',
            'week'  => 'timeGridWeek',
            'day'   => 'timeGridDay',
            'list'  => 'listWeek'
        ];

        $locale = is_string($this->params['locale']) && preg_match('/^[a-z]{2,3}(-[a-z]{2,4})?$/i', $this->params['locale']) ? $this->params['locale'] : '';
        $locale = $locale ? strtolower($locale) : strtolower( substr(get_locale(), 0, 2) );
        $id     = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $this->params['id'] );

        // Events from all sites in a network can only be loaded if this is enabled in the options
        if( $this->params['source'] === 'network' && ! wfe_network_source_enabled() ) {
            $this->params['source'] = 'local';
        }

        $this->props = [
            'config'    => [
                'events'        => $this->get_events(),
                'firstDay'      => (int) get_option( 'start_of_week', 1 ),
                'initialView'   => isset($views[$this->params['display']]) ? $views[$this->params['display']] : 'dayGridMonth',
                'locale'        => $locale
            ],
            'id'        => $id ? $id : 'wfe-calendar-' . wp_unique_id(),
            'locale'    => $locale
        ];

        // Kept for backwards compatibility with custom templates
        $this->props['view'] = $this->props['config']['initialView'];

        wp_enqueue_style( 'wfe-fullcalendar-css' );
        wp_enqueue_script( 'wfe-fullcalendar' );

        if( $locale !== 'en' ) {
            wp_enqueue_script( 'wfe-fullcalendar-locales' );
        }

        wp_enqueue_script( 'wfe-scripts' );

    }

    /**
     * Retrieves all the formatted events to be displayed in the calendar.
     *
     * All events are loaded at once. This works fine for hundreds of events, and the number can be limited with the
     * wfe_calendar_max_events filter.
     *
     * @return array The formatted events
     */
    private function get_events() {

        $args = self::filter_query_args( [
            'fields'            => 'ids',
            'no_found_rows'     => true,
            'posts_per_page'    => (int) apply_filters( 'wfe_calendar_max_events', 1000 ),
            'post_status'       => 'publish',
            'post_type'         => 'events'
        ], $this->params );

        $args = apply_filters( 'wfe_calendar_query_args', $args, $this->params );

        if( $this->params['source'] !== 'network' ) {
            return $this->format_events( get_posts($args) );
        }

        $events = [];
        $sites  = get_sites( ['public' => 1, 'archived' => 0, 'deleted' => 0, 'spam' => 0, 'fields' => 'ids', 'number' => (int) apply_filters('wfe_calendar_max_sites', 100)] );

        foreach( $sites as $site_id ) {

            switch_to_blog( $site_id );

            /**
             * Filters of plugins and themes are suppressed while we are switched, because the active theme and plugins
             * belong to the current site and may not work properly with the data of another site.
             */
            $site_events = get_posts( ['suppress_filters' => true] + $args );
            $events      = array_merge( $events, $this->format_events($site_events, $site_id) );

            restore_current_blog();

        }

        return $events;

    }

    /**
     * Formats events for FullCalendar. Multiday events get an entry for each day, and recurring events for each occurrence
     * from a year ago (see the wfe_calendar_recurring_lookback filter) until the horizon of recurring events.
     *
     * Times are passed as wall clock times in the timezone of the event, without an offset, so FullCalendar shows them as
     * they are, without converting them to the timezone of the visitor.
     *
     * @param array $ids     The IDs of the events
     * @param int   $site_id The site of the events, for events from the network
     *
     * @return array The events
     */
    private function format_events( $ids, $site_id = 0 ) {

        $events     = [];
        $prefix     = $site_id ? $site_id . '-' : '';
        $statuses   = wfe_get_status_options();
        $lookback   = time() - (int) apply_filters( 'wfe_calendar_recurring_lookback', YEAR_IN_SECONDS );

        // Loads the posts, their meta and terms in a few queries, instead of several queries for each event
        _prime_post_caches( array_map('intval', $ids), true, true );

        foreach( $ids as $id ) {

            $schedule   = Schedule::get( $id );
            $title      = html_entity_decode( get_the_title($id), ENT_QUOTES, get_bloginfo('charset') );
            $link       = esc_url_raw( (string) get_permalink($id) );
            $status     = wfe_get_event_status( $id );

            // Cancelled and postponed events are shown with their status, so visitors do not miss the change
            if( $status !== 'scheduled' ) {
                /* translators: 1: The status of an event, 2: The title of the event */
                $title = sprintf( __('%1$s: %2$s', 'wfe'), $statuses[$status], $title );
            }

            foreach( $schedule->get_days() as $occurrence ) {

                if( $schedule->is_recurring() && $occurrence['end'] < $lookback ) {
                    continue;
                }

                $events[] = $this->format_event( $occurrence, $schedule ) + [
                    'classNames'    => array_values( array_filter( ['wfe-calendar-event', 'wfe-calendar-event-' . $status, $schedule->is_recurring() ? 'wfe-calendar-event-recurring' : ''] ) ),
                    'id'            => $prefix . $id . '-' . $occurrence['index'],
                    'title'         => $occurrence['title'] ? $title . ': ' . $occurrence['title'] : $title,
                    'url'           => $link
                ];

            }

        }

        return $events;

    }

    /**
     * Formats an occurrence for FullCalendar
     *
     * @param array    $occurrence The occurrence, see Schedule::get_occurrences()
     * @param Schedule $schedule   The schedule of the event
     *
     * @return array The start and end, and whether the event lasts all day
     */
    private function format_event( $occurrence, $schedule ) {

        // The end of all day events is exclusive in FullCalendar
        if( $occurrence['all_day'] ) {
            return [
                'allDay'    => true,
                'start'     => $occurrence['date'],
                'end'       => gmdate( 'Y-m-d', strtotime($occurrence['end_date'] . ' +1 day UTC') )
            ];
        }

        return [
            'allDay'    => false,
            'start'     => wp_date( 'Y-m-d\TH:i:s', $occurrence['start'], $schedule->timezone ),
            'end'       => $occurrence['end_time'] || $occurrence['end_date'] !== $occurrence['date'] ? wp_date( 'Y-m-d\TH:i:s', $occurrence['end'], $schedule->timezone ) : ''
        ];

    }

    /**
     * Echoes the configuration as a global variable.
     *
     * The configuration is now added as a data attribute to the calendar itself, so this is no longer needed. It is kept for
     * custom code that relies on the global wfeCalendar{id} variable.
     */
    public function echo_config_JS() {

        if( empty($this->props['config']) ) {
            return;
        }

        echo '<script type="text/javascript">window[' . wfe_json( 'wfeCalendar' . $this->props['id'] ) . '] = ' . wfe_json( $this->props['config'] ) . ';</script>';

    }

}
