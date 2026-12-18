<?php
/**
 * The schedule of an event: its dates, times, timezone and recurrence, and the occurrences that follow from those.
 *
 * Dates and times are wall clock values in the timezone of the event (the timezone of the site, unless the event has its
 * own timezone). All timestamps that this class returns are real UTC timestamps, so they can be compared to time() and
 * formatted with wp_date() in the timezone of the event.
 *
 * Dates are saved by the datepicker of the theme as the timestamp of midnight in the timezone of the browser of the editor.
 * normalize_date() converts those back to calendar dates, see there.
 *
 * Recurring events follow the rules of RFC 5545 (iCalendar), so they can be exported as RRULE without differences:
 * months without the day of a monthly event and 29 February in other years are skipped, and the number of occurrences
 * includes the exceptions.
 */
namespace Waterfall_Events\Models;
use DateTimeImmutable as DateTimeImmutable;
use DateTimeZone as DateTimeZone;
use Exception as Exception;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Schedule {

    /**
     * The supported frequencies of recurring events
     */
    const FREQUENCIES = ['daily', 'weekly', 'monthly', 'yearly'];

    /**
     * The weekdays, as iCalendar codes and their ISO-8601 number
     */
    const WEEKDAYS = ['MO' => 1, 'TU' => 2, 'WE' => 3, 'TH' => 4, 'FR' => 5, 'SA' => 6, 'SU' => 7];

    /**
     * The ID of the event
     * @var int
     */
    public $id = 0;

    /**
     * The timezone of the event
     * @var DateTimeZone
     */
    public $timezone;

    /**
     * The type of event, normal or multiday
     * @var string
     */
    public $type = 'normal';

    /**
     * The days of the event, each with a date, end_date (Y-m-d), start and end time (H:i or empty) and title.
     * Normal events have a single day, which may end on a later date.
     * @var array
     */
    public $days = [];

    /**
     * The recurrence rule, or null if the event does not recur
     * @var array|null
     */
    public $recurrence = null;

    /**
     * Whether the occurrences of a recurring event continue after the horizon, so they should be extended over time
     * @var bool
     */
    public $open = false;

    /**
     * The first date that follows from the recurrence rule, including exceptions. Used as the start of the series.
     * @var string
     */
    public $series_start = '';

    /**
     * The occurrences, generated on demand
     * @var array|null
     */
    private $occurrences = null;

    /**
     * Cached schedules, per site and event
     * @var Schedule[]
     */
    private static $cache = [];

    /**
     * Returns the schedule of an event
     *
     * @param int $id The ID of the event
     * @return Schedule
     */
    public static function get( $id ) {

        $key = get_current_blog_id() . '-' . (int) $id;

        if( ! isset(self::$cache[$key]) ) {
            self::$cache[$key] = new self( (int) $id );
        }

        return self::$cache[$key];

    }

    /**
     * Removes cached schedules, for example after an event is saved
     *
     * @param int $id The ID of the event, or 0 for all events
     */
    public static function flush( $id = 0 ) {

        if( ! $id ) {
            self::$cache = [];
            return;
        }

        unset( self::$cache[get_current_blog_id() . '-' . (int) $id] );

    }

    /**
     * Reads the schedule from the event meta
     *
     * @param int $id The ID of the event
     */
    public function __construct( $id ) {

        $this->id       = $id;
        $this->timezone = self::get_event_timezone( $id );
        $this->type     = get_post_meta( $id, 'wfe_type', true ) === 'multiday' ? 'multiday' : 'normal';

        if( $this->type === 'multiday' ) {

            $days = get_post_meta( $id, 'wfe_multiday_date', true );

            foreach( is_array($days) ? $days : [] as $day ) {

                if( ! is_array($day) ) {
                    continue;
                }

                $date = self::normalize_date( isset($day['date']) ? $day['date'] : '', $this->timezone );

                if( ! $date ) {
                    continue;
                }

                $this->days[] = [
                    'date'      => $date,
                    'end_date'  => $date,
                    'start'     => self::normalize_time( isset($day['starttime']) ? $day['starttime'] : '' ),
                    'end'       => self::normalize_time( isset($day['endtime']) ? $day['endtime'] : '' ),
                    'title'     => isset($day['title']) ? (string) $day['title'] : ''
                ];

            }

            // Days are shown and exported in chronological order, keeping the order of days on the same date
            $order = array_flip( array_keys($this->days) );
            uksort( $this->days, function( $a, $b ) use ( $order ) {
                return [$this->days[$a]['date'], $order[$a]] <=> [$this->days[$b]['date'], $order[$b]];
            } );
            $this->days = array_values( $this->days );

            return;

        }

        $start = self::normalize_date( get_post_meta($id, 'wfe_startdate', true), $this->timezone );

        if( ! $start ) {
            return;
        }

        $end = self::normalize_date( get_post_meta($id, 'wfe_enddate', true), $this->timezone );

        $this->days[] = [
            'date'      => $start,
            'end_date'  => $end && $end > $start ? $end : $start,
            'start'     => self::normalize_time( get_post_meta($id, 'wfe_starttime', true) ),
            'end'       => self::normalize_time( get_post_meta($id, 'wfe_endtime', true) ),
            'title'     => ''
        ];

        $this->recurrence = $this->read_recurrence();

    }

    /**
     * Returns the timezone of an event: its own timezone if set, and the timezone of the site otherwise
     *
     * @param int $id The ID of the event
     * @return DateTimeZone
     */
    public static function get_event_timezone( $id ) {

        $timezone = (string) get_post_meta( $id, 'wfe_timezone', true );

        if( $timezone && in_array($timezone, timezone_identifiers_list(), true) ) {
            return new DateTimeZone( $timezone );
        }

        return wp_timezone();

    }

    /**
     * Converts a saved date into a calendar date (Y-m-d).
     *
     * The datepicker saves the timestamp of midnight in the timezone of the browser of the editor, which is usually the
     * timezone of the site (or of the event). If the timestamp is midnight in one of those timezones, that date is used.
     * Otherwise, the editor was in another timezone; the timestamp then lies within 12 hours of midnight UTC of the
     * picked date for all timezones between UTC-12 and UTC+12, so it is rounded to the nearest midnight UTC.
     * Dates that are already saved as Y-m-d are used as they are.
     *
     * @param mixed        $value    The saved date
     * @param DateTimeZone $timezone The timezone of the event
     * @return string The date as Y-m-d, or an empty string if there is no valid date
     */
    public static function normalize_date( $value, $timezone = null ) {

        if( is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches) ) {
            return checkdate( (int) $matches[2], (int) $matches[3], (int) $matches[1] ) ? $value : '';
        }

        if( ! is_numeric($value) || (int) $value === 0 ) {
            return '';
        }

        $timestamp = (int) $value;

        foreach( array_filter([wp_timezone(), $timezone]) as $zone ) {
            $local = ( new DateTimeImmutable('@' . $timestamp) )->setTimezone( $zone );
            if( $local->format('H:i:s') === '00:00:00' ) {
                return $local->format('Y-m-d');
            }
        }

        return gmdate( 'Y-m-d', (int) round($timestamp / DAY_IN_SECONDS) * DAY_IN_SECONDS );

    }

    /**
     * Converts a saved time into H:i
     *
     * @param mixed $value The saved time
     * @return string The time, or an empty string if there is no valid time
     */
    public static function normalize_time( $value ) {

        $seconds = wfe_time_to_seconds( $value );

        return $seconds === null ? '' : gmdate( 'H:i', $seconds );

    }

    /**
     * Reads the recurrence rule of a normal event
     *
     * @return array|null The rule, or null if the event does not recur
     */
    private function read_recurrence() {

        $frequency = (string) get_post_meta( $this->id, 'wfe_recurrence', true );

        if( ! in_array($frequency, self::FREQUENCIES, true) ) {
            return null;
        }

        $start      = $this->days[0]['date'];
        $interval   = (int) get_post_meta( $this->id, 'wfe_recurrence_interval', true );
        $end        = (string) get_post_meta( $this->id, 'wfe_recurrence_end', true );
        $weekdays   = [];

        if( $frequency === 'weekly' ) {

            $saved = get_post_meta( $this->id, 'wfe_recurrence_weekdays', true );

            foreach( self::WEEKDAYS as $code => $number ) {
                if( is_array($saved) && ! empty($saved[$code]) ) {
                    $weekdays[] = $number;
                }
            }

            // Defaults to the weekday of the first date
            if( ! $weekdays ) {
                $weekdays = [(int) self::date($start)->format('N')];
            }

        }

        $until      = $end === 'until' ? self::normalize_date( get_post_meta($this->id, 'wfe_recurrence_until', true), $this->timezone ) : '';
        $count      = $end === 'count' ? (int) get_post_meta( $this->id, 'wfe_recurrence_count', true ) : 0;
        $monthly    = (string) get_post_meta( $this->id, 'wfe_recurrence_monthly', true );
        $exceptions = [];

        foreach( (array) get_post_meta( $this->id, 'wfe_recurrence_exceptions', true ) as $exception ) {
            $date = self::normalize_date( is_array($exception) && isset($exception['date']) ? $exception['date'] : $exception, $this->timezone );
            if( $date ) {
                $exceptions[$date] = $date;
            }
        }

        ksort( $exceptions );

        return [
            'frequency'     => $frequency,
            'interval'      => max( 1, min(99, $interval ? $interval : 1) ),
            'weekdays'      => $weekdays,
            'monthly'       => in_array($monthly, ['day', 'weekday', 'last'], true) ? $monthly : 'day',
            'until'         => $until && $until < $start ? $start : $until,
            'count'         => $count > 0 ? min( 999, $count ) : 0,
            'exceptions'    => array_values( $exceptions )
        ];

    }

    /**
     * Whether the event has any date
     *
     * @return bool
     */
    public function has_dates() {
        return ! empty( $this->days );
    }

    /**
     * Whether the event recurs
     *
     * @return bool
     */
    public function is_recurring() {
        return $this->recurrence !== null && $this->has_dates();
    }

    /**
     * Whether the timezone of the event differs from the timezone of the site
     *
     * @return bool
     */
    public function has_own_timezone() {
        return $this->timezone->getName() !== wp_timezone()->getName();
    }

    /**
     * Returns the occurrences of the event.
     *
     * Normal events have one occurrence, which may span several dates. Multiday events also have one occurrence, from the
     * start of the first day until the end of the last day; see get_days() for the separate days. Recurring events have an
     * occurrence for each date of the series, up to the horizon (two years from now by default, see the wfe_recurrence_horizon
     * filter) and to a maximum number (see the wfe_max_occurrences filter), keeping the latest.
     *
     * @return array The occurrences, each with start and end (UTC timestamps), date and end_date (Y-m-d), start_time and
     *               end_time (H:i or empty), all_day, title and index
     */
    public function get_occurrences() {

        if( $this->occurrences !== null ) {
            return $this->occurrences;
        }

        $this->occurrences = [];

        if( ! $this->has_dates() ) {
            return $this->occurrences;
        }

        if( $this->type === 'multiday' ) {

            $first  = $this->days[0];
            $last   = $this->days[count($this->days) - 1];
            $times  = array_filter( array_merge( array_column($this->days, 'start'), array_column($this->days, 'end') ) );

            $occurrence = $this->make_occurrence( $first['date'], $last['end_date'], $first['start'], $last['end'], 0 );
            $occurrence['all_day'] = ! $times;

            // The days know when they run past midnight, so the event ends when its latest day ends
            foreach( $this->get_days() as $day ) {
                if( $day['end'] > $occurrence['end'] ) {
                    $occurrence['end']      = $day['end'];
                    $occurrence['end_date'] = $day['end_date'];
                }
            }

            $this->occurrences[] = $occurrence;

            return $this->occurrences;

        }

        $day = $this->days[0];

        if( ! $this->is_recurring() ) {
            $this->occurrences[] = $this->make_occurrence( $day['date'], $day['end_date'], $day['start'], $day['end'], 0 );
            return $this->occurrences;
        }

        // Recurring events keep the number of days between the start and end date for each occurrence
        $span = (int) self::date( $day['date'] )->diff( self::date($day['end_date']) )->days;

        foreach( $this->get_recurrence_dates() as $index => $date ) {
            $end_date               = $span ? self::date($date)->modify('+' . $span . ' days')->format('Y-m-d') : $date;
            $this->occurrences[]    = $this->make_occurrence( $date, $end_date, $day['start'], $day['end'], $index );
        }

        return $this->occurrences;

    }

    /**
     * Returns the separate days of an event, as occurrences. For multiday events, each day is returned with its own times and
     * title. For other events, these are the occurrences.
     *
     * @return array The days, see get_occurrences() for the format
     */
    public function get_days() {

        if( $this->type !== 'multiday' ) {
            return $this->get_occurrences();
        }

        $days = [];

        foreach( $this->days as $index => $day ) {
            $days[] = $this->make_occurrence( $day['date'], $day['end_date'], $day['start'], $day['end'], $index, $day['title'] );
        }

        return $days;

    }

    /**
     * Returns the next occurrence that has not ended yet
     *
     * @param int $now The current timestamp, defaults to the current time
     * @return array|null The occurrence, or null if all occurrences have ended
     */
    public function get_next_occurrence( $now = 0 ) {

        $now = $now ? $now : time();

        foreach( $this->get_occurrences() as $occurrence ) {
            if( $occurrence['end'] >= $now ) {
                return $occurrence;
            }
        }

        return null;

    }

    /**
     * Returns the occurrences that have not ended yet
     *
     * @param int $limit The maximum number of occurrences
     * @return array The occurrences
     */
    public function get_upcoming_occurrences( $limit = 0 ) {

        $now        = time();
        $upcoming   = array_values( array_filter( $this->get_occurrences(), function( $occurrence ) use ( $now ) {
            return $occurrence['end'] >= $now;
        } ) );

        return $limit > 0 ? array_slice( $upcoming, 0, $limit ) : $upcoming;

    }

    /**
     * Returns the occurrence that best represents the event at this moment: the next one, or the last one if the event has ended
     *
     * @return array|null The occurrence, or null if the event has no dates
     */
    public function get_current_occurrence() {

        $occurrences = $this->get_occurrences();

        if( ! $occurrences ) {
            return null;
        }

        $next = $this->get_next_occurrence();

        return $next ? $next : $occurrences[count($occurrences) - 1];

    }

    /**
     * Returns the start of the first and the end of the last occurrence
     *
     * @return array With start and end as UTC timestamps, 0 if the event has no dates
     */
    public function get_range() {

        $occurrences = $this->get_occurrences();

        if( ! $occurrences ) {
            return ['start' => 0, 'end' => 0];
        }

        return [
            'start' => $occurrences[0]['start'],
            'end'   => max( array_column($occurrences, 'end') )
        ];

    }

    /**
     * Creates an occurrence from dates and times in the timezone of the event.
     *
     * Without an end time, an occurrence lasts until the end of its end date. An end time before the start time on the same
     * date is an event that lasts past midnight, so it ends on the next day.
     *
     * @param string $date       The start date (Y-m-d)
     * @param string $end_date   The end date (Y-m-d)
     * @param string $start_time The start time (H:i or empty)
     * @param string $end_time   The end time (H:i or empty)
     * @param int    $index      The index of the occurrence
     * @param string $title      The title of the occurrence
     *
     * @return array The occurrence
     */
    private function make_occurrence( $date, $end_date, $start_time, $end_time, $index, $title = '' ) {

        $start = $this->local( $date, $start_time ? $start_time : '00:00' );

        if( $end_time ) {
            $end = $this->local( $end_date, $end_time );
            if( $end_date === $date && $start_time && $end < $start ) {
                $end_date   = self::date($date)->modify('+1 day')->format('Y-m-d');
                $end        = $this->local( $end_date, $end_time );
            }
        } else {
            $end = $this->local( $end_date, '23:59:59' );
        }

        return [
            'start'         => $start->getTimestamp(),
            'end'           => max( $start->getTimestamp(), $end->getTimestamp() ),
            'date'          => $date,
            'end_date'      => $end_date,
            'start_time'    => $start_time,
            'end_time'      => $end_time,
            'all_day'       => ! $start_time && ! $end_time,
            'title'         => $title,
            'index'         => $index
        ];

    }

    /**
     * Returns a date and time in the timezone of the event
     *
     * @param string $date The date (Y-m-d)
     * @param string $time The time (H:i or H:i:s)
     * @return DateTimeImmutable
     */
    public function local( $date, $time = '00:00' ) {

        try {
            return new DateTimeImmutable( $date . ' ' . $time, $this->timezone );
        } catch( Exception $e ) {
            return new DateTimeImmutable( '@0' );
        }

    }

    /**
     * Returns a calendar date as a date object in UTC, which is used for calculations with dates only, so daylight
     * saving time does not affect them
     *
     * @param string $date The date (Y-m-d)
     * @return DateTimeImmutable
     */
    private static function date( $date ) {

        $object = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, new DateTimeZone('UTC') );

        return $object ? $object : new DateTimeImmutable( '@0' );

    }

    /**
     * Calculates the dates of a recurring event
     *
     * @return array The dates (Y-m-d)
     */
    private function get_recurrence_dates() {

        $rule       = $this->recurrence;
        $start      = self::date( $this->days[0]['date'] );
        $horizon    = gmdate( 'Y-m-d', time() + (int) apply_filters('wfe_recurrence_horizon', 2 * YEAR_IN_SECONDS, $this->id) );
        $until      = $rule['until'] && $rule['until'] < $horizon ? $rule['until'] : $horizon;
        $exceptions = array_flip( $rule['exceptions'] );
        $maximum    = max( 1, (int) apply_filters('wfe_max_occurrences', 1000, $this->id) );
        $dates      = [];
        $generated  = 0;

        $this->open         = false;
        $this->series_start = '';

        foreach( $this->candidates($start) as $candidate ) {

            $date = $candidate->format('Y-m-d');

            if( $date > $until ) {
                // The series continues after the horizon, so the occurrences should be extended later
                $this->open = $until === $horizon && ( ! $rule['until'] || $rule['until'] > $horizon );
                break;
            }

            $generated++;

            if( $rule['count'] && $generated > $rule['count'] ) {
                break;
            }

            if( ! $this->series_start ) {
                $this->series_start = $date;
            }

            if( ! isset($exceptions[$date]) ) {
                $dates[] = $date;
            }

        }

        return count($dates) > $maximum ? array_slice( $dates, -$maximum ) : $dates;

    }

    /**
     * Generates the candidate dates of the recurrence rule in chronological order, starting at the first date of the event.
     * Limited to 50000 candidates as a safeguard.
     *
     * @param DateTimeImmutable $start The first date
     * @return \Generator
     */
    private function candidates( $start ) {

        $rule       = $this->recurrence;
        $interval   = $rule['interval'];

        for( $step = 0; $step < 50000; $step++ ) {

            switch( $rule['frequency'] ) {

                case 'daily':
                    yield $start->modify( '+' . ($step * $interval) . ' days' );
                    break;

                case 'weekly':
                    // Weeks start on monday, as in iCalendar by default
                    $week = $start->modify( '-' . ((int) $start->format('N') - 1) . ' days' )->modify( '+' . ($step * $interval) . ' weeks' );
                    foreach( $rule['weekdays'] as $weekday ) {
                        $date = $week->modify( '+' . ($weekday - 1) . ' days' );
                        if( $date >= $start ) {
                            yield $date;
                        }
                    }
                    break;

                case 'monthly':
                    $month  = $start->modify( 'first day of this month' )->modify( '+' . ($step * $interval) . ' months' );
                    $date   = self::monthly_date( $month, $start, $rule['monthly'] );
                    if( $date && $date >= $start ) {
                        yield $date;
                    }
                    break;

                case 'yearly':
                    $year = (int) $start->format('Y') + $step * $interval;
                    if( checkdate( (int) $start->format('n'), (int) $start->format('j'), $year ) ) {
                        yield self::date( sprintf('%04d-%s', $year, $start->format('m-d')) );
                    }
                    break;

                default:
                    return;

            }

        }

    }

    /**
     * Returns the date of a monthly event within a month
     *
     * @param DateTimeImmutable $month The first day of the month
     * @param DateTimeImmutable $start The first date of the event
     * @param string            $mode  The same day of the month (day), the same weekday position (weekday) or the last weekday (last)
     *
     * @return DateTimeImmutable|null The date, or null if the month does not have the day
     */
    private static function monthly_date( $month, $start, $mode ) {

        if( $mode === 'day' ) {
            $day = (int) $start->format('j');
            return checkdate( (int) $month->format('n'), $day, (int) $month->format('Y') ) ? $month->modify( '+' . ($day - 1) . ' days' ) : null;
        }

        $weekday    = (int) $start->format('N');
        $position   = self::weekday_position( $start, $mode );

        if( $position === -1 ) {
            $last = $month->modify( 'last day of this month' );
            return $last->modify( '-' . (((int) $last->format('N') - $weekday + 7) % 7) . ' days' );
        }

        $first  = $month->modify( '+' . (($weekday - (int) $month->format('N') + 7) % 7) . ' days' );
        $date   = $first->modify( '+' . (($position - 1) * 7) . ' days' );

        return $date->format('m') === $month->format('m') ? $date : null;

    }

    /**
     * Returns the position of the weekday of a date within its month, such as 2 for the second tuesday, or -1 for the last
     *
     * @param DateTimeImmutable $date The date
     * @param string            $mode The monthly mode
     * @return int The position
     */
    private static function weekday_position( $date, $mode ) {

        $position = intdiv( (int) $date->format('j') - 1, 7 ) + 1;

        return $mode === 'last' || $position > 4 ? -1 : $position;

    }

    /**
     * Describes the recurrence in words, such as "Every 2 weeks on Tuesday and Thursday, until June 1, 2027"
     *
     * @return string The description, or an empty string if the event does not recur
     */
    public function describe_recurrence() {

        if( ! $this->is_recurring() ) {
            return '';
        }

        global $wp_locale;

        $rule       = $this->recurrence;
        $interval   = $rule['interval'];
        $start      = self::date( $this->days[0]['date'] );
        $weekday    = function( $number ) use ( $wp_locale ) {
            return $wp_locale->get_weekday( $number % 7 ); // WP_Locale starts the week on sunday (0)
        };

        switch( $rule['frequency'] ) {
            case 'daily':
                $description = $interval === 1 ? __('Every day', 'wfe') : sprintf( _n('Every %d day', 'Every %d days', $interval, 'wfe'), $interval );
                break;
            case 'weekly':
                $description = $interval === 1 ? __('Every week', 'wfe') : sprintf( _n('Every %d week', 'Every %d weeks', $interval, 'wfe'), $interval );
                /* translators: %s: A list of weekdays, such as "Tuesday and Thursday" */
                $description .= ' ' . sprintf( __('on %s', 'wfe'), wp_sprintf_l( '%l', array_map($weekday, $rule['weekdays']) ) );
                break;
            case 'monthly':
                $description = $interval === 1 ? __('Every month', 'wfe') : sprintf( _n('Every %d month', 'Every %d months', $interval, 'wfe'), $interval );
                if( $rule['monthly'] === 'day' ) {
                    /* translators: %d: The day of the month */
                    $description .= ' ' . sprintf( __('on day %d', 'wfe'), (int) $start->format('j') );
                } else {
                    $positions = [
                        -1  => __('last', 'wfe'),
                        1   => __('first', 'wfe'),
                        2   => __('second', 'wfe'),
                        3   => __('third', 'wfe'),
                        4   => __('fourth', 'wfe')
                    ];
                    /* translators: 1: A position such as "second" or "last", 2: A weekday */
                    $description .= ' ' . sprintf( __('on the %1$s %2$s', 'wfe'), $positions[self::weekday_position($start, $rule['monthly'])], $weekday( (int) $start->format('N') ) );
                }
                break;
            default:
                $description = $interval === 1 ? __('Every year', 'wfe') : sprintf( _n('Every %d year', 'Every %d years', $interval, 'wfe'), $interval );
                /* translators: %s: A date without the year, such as "June 1" */
                $description .= ' ' . sprintf( __('on %s', 'wfe'), wp_date( _x('F j', 'Date of yearly events', 'wfe'), $start->getTimestamp(), new DateTimeZone('UTC') ) );
        }

        if( $rule['until'] ) {
            /* translators: %s: The last date */
            $description .= ', ' . sprintf( __('until %s', 'wfe'), wp_date( wfe_get_date_format(), self::date($rule['until'])->getTimestamp(), new DateTimeZone('UTC') ) );
        } elseif( $rule['count'] ) {
            $description .= ', ' . sprintf( _n('%d time', '%d times', $rule['count'], 'wfe'), $rule['count'] );
        }

        return apply_filters( 'wfe_recurrence_description', $description, $this );

    }

    /**
     * Returns the recurrence rule in the iCalendar (RFC 5545) format, without the RRULE: prefix
     *
     * @return string The rule, or an empty string if the event does not recur
     */
    public function get_rrule() {

        if( ! $this->is_recurring() ) {
            return '';
        }

        $rule   = $this->recurrence;
        $start  = self::date( $this->days[0]['date'] );
        $codes  = array_flip( self::WEEKDAYS );
        $parts  = ['FREQ=' . strtoupper( $rule['frequency'] )];

        if( $rule['interval'] > 1 ) {
            $parts[] = 'INTERVAL=' . $rule['interval'];
        }

        switch( $rule['frequency'] ) {
            case 'weekly':
                $parts[] = 'BYDAY=' . implode( ',', array_map( function( $number ) use ( $codes ) { return $codes[$number]; }, $rule['weekdays'] ) );
                break;
            case 'monthly':
                $parts[] = $rule['monthly'] === 'day' ? 'BYMONTHDAY=' . $start->format('j') : 'BYDAY=' . self::weekday_position($start, $rule['monthly']) . $codes[(int) $start->format('N')];
                break;
            case 'yearly':
                $parts[] = 'BYMONTH=' . $start->format('n');
                $parts[] = 'BYMONTHDAY=' . $start->format('j');
                break;
        }

        if( $rule['until'] ) {
            // UNTIL is a date for all day events, and the end of the last day in UTC otherwise
            $parts[] = 'UNTIL=' . ( $this->days[0]['start'] || $this->days[0]['end'] ? $this->local( $rule['until'], '23:59:59' )->setTimezone( new DateTimeZone('UTC') )->format('Ymd\THis\Z') : str_replace( '-', '', $rule['until'] ) );
        } elseif( $rule['count'] ) {
            $parts[] = 'COUNT=' . $rule['count'];
        }

        return implode( ';', $parts );

    }

    /**
     * Returns the first occurrence of the series, including exceptions, which is the start (DTSTART) of the series in calendars
     *
     * @return array|null The occurrence, or null if the event does not recur
     */
    public function get_series_start() {

        if( ! $this->is_recurring() ) {
            return null;
        }

        $this->get_occurrences();

        $day        = $this->days[0];
        $date       = $this->series_start ? $this->series_start : $day['date'];
        $span       = (int) self::date( $day['date'] )->diff( self::date($day['end_date']) )->days;
        $end_date   = $span ? self::date($date)->modify('+' . $span . ' days')->format('Y-m-d') : $date;

        return $this->make_occurrence( $date, $end_date, $day['start'], $day['end'], 0 );

    }

}
