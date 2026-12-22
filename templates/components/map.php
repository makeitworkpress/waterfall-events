<?php
/**
 * Template for the map component. The configuration is read by assets/scripts/modules/map.ts.
 *
 * @var string $id      The id of the map
 * @var array  $config  The configuration for the map
 * @var array  $filters The filters, each with a label and values
 * @var int    $height  The height of the map in pixels, 0 for the default height
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' ); ?>
<div class="wfe-map" id="<?php echo esc_attr($id); ?>" data-wfe-config="<?php echo esc_attr( wfe_json($config) ); ?>">
    <?php if( ! empty($filters) ) { ?>
        <form class="wfe-map-filters" onsubmit="return false;">
            <?php foreach( $filters as $key => $filter ) { ?>
                <label class="screen-reader-text" for="<?php echo esc_attr($id . '-' . $key); ?>"><?php echo esc_html($filter['label']); ?></label>
                <select id="<?php echo esc_attr($id . '-' . $key); ?>" name="<?php echo esc_attr($key); ?>">
                    <option value=""><?php echo esc_html($filter['label']); ?></option>
                    <?php foreach( $filter['values'] as $value => $option ) { ?>
                        <option value="<?php echo esc_attr($value); ?>"><?php echo esc_html($option); ?></option>
                    <?php } ?>
                </select>
            <?php } ?>
        </form>
    <?php } ?>
    <div class="wfe-map-canvas"<?php echo ! empty($height) ? ' style="height: ' . absint($height) . 'px;"' : ''; ?>></div>
</div>
