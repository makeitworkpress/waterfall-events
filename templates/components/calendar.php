<?php
/**
 * Template for the calendar component. The configuration is read by assets/scripts/modules/calendar.ts.
 *
 * @var string $id     The id of the calendar
 * @var array  $config The configuration for FullCalendar
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' ); ?>
<div id="<?php echo esc_attr($id); ?>" class="wfe-calendar" data-wfe-config="<?php echo esc_attr( wfe_json($config) ); ?>"></div>
