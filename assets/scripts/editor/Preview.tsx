/**
 * Preview - Renders the server side preview of a block, with a placeholder if the block has no output,
 * for example if a review component is used outside of a review.
 */
const { __ } = wp.i18n;
const { Placeholder } = wp.components;
const ServerSideRender = wp.serverSideRender;

interface PreviewProps {
    block: string;
    attributes: Record<string, unknown>;
    title: string;
    icon?: string;
    empty?: string;
}

export default function Preview({ block, attributes, title, icon = 'calendar-alt', empty }: PreviewProps) {
    const EmptyResponsePlaceholder = () => (
        <Placeholder
            icon={icon}
            label={title}
            instructions={
                empty ??
                __(
                    'There is nothing to display with the current settings. Event components show the data of the current event, unless an event is selected.',
                    'wfe',
                )
            }
        />
    );

    // The block supports (spacing, alignment and classes) are already applied by the BlockWrapper in the editor
    const { style, className, align, ...previewAttributes } = attributes;

    return (
        <div className="wfe-block-preview">
            <ServerSideRender
                block={block}
                attributes={previewAttributes}
                EmptyResponsePlaceholder={EmptyResponsePlaceholder}
            />
        </div>
    );
}
