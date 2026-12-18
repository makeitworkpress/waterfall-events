/**
 * Event Organizers Block Editor
 * Attributes match Organizers::get_atts()
 */
import { BlockWrapper, EventSelect, Preview, styleOptions } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, SelectControl, TextControl } = wp.components;

interface OrganizersAttributes {
    post_id: number;
    title: string;
    style: string;
}

interface EditProps {
    attributes: OrganizersAttributes;
    setAttributes: (attributes: Partial<OrganizersAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { post_id, title, style } = attributes;

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Organizers Settings', 'wfe')} initialOpen={true}>
                    <EventSelect value={post_id} onChange={(value) => setAttributes({ post_id: value })} />
                    <SelectControl
                        label={__('Style', 'wfe')}
                        value={style}
                        options={styleOptions()}
                        onChange={(value: string) => setAttributes({ style: value })}
                    />
                    <TextControl
                        label={__('Title', 'wfe')}
                        help={__('Leave empty to use the title from the customizer.', 'wfe')}
                        value={title}
                        onChange={(value: string) => setAttributes({ title: value })}
                    />
                </PanelBody>
            </InspectorControls>

            <Preview block="wfe/organizers" attributes={attributes as any} title={__('Event Organizers', 'wfe')} icon="groups" />
        </BlockWrapper>
    );
}
