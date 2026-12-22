/**
 * Event Dates Block Editor
 * Attributes match Dates::get_atts()
 */
import { BlockWrapper, EventSelect, Preview } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, RangeControl, TextControl, ToggleControl } = wp.components;

interface DatesAttributes {
    post_id: number;
    separator: string;
    summarize: boolean;
    upcoming: number;
    recurrence: boolean;
    status: boolean;
}

interface EditProps {
    attributes: DatesAttributes;
    setAttributes: (attributes: Partial<DatesAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { post_id, separator, summarize, upcoming, recurrence, status } = attributes;

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Dates Settings', 'wfe')} initialOpen={true}>
                    <EventSelect value={post_id} onChange={(value) => setAttributes({ post_id: value })} />
                    <TextControl
                        label={__('Separator', 'wfe')}
                        help={__('The separator between the start and end. Leave empty to use the separator from the customizer.', 'wfe')}
                        value={separator}
                        onChange={(value: string) => setAttributes({ separator: value })}
                    />
                    <ToggleControl
                        label={__('Summarize Multi-day Events', 'wfe')}
                        help={__('Only shows the first and last day of multi-day events.', 'wfe')}
                        checked={summarize}
                        onChange={(value: boolean) => setAttributes({ summarize: value })}
                    />
                    <RangeControl
                        label={__('Upcoming Dates of Recurring Events', 'wfe')}
                        value={upcoming}
                        min={1}
                        max={50}
                        onChange={(value: number) => setAttributes({ upcoming: value })}
                    />
                    <ToggleControl
                        label={__('Describe Recurrence', 'wfe')}
                        help={__('Describes how recurring events repeat.', 'wfe')}
                        checked={recurrence}
                        onChange={(value: boolean) => setAttributes({ recurrence: value })}
                    />
                    <ToggleControl
                        label={__('Show Status', 'wfe')}
                        help={__('Shows if an event is cancelled, postponed or rescheduled.', 'wfe')}
                        checked={status}
                        onChange={(value: boolean) => setAttributes({ status: value })}
                    />
                </PanelBody>
            </InspectorControls>

            <Preview block="wfe/dates" attributes={attributes as any} title={__('Event Dates', 'wfe')} icon="calendar" />
        </BlockWrapper>
    );
}
