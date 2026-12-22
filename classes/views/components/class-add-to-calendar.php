<?php
/**
 * Displays links to add an event to a calendar: Google Calendar, Outlook.com, Office 365 and an iCalendar file for Apple
 * Calendar and other applications.
 *
 * Recurring events are added as a series to Google Calendar and in the iCalendar file. Outlook links do not support
 * recurrence, so they add the next occurrence. The links are hidden for cancelled events and events that have ended.
 */
namespace Waterfall_Events\Views\Components;
use DateTimeZone as DateTimeZone;
use Waterfall_Events\Models\Schedule as Schedule;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Add_To_Calendar extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Add to Calendar',
        'description'   => 'Displays links to add an event to Google Calendar, Outlook or another calendar application.',
        'icon'          => 'calendar',
        'keywords'      => ['calendar', 'ical', 'google', 'outlook', 'event']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return self::calendar_links_parts() + [
            'icons' => self::part( __('Icons', 'wfe'), '.fa, .fas, .far', self::PART_TEXT )
        ];
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'post_id'   => ['type' => 'integer', 'default' => 0, 'min' => 0],     // The event, defaults to the current post
            'label'     => ['type' => 'string', 'default' => ''],                 // Defaults to the customizer setting
            'google'    => ['type' => 'boolean', 'default' => true],
            'outlook'   => ['type' => 'boolean', 'default' => true],
            'office365' => ['type' => 'boolean', 'default' => false],
            'ical'      => ['type' => 'boolean', 'default' => true]
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        if( $attributes['label'] === '' ) {
            unset($attributes['label']);
        }

        return $attributes;

    }

    protected function initialize() {

        $this->params = wp_parse_args( $this->params, [
            'google'    => true,
            'ical'      => true,
            'label'     => $this->layout['events_calendar_label'],
            'office365' => false,
            'outlook'   => true,
            'post_id'   => 0
        ] );

    }

    /**
     * Formats the links
     */
    protected function format() {

        $id = $this->get_event_id( $this->params['post_id'] );

        if( ! $id || wfe_get_event_status($id) === 'cancelled' ) {
            return;
        }

        $schedule   = Schedule::get( $id );
        $next       = $schedule->get_next_occurrence();

        if( ! $next ) {
            return;
        }

        $links = [];
        $event = self::get_event_data( $id );

        if( $this->params['google'] ) {
            $links['google'] = ['label' => __('Google Calendar', 'wfe'), 'url' => self::get_google_url( $schedule, $event )];
        }

        if( $this->params['outlook'] ) {
            $links['outlook'] = ['label' => __('Outlook.com', 'wfe'), 'url' => self::get_outlook_url( $next, $schedule, $event, 'https://outlook.live.com/calendar/0/action/compose' )];
        }

        if( $this->params['office365'] ) {
            $links['office365'] = ['label' => __('Office 365', 'wfe'), 'url' => self::get_outlook_url( $next, $schedule, $event, 'https://outlook.office.com/calendar/0/action/compose' )];
        }

        if( $this->params['ical'] ) {
            $links['ical'] = ['label' => __('Apple Calendar or other (.ics)', 'wfe'), 'url' => wfe_get_ical_url( $id ), 'download' => true];
        }

        if( ! $links ) {
            return;
        }

        $this->props = [
            'label' => $this->params['label'] ? $this->params['label'] : __('Add to calendar', 'wfe'),
            'links' => $links
        ];

    }

    /**
     * Returns the data of an event that is added to calendars
     *
     * @param int $id The ID of the event
     * @return array With title, description and location
     */
    public static function get_event_data( $id ) {

        $locations  = wfe_get_event_locations( $id );
        $online     = esc_url_raw( (string) get_post_meta($id, 'wfe_online_url', true) );
        $location   = $locations ? wfe_format_location_line( $locations[0] ) : '';

        if( wfe_get_event_attendance($id) === 'online' && $online ) {
            $location = $online;
        }

        $description = wfe_get_event_description( $id );

        return [
            'title'         => html_entity_decode( get_the_title($id), ENT_QUOTES, get_bloginfo('charset') ),
            'description'   => trim( $description . "\n\n" . get_permalink($id) . ( $online && $location !== $online ? "\n" . $online : '' ) ),
            'location'      => $location
        ];

    }

    /**
     * Returns the link to add an event to Google Calendar. Recurring events are added as a series.
     *
     * @param Schedule $schedule The schedule of the event
     * @param array    $event    The event data, see get_event_data()
     *
     * @return string The url
     */
    public static function get_google_url( $schedule, $event ) {

        $occurrence = $schedule->is_recurring() ? $schedule->get_series_start() : $schedule->get_occurrences()[0];
        $named      = in_array( $schedule->timezone->getName(), timezone_identifiers_list(), true );

        if( $occurrence['all_day'] ) {
            $dates = str_replace( '-', '', $occurrence['date'] ) . '/' . gmdate( 'Ymd', strtotime($occurrence['end_date'] . ' +1 day UTC') );
        } elseif( $named ) {
            $dates = wp_date( 'Ymd\THis', $occurrence['start'], $schedule->timezone ) . '/' . wp_date( 'Ymd\THis', $occurrence['end'], $schedule->timezone );
        } else {
            $dates = gmdate( 'Ymd\THis\Z', $occurrence['start'] ) . '/' . gmdate( 'Ymd\THis\Z', $occurrence['end'] );
        }

        $query = [
            'action'    => 'TEMPLATE',
            'text'      => $event['title'],
            'dates'     => $dates,
            'details'   => $event['description'],
            'location'  => $event['location']
        ];

        if( $named ) {
            $query['ctz'] = $schedule->timezone->getName();
        }

        if( $schedule->is_recurring() ) {
            $query['recur'] = 'RRULE:' . $schedule->get_rrule();
        }

        return 'https://calendar.google.com/calendar/render?' . http_build_query( array_filter($query), '', '&', PHP_QUERY_RFC3986 );

    }

    /**
     * Returns the link to add an occurrence to Outlook.com or Office 365
     *
     * @param array    $occurrence The occurrence
     * @param Schedule $schedule   The schedule of the event
     * @param array    $event      The event data, see get_event_data()
     * @param string   $base       The url of the calendar
     *
     * @return string The url
     */
    public static function get_outlook_url( $occurrence, $schedule, $event, $base ) {

        $query = [
            'path'      => '/calendar/action/compose',
            'rru'       => 'addevent',
            'subject'   => $event['title'],
            'body'      => $event['description'],
            'location'  => $event['location']
        ];

        if( $occurrence['all_day'] ) {
            $query['allday']    = 'true';
            $query['startdt']   = $occurrence['date'];
            $query['enddt']     = gmdate( 'Y-m-d', strtotime($occurrence['end_date'] . ' +1 day UTC') );
        } else {
            $query['allday']    = 'false';
            $query['startdt']   = gmdate( 'Y-m-d\TH:i:s\Z', $occurrence['start'] );
            $query['enddt']     = gmdate( 'Y-m-d\TH:i:s\Z', $occurrence['end'] );
        }

        return $base . '?' . http_build_query( array_filter($query), '', '&', PHP_QUERY_RFC3986 );

    }

}
