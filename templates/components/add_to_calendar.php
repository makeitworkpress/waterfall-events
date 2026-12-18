<?php
/**
 * Template for the add to calendar component. Uses a details element, so it opens without JavaScript.
 *
 * @var string $label The label of the toggle
 * @var array  $links The links, each with a label, url and optionally download
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' ); ?>
<details class="wfe-add-to-calendar">
    <summary class="wfe-add-to-calendar-toggle">
        <i class="far fa-calendar-plus" aria-hidden="true"></i>
        <span><?php echo esc_html($label); ?></span>
    </summary>
    <ul class="wfe-add-to-calendar-links">
        <?php foreach( $links as $key => $link ) { ?>
            <li class="wfe-add-to-calendar-<?php echo esc_attr($key); ?>">
                <?php if( ! empty($link['download']) ) { ?>
                    <a href="<?php echo esc_url($link['url']); ?>" download rel="nofollow"><?php echo esc_html($link['label']); ?></a>
                <?php } else { ?>
                    <?php // esc_url() strips encoded line breaks (%0A) from the description, so trusted https links are escaped as attributes ?>
                    <a href="<?php echo strpos($link['url'], 'https://') === 0 ? esc_attr($link['url']) : esc_url($link['url']); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html($link['label']); ?></a>
                <?php } ?>
            </li>
        <?php } ?>
    </ul>
</details>
