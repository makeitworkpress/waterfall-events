<?php
/**
 * Template for the summary component
 *
 * @var string $description The short description of the event
 * @var string $register    The rendered registration button
 * @var string $dates       The rendered (summarized) dates
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

if( ! $description && ! $register && ! $dates ) {
    return;
} ?>
<div class="wfe-summary">
    <?php if( $description ) { ?>
        <p class="wfe-summary-description"><?php echo nl2br( esc_html($description) ); ?></p>
    <?php } ?>
    <?php if( $register || $dates ) { ?>
        <div class="wfe-summary-meta">
            <?php echo $register; ?>
            <?php echo $dates; ?>
        </div>
    <?php } ?>
</div>
