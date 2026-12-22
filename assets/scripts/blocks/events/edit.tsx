/**
 * Events List Block Editor
 * Attributes match Events::get_atts()
 */
import { BlockWrapper, EntitySelect, Preview, blockData } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, RangeControl, SelectControl, TextControl, ToggleControl } = wp.components;

interface EventsAttributes {
    inherit: boolean;
    view: string;
    columns: string;
    gap: string;
    number: number;
    sort: string;
    period: string;
    filter_categories: number[];
    filter_tags: number[];
    pagination: boolean;
    none: string;
    excerpt: boolean;
    location: boolean;
    date: boolean;
    price: boolean;
    categories: boolean;
    tags: boolean;
    register: boolean;
    title_tag: string;
    image_size: string;
    image_float: string;
    image_enlarge: boolean;
    appear: string;
    height: number;
}

type Toggle = 'excerpt' | 'date' | 'location' | 'price' | 'categories' | 'tags' | 'register';

interface EditProps {
    attributes: EventsAttributes;
    setAttributes: (attributes: Partial<EventsAttributes>) => void;
}

const TITLE_TAGS = ['h2', 'h3', 'h4', 'h5', 'h6', 'p'].map((tag) => ({ value: tag, label: tag.toUpperCase() }));

export default function Edit({ attributes, setAttributes }: EditProps) {
    const {
        inherit, view, columns, gap, number, sort, period, filter_categories, filter_tags, pagination, none, title_tag,
        image_size, image_float, image_enlarge, appear, height,
    } = attributes;

    const toggles: Array<[Toggle, string]> = [
        ['excerpt', __('Show Excerpt', 'wfe')],
        ['date', __('Show Dates', 'wfe')],
        ['location', __('Show Location', 'wfe')],
        ['price', __('Show Price', 'wfe')],
        ['categories', __('Show Categories', 'wfe')],
        ['tags', __('Show Tags', 'wfe')],
        ['register', __('Show Registration Button', 'wfe')],
    ];

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Query', 'wfe')} initialOpen={true}>
                    <ToggleControl
                        label={__('Use the Current Query', 'wfe')}
                        help={__('Displays the events of the current archive, such as an event category, with its pagination. Used by the archive templates of the site editor. The other query settings are used where there is no archive, such as in this preview.', 'wfe')}
                        checked={inherit}
                        onChange={(value: boolean) => setAttributes({ inherit: value })}
                    />
                    <RangeControl
                        label={__('Number of Events', 'wfe')}
                        value={number}
                        min={1}
                        max={100}
                        onChange={(value: number) => setAttributes({ number: value })}
                    />
                    <SelectControl
                        label={__('Sort', 'wfe')}
                        value={sort}
                        options={blockData('sorts')}
                        onChange={(value: string) => setAttributes({ sort: value })}
                    />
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
                        value={filter_categories}
                        onChange={(value) => setAttributes({ filter_categories: value })}
                    />
                    <EntitySelect
                        label={__('Tags', 'wfe')}
                        help={__('Only show events with these tags.', 'wfe')}
                        kind="taxonomy"
                        name="events_tag"
                        value={filter_tags}
                        onChange={(value) => setAttributes({ filter_tags: value })}
                    />
                    <ToggleControl
                        label={__('Show Pagination', 'wfe')}
                        checked={pagination}
                        onChange={(value: boolean) => setAttributes({ pagination: value })}
                    />
                    <TextControl
                        label={__('No Events Text', 'wfe')}
                        help={__('Optional text that is shown when no events are found.', 'wfe')}
                        value={none}
                        onChange={(value: string) => setAttributes({ none: value })}
                    />
                </PanelBody>
                <PanelBody title={__('Display', 'wfe')} initialOpen={false}>
                    <SelectControl
                        label={__('Display Type', 'wfe')}
                        value={view}
                        options={[
                            { value: 'list', label: __('List', 'wfe') },
                            { value: 'grid', label: __('Grid', 'wfe') },
                        ]}
                        onChange={(value: string) => setAttributes({ view: value })}
                    />
                    <SelectControl
                        label={__('Columns', 'wfe')}
                        value={columns}
                        options={blockData('columns')}
                        onChange={(value: string) => setAttributes({ columns: value })}
                    />
                    <SelectControl
                        label={__('Gap', 'wfe')}
                        value={gap}
                        options={blockData('gaps')}
                        onChange={(value: string) => setAttributes({ gap: value })}
                    />
                    <SelectControl
                        label={__('Title Tag', 'wfe')}
                        value={title_tag}
                        options={TITLE_TAGS}
                        onChange={(value: string) => setAttributes({ title_tag: value })}
                    />
                    <SelectControl
                        label={__('Appear Animation', 'wfe')}
                        value={appear}
                        options={[
                            { value: '', label: __('None', 'wfe') },
                            { value: 'bottom', label: __('From Bottom', 'wfe') },
                            { value: 'top', label: __('From Top', 'wfe') },
                            { value: 'left', label: __('From Left', 'wfe') },
                            { value: 'right', label: __('From Right', 'wfe') },
                        ]}
                        onChange={(value: string) => setAttributes({ appear: value })}
                    />
                    <RangeControl
                        label={__('Minimum Height in Pixels', 'wfe')}
                        help={__('Set to 0 for no minimum height.', 'wfe')}
                        value={height}
                        min={0}
                        max={1000}
                        onChange={(value: number) => setAttributes({ height: value })}
                    />
                </PanelBody>
                <PanelBody title={__('Elements', 'wfe')} initialOpen={false}>
                    {toggles.map(([key, label]) => (
                        <ToggleControl
                            key={key}
                            label={label}
                            checked={attributes[key]}
                            onChange={(value: boolean) => setAttributes({ [key]: value } as Partial<EventsAttributes>)}
                        />
                    ))}
                </PanelBody>
                <PanelBody title={__('Image', 'wfe')} initialOpen={false}>
                    <SelectControl
                        label={__('Image Size', 'wfe')}
                        value={image_size}
                        options={blockData('imageSizes')}
                        onChange={(value: string) => setAttributes({ image_size: value })}
                    />
                    <SelectControl
                        label={__('Image Float', 'wfe')}
                        value={image_float}
                        options={[
                            { value: 'left', label: __('Left', 'wfe') },
                            { value: 'right', label: __('Right', 'wfe') },
                            { value: 'center', label: __('Center', 'wfe') },
                            { value: 'none', label: __('None', 'wfe') },
                        ]}
                        onChange={(value: string) => setAttributes({ image_float: value })}
                    />
                    <ToggleControl
                        label={__('Enlarge on Hover', 'wfe')}
                        checked={image_enlarge}
                        onChange={(value: boolean) => setAttributes({ image_enlarge: value })}
                    />
                </PanelBody>
            </InspectorControls>

            <Preview
                block="wfe/events"
                attributes={attributes as any}
                title={__('Events List', 'wfe')}
                icon="list-view"
                empty={__('No events match the current settings.', 'wfe')}
            />
        </BlockWrapper>
    );
}
