<?php
/**
 * Template for the price component
 *
 * @var string $currency The currency
 * @var string $price    The price
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

if( $price === '' ) {
    return;
} ?>
<div class="wfe-price">
    <?php if( $currency ) { ?>
        <span class="wfe-price-currency"><?php echo esc_html($currency); ?></span>
    <?php } ?>
    <span class="wfe-price-value"><?php echo esc_html($price); ?></span>
</div>
