/**
 * Entry point for the Waterfall Events front-end.
 *
 * Boots the maps and calendars once the document is ready. Maps and calendars that are added
 * later, such as in the Elementor preview or as server-side rendered blocks in the block editor,
 * are initialized as well. Elements are only initialized once.
 */
import { ready } from './utils';
import { calendar } from './modules/calendar';
import { map } from './modules/map';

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
 * Watches the block editor for server-side rendered previews of our blocks.
 */
function observeBlockEditor(): void {
    const isEditor =
        document.body.classList.contains('block-editor-iframe__body') ||
        document.body.classList.contains('block-editor-page');

    if (!isEditor || typeof MutationObserver === 'undefined') {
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
}

initializeElementor();

ready(() => {
    initialize(document);
    observeBlockEditor();
});
