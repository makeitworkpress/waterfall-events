/**
 * Event Locations Block Editor
 * Attributes match Locations::get_atts()
 */
import { BlockWrapper, EventSelect, Preview, styleOptions, useDisplayStyle } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, RangeControl, SelectControl, TextControl, ToggleControl } = wp.components;

interface LocationsAttributes {
    post_id: number;
    title: string;
    display_style: string;
    map: boolean;
    zoom: number;
}

interface EditProps {
    attributes: LocationsAttributes;
    setAttributes: (attributes: Partial<LocationsAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { post_id, title, display_style, map, zoom } = attributes;

    // Blocks saved before the style was renamed to display_style
    useDisplayStyle(attributes, setAttributes);

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Locations Settings', 'wfe')} initialOpen={true}>
                    <EventSelect value={post_id} onChange={(value) => setAttributes({ post_id: value })} />
                    <SelectControl
                        label={__('Style', 'wfe')}
                        value={display_style}
                        options={styleOptions()}
                        onChange={(value: string) => setAttributes({ display_style: value })}
                    />
                    <TextControl
                        label={__('Title', 'wfe')}
                        help={__('Leave empty to use the title from the customizer.', 'wfe')}
                        value={title}
                        onChange={(value: string) => setAttributes({ title: value })}
                    />
                    <ToggleControl
                        label={__('Show Map', 'wfe')}
                        checked={map}
                        onChange={(value: boolean) => setAttributes({ map: value })}
                    />
                    {map && (
                        <RangeControl
                            label={__('Map Zoom Level', 'wfe')}
                            value={zoom}
                            min={1}
                            max={20}
                            onChange={(value: number) => setAttributes({ zoom: value })}
                        />
                    )}
                </PanelBody>
            </InspectorControls>

            <Preview block="wfe/locations" attributes={attributes as any} title={__('Event Locations', 'wfe')} icon="location" />
        </BlockWrapper>
    );
}
