<?php
/**
 * Displays the dates and times of an event
 */
namespace Waterfall_Events\Views\Components;
use Waterfall_Events\Models\Schedule as Schedule;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Dates extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Event Dates',
        'description'   => 'Displays the dates and times of an event.',
        'icon'          => 'calendar-alt',
        'keywords'      => ['dates', 'date', 'time', 'event', 'when']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'dates-size'                => ['label' => __('Dates Size', 'wfe'), 'type' => 'font-size'],
            'icon-color'                => ['label' => __('Icon Color', 'wfe'), 'type' => 'color'],
            'status-background'         => ['label' => __('Status Background', 'wfe'), 'type' => 'background']
        ];
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'post_id'       => ['type' => 'integer', 'default' => 0, 'min' => 0],      // The event, defaults to the current post
            'separator'     => ['type' => 'string', 'default' => ''],                  // Defaults to the customizer setting
            'summarize'     => ['type' => 'boolean', 'default' => false],              // Only show the first and last day of multiday events
            'upcoming'      => ['type' => 'integer', 'default' => 1, 'min' => 1, 'max' => 50], // The number of upcoming dates of recurring events
            'recurrence'    => ['type' => 'boolean', 'default' => true],               // Describe how recurring events repeat
            'status'        => ['type' => 'boolean', 'default' => true]                // Show if an event is cancelled, postponed or rescheduled
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        if( $attributes['separator'] === '' ) {
            unset($attributes['separator']);
        }

        return $attributes;

    }

    protected function initialize() {

        $this->params = wp_parse_args( $this->params, [
            'id'            => 0, // Kept for backwards compatibility, equals post_id
            'post_id'       => 0,
            'recurrence'    => true,
            'separator'     => $this->layout['events_dates_separator'],
            'status'        => true,
            'summarize'     => false, // Summarize multiday events
            'upcoming'      => 1
        ] );

    }

    /**
     * Formats the details
     */
    protected function format() {

        $id = $this->get_event_id( $this->params['post_id'] ? $this->params['post_id'] : $this->params['id'] );

        if( ! $id ) {
            return;
        }

        $schedule = Schedule::get( $id );

        if( ! $schedule->has_dates() ) {
            return;
        }

        $this->params['id'] = $id;
        $status             = wfe_get_event_status( $id );
        $statuses           = wfe_get_status_options();

        $this->props = [
            'class'         => $this->params['summarize'] ? 'wfe-dates-summarize' : 'wfe-dates-default',
            'dates'         => [],
            'recurrence'    => '',
            'separator'     => $this->params['separator'],
            'status'        => $this->params['status'] && $status !== 'scheduled' ? ['key' => $status, 'label' => $statuses[$status]] : [],
            'timezone'      => ''
        ];

        if( $schedule->type === 'multiday' ) {

            $occurrences = $schedule->get_days();

            if( $this->params['summarize'] && count($occurrences) > 1 ) {
                $occurrences = [ $occurrences[0], $occurrences[count($occurrences) - 1] ];
            }

        } elseif( $schedule->is_recurring() ) {

            $occurrences = $schedule->get_upcoming_occurrences( max(1, (int) $this->params['upcoming']) );

            // A series that has ended shows its last date
            if( ! $occurrences && $schedule->get_current_occurrence() ) {
                $occurrences = [ $schedule->get_current_occurrence() ];
            }

            $this->props['class'] .= ' wfe-dates-recurring';

            if( $this->params['recurrence'] ) {
                $this->props['recurrence'] = $schedule->describe_recurrence();
            }

        } else {
            $occurrences = $schedule->get_occurrences();
        }

        if( $this->props['status'] ) {
            $this->props['class'] .= ' wfe-dates-status-' . $status;
        }

        foreach( $occurrences as $occurrence ) {
            $this->props['dates'][] = self::format_occurrence( $occurrence, $schedule );
        }

        // Events in another timezone than the site show the abbreviation of their timezone, such as EST
        if( $schedule->has_own_timezone() && $occurrences && ! $occurrences[0]['all_day'] ) {
            $this->props['timezone'] = wp_date( 'T', $occurrences[0]['start'], $schedule->timezone );
        }

        if( ! array_filter( array_column($this->props['dates'], 'startDate') ) ) {
            $this->props = [];
        }

    }

    /**
     * Formats an occurrence for display, in the timezone of the event
     *
     * @param array    $occurrence The occurrence, see Schedule::get_occurrences()
     * @param Schedule $schedule   The schedule of the event
     *
     * @return array With endDate, endTime, startDate, startTime, title and datetime (ISO 8601)
     */
    public static function format_occurrence( $occurrence, $schedule ) {

        $timezone   = $schedule->timezone;
        $format     = wfe_get_date_format();
        $time       = wfe_get_time_format();

        return [
            // An occurrence ending on the same day only shows the end time
            'endDate'   => $occurrence['end_date'] !== $occurrence['date'] ? wp_date( $format, $schedule->local($occurrence['end_date'], '12:00')->getTimestamp(), $timezone ) : '',
            'endTime'   => $occurrence['end_time'] ? wp_date( $time, $occurrence['end'], $timezone ) : '',
            'startDate' => wp_date( $format, $occurrence['start'], $timezone ),
            'startTime' => $occurrence['start_time'] ? wp_date( $time, $occurrence['start'], $timezone ) : '',
            'title'     => (string) $occurrence['title'],
            'datetime'  => $occurrence['all_day'] ? $occurrence['date'] : wp_date( 'c', $occurrence['start'], $timezone )
        ];

    }

}
