/**
 * Event Summary Block Editor
 * Attributes match Summary::get_atts()
 */
import { BlockWrapper, EventSelect, Preview } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, TextControl, ToggleControl } = wp.components;

interface SummaryAttributes {
    post_id: number;
    description: boolean;
    register: boolean;
    register_label: string;
    dates: boolean;
}

interface EditProps {
    attributes: SummaryAttributes;
    setAttributes: (attributes: Partial<SummaryAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { post_id, description, register, register_label, dates } = attributes;

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Summary Settings', 'wfe')} initialOpen={true}>
                    <EventSelect value={post_id} onChange={(value) => setAttributes({ post_id: value })} />
                    <ToggleControl
                        label={__('Show Short Description', 'wfe')}
                        checked={description}
                        onChange={(value: boolean) => setAttributes({ description: value })}
                    />
                    <ToggleControl
                        label={__('Show Registration Button', 'wfe')}
                        checked={register}
                        onChange={(value: boolean) => setAttributes({ register: value })}
                    />
                    {register && (
                        <TextControl
                            label={__('Registration Button Label', 'wfe')}
                            help={__('Leave empty to use the label of the event or the customizer.', 'wfe')}
                            value={register_label}
                            onChange={(value: string) => setAttributes({ register_label: value })}
                        />
                    )}
                    <ToggleControl
                        label={__('Show Dates', 'wfe')}
                        checked={dates}
                        onChange={(value: boolean) => setAttributes({ dates: value })}
                    />
                </PanelBody>
            </InspectorControls>

            <Preview block="wfe/summary" attributes={attributes as any} title={__('Event Summary', 'wfe')} icon="text" />
        </BlockWrapper>
    );
}
