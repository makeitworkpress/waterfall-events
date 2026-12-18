/**
 * Add to Calendar Block Editor
 * Attributes match Add_To_Calendar::get_atts()
 */
import { BlockWrapper, EventSelect, Preview } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, TextControl, ToggleControl } = wp.components;

interface AddToCalendarAttributes {
    post_id: number;
    label: string;
    google: boolean;
    outlook: boolean;
    office365: boolean;
    ical: boolean;
}

type Toggle = 'google' | 'outlook' | 'office365' | 'ical';

interface EditProps {
    attributes: AddToCalendarAttributes;
    setAttributes: (attributes: Partial<AddToCalendarAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { post_id, label } = attributes;

    const toggles: Array<[Toggle, string]> = [
        ['google', __('Google Calendar', 'wfe')],
        ['outlook', __('Outlook.com', 'wfe')],
        ['office365', __('Office 365', 'wfe')],
        ['ical', __('Apple Calendar or other (.ics)', 'wfe')],
    ];

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Add to Calendar Settings', 'wfe')} initialOpen={true}>
                    <EventSelect value={post_id} onChange={(value) => setAttributes({ post_id: value })} />
                    <TextControl
                        label={__('Label', 'wfe')}
                        help={__('Leave empty to use the label from the customizer.', 'wfe')}
                        value={label}
                        onChange={(value: string) => setAttributes({ label: value })}
                    />
                    {toggles.map(([key, toggleLabel]) => (
                        <ToggleControl
                            key={key}
                            label={toggleLabel}
                            checked={attributes[key]}
                            onChange={(value: boolean) => setAttributes({ [key]: value } as Partial<AddToCalendarAttributes>)}
                        />
                    ))}
                </PanelBody>
            </InspectorControls>

            <Preview
                block="wfe/add-to-calendar"
                attributes={attributes as any}
                title={__('Add to Calendar', 'wfe')}
                icon="calendar"
                empty={__('There is nothing to display. The links are shown for upcoming events that are not cancelled.', 'wfe')}
            />
        </BlockWrapper>
    );
}
