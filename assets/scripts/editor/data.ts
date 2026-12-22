/**
 * Access to the data localized for the block editor by Blocks::localize_editor_data (window.wfeBlocks).
 */
export interface Option {
    value: string;
    label: string;
}

export interface BlocksData {
    parts: Option[];
    columns: Option[];
    gaps: Option[];
    imageSizes: Option[];
    network: boolean;
    periods: Option[];
    sorts: Option[];
}

/**
 * Returns a localized data set, or an empty list if the data is not available.
 *
 * @param key The key of the data set.
 */
export function blockData<K extends keyof BlocksData>(key: K): BlocksData[K] {
    const data = (window as unknown as { wfeBlocks?: Partial<BlocksData> }).wfeBlocks;
    return (data?.[key] ?? (key === 'network' ? false : [])) as BlocksData[K];
}

/** The options for the style of single event components. */
export function styleOptions(): Option[] {
    const { __ } = wp.i18n;
    return [
        { value: 'card', label: __('Card', 'wfe') },
        { value: 'plain', label: __('Plain', 'wfe') },
    ];
}
