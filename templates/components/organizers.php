<?php
/**
 * Template for the organizers component
 *
 * The values of each organizer are escaped by Views\Components\Organizers.
 *
 * @var string $class      The class of the organizers
 * @var array  $organizers The organizers
 * @var string $title      The title
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

if( ! $organizers ) {
    return;
} ?>
<div class="wfe-organizers wfe-single-info <?php echo esc_attr( isset($class) ? $class : 'wfe-card' ); ?>">
    <?php if( $title ) { ?>
        <h2><?php echo esc_html($title); ?></h2>
    <?php } ?>
    <ul class="wfe-organizers-list">
        <?php foreach( $organizers as $organizer ) { ?>
            <li>
                <h3>
                    <?php if( $organizer['link'] ) { ?><a href="<?php echo $organizer['link']; ?>"><?php } ?>
                        <?php echo $organizer['name']; ?>
                    <?php if( $organizer['link'] ) { ?></a><?php } ?>
                </h3>
                <?php if( $organizer['email'] ) { ?>
                    <div class="wfe-organizers-meta">
                        <i class="fas fa-envelope" aria-hidden="true"></i>
                        <a href="mailto:<?php echo antispambot( html_entity_decode($organizer['email']) ); ?>"><?php echo antispambot( html_entity_decode($organizer['email']) ); ?></a>
                    </div>
                <?php } ?>
                <?php if( $organizer['phone'] ) { ?>
                    <div class="wfe-organizers-meta">
                        <i class="fas fa-phone" aria-hidden="true"></i>
                        <a href="<?php echo esc_url( 'tel:' . preg_replace('/[^0-9+]/', '', html_entity_decode($organizer['phone'])), ['tel'] ); ?>"><?php echo $organizer['phone']; ?></a>
                    </div>
                <?php } ?>
                <?php if( $organizer['website'] ) { ?>
                    <div class="wfe-organizers-meta">
                        <i class="fas fa-link" aria-hidden="true"></i>
                        <a href="<?php echo $organizer['website']; ?>" target="_blank" rel="noopener"><?php echo esc_html( untrailingslashit( preg_replace('/^https?:\/\/(www\.)?/i', '', html_entity_decode($organizer['website'])) ) ); ?></a>
                    </div>
                <?php } ?>
            </li>
        <?php } ?>
    </ul>
</div>
