<?php
/**
 * Template for the details component
 *
 * The dates, attendance, price, terms, website, register and calendar properties contain rendered HTML from other components.
 *
 * @var string $class The class of the details
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

$attendance = isset($attendance) ? $attendance : '';
$calendar   = isset($calendar) ? $calendar : '';

if( ! $dates && ! $attendance && ! $price && ! $terms && ! $website && ! $register && ! $calendar ) {
    return;
} ?>
<div class="wfe-details wfe-single-info <?php echo esc_attr($class); ?>">
    <?php if( ! empty($title) ) { ?>
        <h2><?php echo esc_html($title); ?></h2>
    <?php } ?>
    <div class="wfe-details-items">
        <?php foreach( ['dates', 'attendance', 'price', 'terms', 'website', 'register', 'calendar'] as $detail ) { ?>
            <?php if( ! empty(${$detail}) ) { ?>
                <div class="wfe-details-item wfe-details-item-<?php echo esc_attr($detail); ?>">
                    <?php if( $detail !== 'terms' && ! empty(${$detail . '_title'}) ) { ?>
                        <h3><?php echo esc_html(${$detail . '_title'}); ?></h3>
                    <?php } ?>
                    <?php echo ${$detail}; ?>
                </div>
            <?php } ?>
        <?php } ?>
    </div>
</div>
