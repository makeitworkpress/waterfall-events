/**
 * Entry point for the Waterfall Events front-end.
 *
 * Boots the maps and calendars once the document is ready. Maps and calendars that are added
 * later, such as in the Elementor preview or as server-side rendered blocks in the block editor,
 * are initialized as well. Elements are only initialized once.
 */
import { ready } from './utils';
import { calendar } from './components/calendar';
import { map } from './components/map';

const SELECTOR = '.wfe-map, .wfe-calendar';

/**
 * Initializes all components within a scope.
 *
 * @param scope The element or document to search in.
 */
function initialize(scope: ParentNode = document): void {
    calendar.initialize(scope);
    map.initialize(scope);
}

/**
 * Initializes widgets that Elementor renders, both on the front-end and in the editor preview.
 */
function initializeElementor(): void {
    if (typeof jQuery === 'undefined') {
        return;
    }

    jQuery(window).on('elementor/frontend/init', () => {
        if (typeof elementorFrontend === 'undefined') {
            return;
        }

        ['wfe-calendar', 'wfe-map'].forEach((widget) => {
            elementorFrontend.hooks.addAction(`frontend/element_ready/${widget}.default`, ($scope?: unknown) => {
                const element = ($scope as { 0?: HTMLElement } | undefined)?.[0];
                initialize(element instanceof HTMLElement ? element : document);
            });
        });

        // ScrollReveal only scans the page on load, so events rendered later, such as in popups, are revealed by syncing it
        elementorFrontend.hooks.addAction('frontend/element_ready/wfe-events.default', () => {
            window.sr?.sync?.();
        });
    });
}

/**
 * Runs a callback once the body of the document exists.
 *
 * Within the iframe of the block editor, our script is added to the head of the document before its body is created,
 * while the ready state of that document does not have to be "loading" anymore.
 *
 * @param callback The function to execute.
 */
function whenBody(callback: () => void): void {
    if (document.body) {
        callback();
        return;
    }

    let done = false;

    const run = (): void => {
        if (done || !document.body) {
            return;
        }

        done = true;
        observer?.disconnect();
        callback();
    };

    const observer = typeof MutationObserver !== 'undefined' ? new MutationObserver(run) : undefined;

    observer?.observe(document.documentElement, { childList: true });
    document.addEventListener('DOMContentLoaded', run, { once: true });
    window.addEventListener('load', run, { once: true });
}

/**
 * Whether the script runs within the block editor, either in the editor page itself or in its iframe. The classes of the
 * body of the iframe are only added once the editor has rendered it, so the name of the iframe is checked as well.
 */
function isBlockEditor(): boolean {
    const body = document.body;

    if (body && (body.classList.contains('block-editor-iframe__body') || body.classList.contains('block-editor-page'))) {
        return true;
    }

    if (window.name === 'editor-canvas') {
        return true;
    }

    try {
        const frame = window.frameElement as HTMLIFrameElement | null;
        return frame !== null && (frame.name === 'editor-canvas' || frame.closest('.block-editor-iframe__scale-container, .editor-canvas__iframe, .edit-post-visual-editor, .editor-visual-editor') !== null);
    } catch {
        // The parent document is not accessible, so this is not the editor
        return false;
    }
}

/**
 * Watches the block editor for server-side rendered previews of our blocks.
 */
function observeBlockEditor(): void {
    if (!document.body || !isBlockEditor() || typeof MutationObserver === 'undefined') {
        return;
    }

    let timeout: number | undefined;

    new MutationObserver((mutations) => {
        const added = mutations.some((mutation) =>
            Array.from(mutation.addedNodes).some(
                (node) => node instanceof HTMLElement && (node.matches(SELECTOR) || node.querySelector(SELECTOR) !== null),
            ),
        );

        if (!added) {
            return;
        }

        window.clearTimeout(timeout);
        timeout = window.setTimeout(() => initialize(document), 100);
    }).observe(document.body, { childList: true, subtree: true });

    // Previews that were rendered before we started observing
    initialize(document);
}

initializeElementor();

ready(() => {
    whenBody(() => {
        initialize(document);
        observeBlockEditor();
    });
});
