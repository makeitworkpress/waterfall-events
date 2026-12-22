<?php
/**
 * Adds schema.org Event markup as JSON-LD to single events, so search engines can show events in their results.
 *
 * Disabled when structured data is disabled for events in the theme options (scheme_post_types_disable), and can be
 * changed or disabled with the wfe_event_schema filter, for example if an SEO plugin already adds event markup.
 * Recurring events describe their next occurrence, with the recurrence as eventSchedule.
 * Within the JSON-LD graph of the theme (see WP Components Schema), the event is added as the main entity of the webpage.
 */
namespace Waterfall_Events\Views;
use Waterfall_Events\Models\Schedule as Schedule;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Schema extends \Waterfall_Events\Base {

    /**
     * Registers our hooks
     */
    protected function register() {
        $this->actions = [
            ['wp_footer', 'output', 6] // After the theme adds the webpage (priority 5), before the graph is printed (priority 20)
        ];
    }

    /**
     * Outputs the markup on single events
     */
    public function output() {

        if( ! is_singular('events') || post_password_required() ) {
            return;
        }

        $disabled = isset($this->options['scheme_post_types_disable']) && is_array($this->options['scheme_post_types_disable']) ? $this->options['scheme_post_types_disable'] : [];

        if( in_array('events', $disabled, true) ) {
            return;
        }

        $schema = apply_filters( 'wfe_event_schema', self::get_schema( get_queried_object_id() ), get_queried_object_id() );

        if( ! $schema ) {
            return;
        }

        // The event is the main entity of the webpage in the JSON-LD graph of the theme
        if( class_exists('MakeitWorkPress\WP_Components\Schema') && \MakeitWorkPress\WP_Components\Schema::is_enabled() ) {
            unset( $schema['@context'] );
            $schema = ['@id' => get_permalink( get_queried_object_id() ) . '#event'] + $schema;
            $event  = \MakeitWorkPress\WP_Components\Schema::add( $schema );

            if( $event ) {
                \MakeitWorkPress\WP_Components\Schema::add( [
                    '@id'           => \MakeitWorkPress\WP_Components\Schema::current_url() . '#webpage',
                    '@type'         => 'WebPage',
                    'mainEntity'    => \MakeitWorkPress\WP_Components\Schema::reference( $event )
                ] );
            }

            return;
        }

        echo '<script type="application/ld+json">' . wfe_json( $schema ) . '</script>' . "\n";

    }

    /**
     * Returns the schema of an event
     *
     * @param int $id The ID of the event
     * @return array The schema, or an empty array if the event has no dates
     */
    public static function get_schema( $id ) {

        $schedule   = Schedule::get( $id );
        $occurrence = $schedule->get_current_occurrence();

        if( ! $occurrence ) {
            return [];
        }

        $statuses   = ['scheduled' => 'EventScheduled', 'cancelled' => 'EventCancelled', 'postponed' => 'EventPostponed', 'rescheduled' => 'EventRescheduled'];
        $modes      = ['offline' => 'OfflineEventAttendanceMode', 'online' => 'OnlineEventAttendanceMode', 'mixed' => 'MixedEventAttendanceMode'];
        $attendance = wfe_get_event_attendance( $id );
        $image      = get_the_post_thumbnail_url( $id, 'full' );

        $schema = [
            '@context'              => 'https://schema.org',
            '@type'                 => 'Event',
            'name'                  => html_entity_decode( get_the_title($id), ENT_QUOTES, get_bloginfo('charset') ),
            'description'           => wfe_get_event_description( $id ),
            'url'                   => get_permalink( $id ),
            'startDate'             => self::date( $occurrence, 'start', $schedule ),
            'endDate'               => self::date( $occurrence, 'end', $schedule ),
            'eventStatus'           => 'https://schema.org/' . $statuses[wfe_get_event_status($id)],
            'eventAttendanceMode'   => 'https://schema.org/' . $modes[$attendance]
        ];

        if( $image ) {
            $schema['image'] = [$image];
        }

        /**
         * Locations, physical and virtual
         */
        $locations = [];

        if( $attendance !== 'online' ) {
            foreach( wfe_get_event_locations($id) as $location ) {

                $place = [
                    '@type'     => 'Place',
                    'name'      => $location['name'] ? $location['name'] : wfe_format_location_line( $location ),
                    'address'   => array_filter( [
                        '@type'             => 'PostalAddress',
                        'streetAddress'     => trim( $location['street'] . ' ' . $location['number'] ),
                        'postalCode'        => $location['postal_code'],
                        'addressLocality'   => $location['city'],
                        'addressCountry'    => $location['country']
                    ] )
                ];

                if( is_numeric($location['lat']) && is_numeric($location['lng']) ) {
                    $place['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $location['lat'], 'longitude' => (float) $location['lng']];
                }

                $locations[] = $place;

            }
        }

        $online = esc_url_raw( (string) get_post_meta($id, 'wfe_online_url', true) );

        if( $attendance !== 'offline' ) {
            $locations[] = ['@type' => 'VirtualLocation', 'url' => $online ? $online : get_permalink($id)];
        }

        if( $locations ) {
            $schema['location'] = count($locations) === 1 ? $locations[0] : $locations;
        }

        /**
         * Price
         */
        $cost = get_post_meta( $id, 'wfe_cost', true );

        if( $cost !== '' && is_numeric($cost) ) {

            $currency = (string) get_post_meta( $id, 'wfe_currency', true );
            $currency = $currency ? $currency : (string) wf_get_data( 'options', 'events_currency' );

            $schema['offers'] = array_filter( [
                '@type'         => 'Offer',
                'price'         => (float) $cost,
                'priceCurrency' => self::currency_code( $currency ),
                'url'           => esc_url_raw( (string) get_post_meta($id, 'wfe_registration', true) ) ?: get_permalink( $id ),
                'availability'  => 'https://schema.org/InStock'
            ], function( $value ) { return $value !== '' && $value !== null; } );

        }

        /**
         * Organizers
         */
        $organizers = wp_get_post_terms( $id, 'events_organizer' );

        if( is_array($organizers) && $organizers ) {
            $schema['organizer'] = array_map( function( $term ) {
                $meta = get_term_meta( $term->term_id, 'wfe_organizer_meta', true );
                $meta = is_array($meta) ? $meta : [];
                return array_filter( [
                    '@type' => 'Organization',
                    'name'  => html_entity_decode( $term->name, ENT_QUOTES, get_bloginfo('charset') ),
                    'url'   => ! empty($meta['website']) ? esc_url_raw($meta['website']) : '',
                    'email' => ! empty($meta['email']) ? sanitize_email($meta['email']) : ''
                ] );
            }, $organizers );
        }

        /**
         * Recurrence
         */
        if( $schedule->is_recurring() ) {
            $schema['eventSchedule'] = self::get_event_schedule( $schedule );
        }

        return array_filter( $schema );

    }

    /**
     * Formats the start or end of an occurrence as an ISO 8601 date, or a date without time for all day events
     *
     * @param array    $occurrence The occurrence
     * @param string   $key        The key, start or end
     * @param Schedule $schedule   The schedule of the event
     *
     * @return string The date
     */
    private static function date( $occurrence, $key, $schedule ) {

        if( $occurrence['all_day'] ) {
            return $key === 'start' ? $occurrence['date'] : $occurrence['end_date'];
        }

        return wp_date( 'c', $occurrence[$key], $schedule->timezone );

    }

    /**
     * Describes the recurrence of an event as a schema.org Schedule
     *
     * @param Schedule $schedule The schedule of the event
     * @return array The schedule
     */
    private static function get_event_schedule( $schedule ) {

        $rule       = $schedule->recurrence;
        $series     = $schedule->get_series_start();
        $periods    = ['daily' => 'D', 'weekly' => 'W', 'monthly' => 'M', 'yearly' => 'Y'];
        $days       = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

        $event_schedule = [
            '@type'             => 'Schedule',
            'repeatFrequency'   => 'P' . $rule['interval'] . $periods[$rule['frequency']],
            'startDate'         => $series['date'],
            'scheduleTimezone'  => $schedule->timezone->getName()
        ];

        if( $series['start_time'] ) {
            $event_schedule['startTime'] = $series['start_time'] . ':00';
        }

        if( $series['end_time'] ) {
            $event_schedule['endTime'] = $series['end_time'] . ':00';
        }

        if( $rule['frequency'] === 'weekly' ) {
            $event_schedule['byDay'] = array_map( function( $number ) use ( $days ) { return 'https://schema.org/' . $days[$number]; }, $rule['weekdays'] );
        }

        if( $rule['frequency'] === 'monthly' && $rule['monthly'] === 'day' ) {
            $event_schedule['byMonthDay'] = (int) substr( $series['date'], 8, 2 );
        }

        if( $rule['until'] ) {
            $event_schedule['endDate'] = $rule['until'];
        } elseif( $rule['count'] ) {
            $event_schedule['repeatCount'] = $rule['count'];
        }

        if( $rule['exceptions'] ) {
            $event_schedule['exceptDate'] = $rule['exceptions'];
        }

        return $event_schedule;

    }

    /**
     * Converts a currency, which may be a symbol, into an ISO 4217 code
     *
     * @param string $currency The currency
     * @return string The code, or an empty string if it is unknown
     */
    private static function currency_code( $currency ) {

        $currency = trim( $currency );

        if( preg_match('/^[A-Za-z]{3}$/', $currency) ) {
            return strtoupper( $currency );
        }

        $symbols = apply_filters( 'wfe_currency_symbols', ['€' => 'EUR', '$' => 'USD', '£' => 'GBP', '¥' => 'JPY', '₹' => 'INR', 'CHF' => 'CHF', 'kr' => 'SEK', 'zł' => 'PLN', '₺' => 'TRY', 'R$' => 'BRL'] );

        return isset($symbols[$currency]) ? $symbols[$currency] : '';

    }

}
