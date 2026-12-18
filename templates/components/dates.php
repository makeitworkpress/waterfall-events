<?php
/**
 * Template for the dates component
 *
 * @var string $class      The class of the list
 * @var array  $dates      The dates, each with endDate, endTime, startDate, startTime, title and datetime
 * @var string $separator  The separator between the start and end
 * @var array  $status     The status of the event with key and label, empty for scheduled events
 * @var string $recurrence The description of how a recurring event repeats
 * @var string $timezone   The abbreviation of the timezone, for events in another timezone than the site
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

if( empty($dates[0]['startDate']) ) {
    return;
} ?>
<ul class="wfe-dates <?php echo esc_attr($class); ?>">
    <?php if( ! empty($status) ) { ?>
        <li class="wfe-dates-status">
            <span class="wfe-status wfe-status-<?php echo esc_attr($status['key']); ?>"><?php echo esc_html($status['label']); ?></span>
        </li>
    <?php } ?>
    <?php foreach( $dates as $date ) { ?>
        <li>
            <i class="far fa-calendar" aria-hidden="true"></i>
            <div class="wfe-dates-date">
                <?php if( $date['title'] ) { ?>
                    <b class="wfe-dates-title"><?php echo esc_html($date['title']); ?>:</b>
                <?php } ?>
                <?php if( $date['startDate'] ) { ?>
                    <?php if( ! empty($date['datetime']) ) { ?>
                        <time class="wfe-dates-day" datetime="<?php echo esc_attr($date['datetime']); ?>"><?php echo esc_html($date['startDate']); ?></time>
                    <?php } else { ?>
                        <span class="wfe-dates-day"><?php echo esc_html($date['startDate']); ?></span>
                    <?php } ?>
                <?php } ?>
                <?php if( $date['startTime'] ) { ?>
                    <span class="wfe-dates-time"><?php echo esc_html($date['startTime']); ?></span>
                <?php } ?>
                <?php if( $date['endDate'] || $date['endTime'] ) { ?>
                    <span class="wfe-dates-seperator"><?php echo esc_html($separator); ?></span>
                <?php } ?>
                <?php if( $date['endDate'] ) { ?>
                    <span class="wfe-dates-day"><?php echo esc_html($date['endDate']); ?></span>
                <?php } ?>
                <?php if( $date['endTime'] ) { ?>
                    <span class="wfe-dates-time"><?php echo esc_html($date['endTime']); ?></span>
                <?php } ?>
                <?php if( ! empty($timezone) ) { ?>
                    <abbr class="wfe-dates-timezone"><?php echo esc_html($timezone); ?></abbr>
                <?php } ?>
            </div>
        </li>
    <?php } ?>
    <?php if( ! empty($recurrence) ) { ?>
        <li class="wfe-dates-recurrence">
            <i class="fas fa-redo" aria-hidden="true"></i>
            <span><?php echo esc_html($recurrence); ?></span>
        </li>
    <?php } ?>
</ul>
