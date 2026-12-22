<?php
/**
 * Builds iCalendar (RFC 5545) files for events.
 *
 * Times are exported in the timezone of each event, with a VTIMEZONE component describing that timezone, so recurring
 * events keep their local time across daylight saving time. Recurring events are exported as a series with RRULE and
 * EXDATE, and each day of a multiday event as a separate event, as days can have different times.
 */
namespace Waterfall_Events\Models;
use DateTimeImmutable as DateTimeImmutable;
use DateTimeZone as DateTimeZone;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Ical {

    /**
     * The timezones used by the exported events, with the first and last timestamp in which they are used
     * @var array
     */
    private $timezones = [];

    /**
     * The lines of the exported events
     * @var array
     */
    private $events = [];

    /**
     * Builds a calendar with events
     *
     * @param int[]  $ids  The IDs of the events
     * @param string $name The name of the calendar
     *
     * @return string The calendar
     */
    public static function build( $ids, $name = '' ) {

        $calendar = new self();

        // Loads the posts, their meta and terms in a few queries, instead of several queries for each event
        _prime_post_caches( array_map('intval', $ids), true, true );

        foreach( $ids as $id ) {
            $calendar->add_event( (int) $id );
        }

        return $calendar->render( $name );

    }

    /**
     * Adds an event
     *
     * @param int $id The ID of the event
     */
    public function add_event( $id ) {

        $schedule = Schedule::get( $id );

        if( ! $schedule->has_dates() ) {
            return;
        }

        $post       = get_post( $id );
        $data       = \Waterfall_Events\Views\Components\Add_To_Calendar::get_event_data( $id );
        $host       = wp_parse_url( home_url(), PHP_URL_HOST );
        $uid        = $id . '-' . get_current_blog_id() . '@' . ( $host ? $host : 'localhost' );
        $locations  = wfe_get_event_locations( $id );
        $statuses   = ['cancelled' => 'CANCELLED', 'postponed' => 'TENTATIVE', 'rescheduled' => 'CONFIRMED', 'scheduled' => 'CONFIRMED'];
        $common     = [
            'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
            'LAST-MODIFIED:' . gmdate( 'Ymd\THis\Z', strtotime($post->post_modified_gmt . ' UTC') ),
            'DESCRIPTION:' . self::escape( $data['description'] ),
            'URL:' . self::escape_uri( (string) get_permalink($id) ),
            'STATUS:' . $statuses[wfe_get_event_status($id)]
        ];

        if( $data['location'] ) {
            $common[] = 'LOCATION:' . self::escape( $data['location'] );
        }

        if( $locations && is_numeric($locations[0]['lat']) && is_numeric($locations[0]['lng']) ) {
            $common[] = 'GEO:' . (float) $locations[0]['lat'] . ';' . (float) $locations[0]['lng'];
        }

        if( $schedule->type === 'multiday' ) {

            foreach( $schedule->get_days() as $day ) {
                $title = $day['title'] ? $data['title'] . ': ' . $day['title'] : $data['title'];
                $this->add_vevent( $uid . '-' . $day['index'], $title, $day, $schedule, $common );
            }

            return;

        }

        if( $schedule->is_recurring() ) {

            $series = $schedule->get_series_start();
            $extra  = ['RRULE:' . $schedule->get_rrule()];

            foreach( $schedule->recurrence['exceptions'] as $exception ) {
                $extra[] = $series['all_day']
                    ? 'EXDATE;VALUE=DATE:' . str_replace( '-', '', $exception )
                    : 'EXDATE;TZID=' . $this->timezone_id( $schedule->timezone ) . ':' . $schedule->local( $exception, $series['start_time'] )->format('Ymd\THis');
            }

            // The timezone should describe the whole period of the series
            $range = $schedule->get_range();
            $this->use_timezone( $schedule->timezone, $series['start'], max($range['end'], $series['end']) );

            $this->add_vevent( $uid, $data['title'], $series, $schedule, array_merge($common, $extra) );

            return;

        }

        $this->add_vevent( $uid, $data['title'], $schedule->get_occurrences()[0], $schedule, $common );

    }

    /**
     * Adds a VEVENT component
     *
     * @param string   $uid        The unique ID
     * @param string   $title      The title
     * @param array    $occurrence The occurrence, see Schedule::get_occurrences()
     * @param Schedule $schedule   The schedule of the event
     * @param array    $properties Additional properties
     */
    private function add_vevent( $uid, $title, $occurrence, $schedule, $properties ) {

        $lines = ['BEGIN:VEVENT', 'UID:' . self::escape($uid), 'SUMMARY:' . self::escape($title)];

        if( $occurrence['all_day'] ) {
            // The end of all day events is exclusive
            $lines[] = 'DTSTART;VALUE=DATE:' . str_replace( '-', '', $occurrence['date'] );
            $lines[] = 'DTEND;VALUE=DATE:' . gmdate( 'Ymd', strtotime($occurrence['end_date'] . ' +1 day UTC') );
        } else {
            $tzid       = $this->timezone_id( $schedule->timezone );
            $lines[]    = 'DTSTART;TZID=' . $tzid . ':' . wp_date( 'Ymd\THis', $occurrence['start'], $schedule->timezone );
            $lines[]    = 'DTEND;TZID=' . $tzid . ':' . wp_date( 'Ymd\THis', $occurrence['end'], $schedule->timezone );
            $this->use_timezone( $schedule->timezone, $occurrence['start'], $occurrence['end'] );
        }

        $this->events[] = array_merge( $lines, $properties, ['END:VEVENT'] );

    }

    /**
     * Registers that a timezone is used in a period
     *
     * @param DateTimeZone $timezone The timezone
     * @param int          $start    The start of the period
     * @param int          $end      The end of the period
     */
    private function use_timezone( $timezone, $start, $end ) {

        $id = $this->timezone_id( $timezone );

        if( ! isset($this->timezones[$id]) ) {
            $this->timezones[$id] = ['timezone' => $timezone, 'start' => $start, 'end' => $end];
            return;
        }

        $this->timezones[$id]['start']  = min( $this->timezones[$id]['start'], $start );
        $this->timezones[$id]['end']    = max( $this->timezones[$id]['end'], $end );

    }

    /**
     * Returns the identifier of a timezone, such as Europe/Amsterdam, or UTC+0200 for timezones that are a fixed offset
     *
     * @param DateTimeZone $timezone The timezone
     * @return string The identifier
     */
    private function timezone_id( $timezone ) {

        $name = $timezone->getName();

        if( in_array($name, timezone_identifiers_list(), true) ) {
            return $name;
        }

        return 'UTC' . self::offset( $timezone->getOffset( new DateTimeImmutable('now') ) );

    }

    /**
     * Returns the VTIMEZONE component of a timezone, with all transitions within the period in which it is used
     *
     * @param string $id   The identifier of the timezone
     * @param array  $data The timezone with the start and end of the period
     *
     * @return array The lines
     */
    private function vtimezone( $id, $data ) {

        $timezone       = $data['timezone'];
        $start          = $data['start'] - YEAR_IN_SECONDS;
        $transitions    = $timezone->getTransitions( $start, $data['end'] + YEAR_IN_SECONDS );
        $lines          = ['BEGIN:VTIMEZONE', 'TZID:' . $id];

        // Timezones without transitions, such as fixed offsets, have a single standard time
        if( ! is_array($transitions) || count($transitions) < 2 ) {
            $offset = self::offset( $timezone->getOffset( new DateTimeImmutable('@' . $data['start']) ) );
            return array_merge( $lines, ['BEGIN:STANDARD', 'DTSTART:19700101T000000', 'TZOFFSETFROM:' . $offset, 'TZOFFSETTO:' . $offset, 'END:STANDARD', 'END:VTIMEZONE'] );
        }

        foreach( $transitions as $index => $transition ) {

            $previous   = $index ? $transitions[$index - 1]['offset'] : $transition['offset'];
            $type       = $transition['isdst'] ? 'DAYLIGHT' : 'STANDARD';
            // The start is the local time before the transition
            $local      = gmdate( 'Ymd\THis', ( $index ? $transition['ts'] : $start ) + $previous );

            $lines[] = 'BEGIN:' . $type;
            $lines[] = 'DTSTART:' . $local;
            $lines[] = 'TZOFFSETFROM:' . self::offset( $previous );
            $lines[] = 'TZOFFSETTO:' . self::offset( $transition['offset'] );

            if( ! empty($transition['abbr']) && ! preg_match('/^[+-]/', $transition['abbr']) ) {
                $lines[] = 'TZNAME:' . self::escape( $transition['abbr'] );
            }

            $lines[] = 'END:' . $type;

        }

        $lines[] = 'END:VTIMEZONE';

        return $lines;

    }

    /**
     * Renders the calendar
     *
     * @param string $name The name of the calendar
     * @return string The calendar
     */
    public function render( $name = '' ) {

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Waterfall Events//' . self::escape( (string) WFE_VERSION ) . '//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH'
        ];

        if( $name ) {
            $lines[] = 'X-WR-CALNAME:' . self::escape( $name );
        }

        foreach( $this->timezones as $id => $data ) {
            $lines = array_merge( $lines, $this->vtimezone($id, $data) );
        }

        foreach( $this->events as $event ) {
            $lines = array_merge( $lines, $event );
        }

        $lines[] = 'END:VCALENDAR';

        return implode( "\r\n", array_map( [__CLASS__, 'fold'], $lines ) ) . "\r\n";

    }

    /**
     * Formats an offset in seconds as +HHMM
     *
     * @param int $seconds The offset
     * @return string The offset
     */
    private static function offset( $seconds ) {
        return ( $seconds < 0 ? '-' : '+' ) . gmdate( 'Hi', abs($seconds) );
    }

    /**
     * Escapes a text value
     *
     * @param string $value The value
     * @return string The escaped value
     */
    public static function escape( $value ) {
        $value = str_replace( ['\\', ';', ',', "\r\n", "\r", "\n"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], (string) $value );
        return preg_replace( '/[\x00-\x08\x0B-\x1F\x7F]/', '', $value );
    }

    /**
     * Escapes an uri value, which may not contain line breaks
     *
     * @param string $value The value
     * @return string The escaped value
     */
    private static function escape_uri( $value ) {
        return preg_replace( '/[\x00-\x1F\x7F]/', '', esc_url_raw($value) );
    }

    /**
     * Folds a line into lines of at most 75 octets, without breaking multibyte characters
     *
     * @param string $line The line
     * @return string The folded line
     */
    private static function fold( $line ) {

        $folded = '';
        $limit  = 75;

        while( strlen($line) > $limit ) {
            $chunk   = mb_strcut( $line, 0, $limit, 'UTF-8' );
            $folded .= $chunk . "\r\n ";
            $line    = substr( $line, strlen($chunk) );
            $limit   = 74; // Continuation lines start with a space
        }

        return $folded . $line;

    }

}
