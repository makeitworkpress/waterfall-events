<?php
/**
 * Replaces the posts of an event archive with a map or calendar. Used as the template of the posts molecule
 * of WP Components by Views\Archive_Events, so the wrapper keeps the classes of the archive, such as content.
 *
 * @var array  $molecule   The properties of the posts molecule
 * @var string $attributes The rendered attributes of the posts molecule
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' ); ?>
<div <?php echo $attributes; ?>>
    <?php do_action( 'wfe_archive_display', $molecule ); ?>
</div>
