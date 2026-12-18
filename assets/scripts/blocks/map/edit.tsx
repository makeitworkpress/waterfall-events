/**
 * Events Map Block Editor
 * Attributes match Map::get_atts()
 */
import { BlockWrapper, EntitySelect, Preview, blockData } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, RangeControl, SelectControl, TextControl, TextareaControl, ToggleControl } = wp.components;

interface MapAttributes {
    lat: number;
    lng: number;
    zoom: number;
    fit: boolean;
    cluster: boolean;
    clustersize: number;
    filter_country: boolean;
    filter_categories: boolean;
    filter_tags: boolean;
    country_label: string;
    categories_label: string;
    tags_label: string;
    categories: number[];
    tags: number[];
    period: string;
    height: number;
    styles: string;
}

type Filter = 'country' | 'categories' | 'tags';

interface EditProps {
    attributes: MapAttributes;
    setAttributes: (attributes: Partial<MapAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { lat, lng, zoom, fit, cluster, clustersize, categories, tags, period, height, styles } = attributes;

    const filters: Array<[Filter, string]> = [
        ['country', __('Countries Filter', 'wfe')],
        ['categories', __('Categories Filter', 'wfe')],
        ['tags', __('Tags Filter', 'wfe')],
    ];

    const toNumber = (value: string, fallback: number): number => {
        const number = parseFloat(value);
        return Number.isFinite(number) ? number : fallback;
    };

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Map Settings', 'wfe')} initialOpen={true}>
                    <TextControl
                        label={__('Latitude', 'wfe')}
                        type="number"
                        step="any"
                        value={String(lat)}
                        onChange={(value: string) => setAttributes({ lat: toNumber(value, 0) })}
                    />
                    <TextControl
                        label={__('Longitude', 'wfe')}
                        type="number"
                        step="any"
                        value={String(lng)}
                        onChange={(value: string) => setAttributes({ lng: toNumber(value, 0) })}
                    />
                    <RangeControl
                        label={__('Zoom Level', 'wfe')}
                        value={zoom}
                        min={0}
                        max={20}
                        onChange={(value: number) => setAttributes({ zoom: value })}
                    />
                    <ToggleControl
                        label={__('Fit Map to Markers', 'wfe')}
                        checked={fit}
                        onChange={(value: boolean) => setAttributes({ fit: value })}
                    />
                    <ToggleControl
                        label={__('Cluster Map Markers', 'wfe')}
                        checked={cluster}
                        onChange={(value: boolean) => setAttributes({ cluster: value })}
                    />
                    {cluster && (
                        <RangeControl
                            label={__('Cluster Grid Size', 'wfe')}
                            value={clustersize}
                            min={1}
                            max={200}
                            onChange={(value: number) => setAttributes({ clustersize: value })}
                        />
                    )}
                    <RangeControl
                        label={__('Height in Pixels', 'wfe')}
                        help={__('Set to 0 for the default height.', 'wfe')}
                        value={height}
                        min={0}
                        max={2000}
                        onChange={(value: number) => setAttributes({ height: value })}
                    />
                </PanelBody>
                <PanelBody title={__('Events', 'wfe')} initialOpen={false}>
                    <SelectControl
                        label={__('Period', 'wfe')}
                        value={period}
                        options={blockData('periods')}
                        onChange={(value: string) => setAttributes({ period: value })}
                    />
                    <EntitySelect
                        label={__('Categories', 'wfe')}
                        help={__('Only show events in these categories.', 'wfe')}
                        kind="taxonomy"
                        name="events_category"
                        value={categories}
                        onChange={(value) => setAttributes({ categories: value })}
                    />
                    <EntitySelect
                        label={__('Tags', 'wfe')}
                        help={__('Only show events with these tags.', 'wfe')}
                        kind="taxonomy"
                        name="events_tag"
                        value={tags}
                        onChange={(value) => setAttributes({ tags: value })}
                    />
                </PanelBody>
                <PanelBody title={__('Filters', 'wfe')} initialOpen={false}>
                    {filters.map(([key, label]) => (
                        <div key={key}>
                            <ToggleControl
                                label={label}
                                checked={attributes[`filter_${key}`]}
                                onChange={(value: boolean) =>
                                    setAttributes({ [`filter_${key}`]: value } as Partial<MapAttributes>)
                                }
                            />
                            {attributes[`filter_${key}`] && (
                                <TextControl
                                    label={__('Text for All Options', 'wfe')}
                                    help={__('Leave empty to use the default text.', 'wfe')}
                                    value={attributes[`${key}_label`]}
                                    onChange={(value: string) =>
                                        setAttributes({ [`${key}_label`]: value } as Partial<MapAttributes>)
                                    }
                                />
                            )}
                        </div>
                    ))}
                </PanelBody>
                <PanelBody title={__('Styling', 'wfe')} initialOpen={false}>
                    <TextareaControl
                        label={__('Custom Map Styling', 'wfe')}
                        help={__('Optional map styling in JSON, for example generated by Snazzy Maps.', 'wfe')}
                        value={styles}
                        onChange={(value: string) => setAttributes({ styles: value })}
                    />
                </PanelBody>
            </InspectorControls>

            <Preview
                block="wfe/map"
                attributes={attributes as any}
                title={__('Events Map', 'wfe')}
                icon="location-alt"
                empty={__('No events with a location match the current settings.', 'wfe')}
            />
        </BlockWrapper>
    );
}
