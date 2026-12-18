/**
 * Event Price Block Editor
 * Attributes match Price::get_atts()
 */
import { BlockWrapper, EventSelect, Preview } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody } = wp.components;

interface PriceAttributes {
    post_id: number;
}

interface EditProps {
    attributes: PriceAttributes;
    setAttributes: (attributes: Partial<PriceAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Price Settings', 'wfe')} initialOpen={true}>
                    <EventSelect value={attributes.post_id} onChange={(value) => setAttributes({ post_id: value })} />
                </PanelBody>
            </InspectorControls>

            <Preview block="wfe/price" attributes={attributes as any} title={__('Event Price', 'wfe')} icon="tickets-alt" />
        </BlockWrapper>
    );
}
