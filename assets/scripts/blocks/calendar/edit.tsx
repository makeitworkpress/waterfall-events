/**
 * Events Calendar Block Editor
 * Attributes match Calendar::get_atts()
 */
import { BlockWrapper, EntitySelect, Preview, blockData } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, SelectControl, TextControl } = wp.components;

interface CalendarAttributes {
    display: string;
    locale: string;
    source: string;
    categories: number[];
    tags: number[];
}

interface EditProps {
    attributes: CalendarAttributes;
    setAttributes: (attributes: Partial<CalendarAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { display, locale, source, categories, tags } = attributes;

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Calendar Settings', 'wfe')} initialOpen={true}>
                    <SelectControl
                        label={__('Initial Display Style', 'wfe')}
                        value={display}
                        options={[
                            { value: 'month', label: __('Month', 'wfe') },
                            { value: 'week', label: __('Week', 'wfe') },
                            { value: 'day', label: __('Day', 'wfe') },
                            { value: 'list', label: __('List', 'wfe') },
                        ]}
                        onChange={(value: string) => setAttributes({ display: value })}
                    />
                    <TextControl
                        label={__('Language', 'wfe')}
                        help={__('The language code of the calendar, such as nl or en-gb. Defaults to the language of the site.', 'wfe')}
                        value={locale}
                        onChange={(value: string) => setAttributes({ locale: value })}
                    />
                    {blockData('network') && (
                        <SelectControl
                            label={__('Source Multisite Events', 'wfe')}
                            value={source}
                            options={[
                                { value: 'local', label: __('Events from this Site', 'wfe') },
                                { value: 'network', label: __('Events from all Sites', 'wfe') },
                            ]}
                            onChange={(value: string) => setAttributes({ source: value })}
                        />
                    )}
                </PanelBody>
                <PanelBody title={__('Events', 'wfe')} initialOpen={false}>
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
            </InspectorControls>

            <Preview
                block="wfe/calendar"
                attributes={attributes as any}
                title={__('Events Calendar', 'wfe')}
                icon="calendar-alt"
            />
        </BlockWrapper>
    );
}
