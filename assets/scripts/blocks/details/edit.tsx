/**
 * Event Details Block Editor
 * Attributes match Details::get_atts()
 */
import { BlockWrapper, EventSelect, Preview, styleOptions, useDisplayStyle } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, RangeControl, SelectControl, TextControl, ToggleControl } = wp.components;

interface DetailsAttributes {
    post_id: number;
    title: string;
    titles: boolean;
    display_style: string;
    dates: boolean;
    price: boolean;
    categories: boolean;
    tags: boolean;
    website: boolean;
    register: boolean;
    register_label: string;
    attendance: boolean;
    calendar: boolean;
    upcoming: number;
}

type Toggle = 'dates' | 'attendance' | 'price' | 'categories' | 'tags' | 'website' | 'register' | 'calendar';

interface EditProps {
    attributes: DetailsAttributes;
    setAttributes: (attributes: Partial<DetailsAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { post_id, title, titles, display_style, register, register_label, dates, upcoming } = attributes;

    // Blocks saved before the style was renamed to display_style
    useDisplayStyle(attributes, setAttributes);

    const toggles: Array<[Toggle, string]> = [
        ['dates', __('Show Dates', 'wfe')],
        ['attendance', __('Show Online Attendance', 'wfe')],
        ['price', __('Show Price', 'wfe')],
        ['categories', __('Show Categories', 'wfe')],
        ['tags', __('Show Tags', 'wfe')],
        ['website', __('Show Website', 'wfe')],
        ['register', __('Show Registration Button', 'wfe')],
        ['calendar', __('Show Add to Calendar', 'wfe')],
    ];

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Details Settings', 'wfe')} initialOpen={true}>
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
                        label={__('Show Titles Above Details', 'wfe')}
                        checked={titles}
                        onChange={(value: boolean) => setAttributes({ titles: value })}
                    />
                </PanelBody>
                <PanelBody title={__('Elements', 'wfe')} initialOpen={false}>
                    {toggles.map(([key, label]) => (
                        <ToggleControl
                            key={key}
                            label={label}
                            checked={attributes[key]}
                            onChange={(value: boolean) => setAttributes({ [key]: value } as Partial<DetailsAttributes>)}
                        />
                    ))}
                    {dates && (
                        <RangeControl
                            label={__('Upcoming Dates of Recurring Events', 'wfe')}
                            value={upcoming}
                            min={1}
                            max={50}
                            onChange={(value: number) => setAttributes({ upcoming: value })}
                        />
                    )}
                    {register && (
                        <TextControl
                            label={__('Registration Button Label', 'wfe')}
                            help={__('Leave empty to use the label of the event or the customizer.', 'wfe')}
                            value={register_label}
                            onChange={(value: string) => setAttributes({ register_label: value })}
                        />
                    )}
                </PanelBody>
            </InspectorControls>

            <Preview block="wfe/details" attributes={attributes as any} title={__('Event Details', 'wfe')} icon="info-outline" />
        </BlockWrapper>
    );
}
