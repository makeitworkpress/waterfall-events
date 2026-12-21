/**
 * Small shared helpers used across the front-end components.
 */

/**
 * Runs a callback once the document is ready, also when the script is parsed late.
 *
 * @param callback The function to execute.
 */
export function ready(callback: () => void): void {
    if (document.readyState !== 'loading') {
        callback();
        return;
    }

    document.addEventListener('DOMContentLoaded', () => callback(), { once: true });
}

/**
 * Reads the configuration of a component. The configuration is printed as JSON in the
 * `data-wfe-config` attribute. Older custom templates print a global variable instead,
 * which is used as a fallback.
 *
 * @param el         The element of the component.
 * @param legacyName The name of the legacy global variable, such as `wfeMapmy-map-id`.
 * @returns The configuration, or undefined when it is not present or invalid.
 */
export function readConfig<T>(el: HTMLElement, legacyName: string): T | undefined {
    const data = el.dataset.wfeConfig;

    if (data) {
        try {
            return JSON.parse(data) as T;
        } catch (error) {
            if (typeof wfe !== 'undefined' && wfe.debug) {
                console.error('Waterfall Events: invalid configuration', el, error);
            }
            return undefined;
        }
    }

    return (window as unknown as Record<string, T | undefined>)[legacyName];
}

/**
 * Finds the elements matching a selector within a scope, including the scope itself, which
 * have not been initialized yet. The elements are marked as initialized.
 *
 * @param selector The selector of the component.
 * @param scope    The element or document to search in.
 */
export function claimElements(selector: string, scope: ParentNode = document): HTMLElement[] {
    const elements = Array.from(scope.querySelectorAll<HTMLElement>(selector));

    if (scope instanceof HTMLElement && scope.matches(selector)) {
        elements.unshift(scope);
    }

    return elements.filter((el) => {
        if (el.dataset.wfeInitialized) {
            return false;
        }

        el.dataset.wfeInitialized = 'true';

        return true;
    });
}

/**
 * Escapes a value for use within HTML, both as text and inside quoted attributes.
 *
 * @param value The value to escape.
 */
export function escapeHtml(value: unknown): string {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

/**
 * Returns a URL that is safe to use in a link, allowing only http(s) and relative URLs.
 *
 * @param value The URL to check.
 * @returns The escaped URL, or an empty string when the URL is not allowed.
 */
export function safeUrl(value: unknown): string {
    const url = String(value ?? '').trim();

    if (!url) {
        return '';
    }

    try {
        const parsed = new URL(url, window.location.href);

        if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
            return '';
        }
    } catch {
        return '';
    }

    return escapeHtml(url);
}
