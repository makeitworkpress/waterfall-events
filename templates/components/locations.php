<?php
/**
 * Template for the locations component
 *
 * The values of each location are escaped by Views\Components\Locations.
 *
 * @var string $class     The class of the locations
 * @var array  $locations The locations
 * @var string $title     The title
 * @var string $map       The rendered map (optional)
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

if( ! $locations ) {
    return;
} ?>
<div class="wfe-locations wfe-single-info <?php echo esc_attr( isset($class) ? $class : 'wfe-card' ); ?>">
    <?php if( $title ) { ?>
        <h2><?php echo esc_html($title); ?></h2>
    <?php } ?>
    <ul class="wfe-locations-list">
        <?php foreach( $locations as $location ) { ?>
            <li>
                <?php if( $location['name'] ) { ?>
                    <h3>
                        <?php if( $location['link'] ) { ?><a href="<?php echo $location['link']; ?>"><?php } ?>
                            <?php echo $location['name']; ?>
                        <?php if( $location['link'] ) { ?></a><?php } ?>
                    </h3>
                <?php } ?>
                <address class="wfe-location-address">
                    <?php if( $location['street'] || $location['city'] || $location['country'] ) { ?>
                        <span class="wfe-location-meta">
                            <i class="fas fa-map-marker" aria-hidden="true"></i>
                            <span class="wfe-location-address-lines">
                                <?php if( $location['street'] ) { ?>
                                    <span class="wfe-location-street"><?php echo trim( $location['street'] . ' ' . $location['number'] ); ?></span>
                                <?php } ?>
                                <?php foreach( ['postal_code', 'city', 'country'] as $attr ) { ?>
                                    <?php if( $location[$attr] ) { ?>
                                        <span class="wfe-location-<?php echo esc_attr($attr); ?>"><?php echo $location[$attr]; ?></span>
                                    <?php } ?>
                                <?php } ?>
                            </span>
                        </span>
                    <?php } ?>
                    <?php if( $location['email'] ) { ?>
                        <span class="wfe-location-meta">
                            <i class="fas fa-envelope" aria-hidden="true"></i>
                            <a href="mailto:<?php echo antispambot( html_entity_decode($location['email']) ); ?>"><?php echo antispambot( html_entity_decode($location['email']) ); ?></a>
                        </span>
                    <?php } ?>
                    <?php if( $location['phone'] ) { ?>
                        <span class="wfe-location-meta">
                            <i class="fas fa-phone" aria-hidden="true"></i>
                            <a href="<?php echo esc_url( 'tel:' . preg_replace('/[^0-9+]/', '', html_entity_decode($location['phone'])), ['tel'] ); ?>"><?php echo $location['phone']; ?></a>
                        </span>
                    <?php } ?>
                    <?php if( $location['website'] ) { ?>
                        <span class="wfe-location-meta">
                            <i class="fas fa-link" aria-hidden="true"></i>
                            <a href="<?php echo $location['website']; ?>" target="_blank" rel="noopener"><?php echo esc_html( untrailingslashit( preg_replace('/^https?:\/\/(www\.)?/i', '', html_entity_decode($location['website'])) ) ); ?></a>
                        </span>
                    <?php } ?>
                </address>
            </li>
        <?php } ?>
    </ul>
    <?php if( ! empty($map) ) { echo $map; } ?>
</div>
