/**
 * Keeps the multisite event sync select fields in sync with the values that PHP wrote
 * during the save request.
 *
 * Without this, the block editor keeps posting an empty sync target after the first save,
 * which makes Controllers\Events::save_event() create a brand new event on the
 * target site on every single save.
 */

/** The `core/editor` selectors that we rely on. */
interface EditorSelectors {
    getCurrentPostId: () => number;
    getCurrentPostType: () => string;
    getEditedPostAttribute: (attribute: string) => unknown;
    isSavingPost: () => boolean;
}

/** The relevant part of a REST response for a single event. */
interface EventRestResponse {
    meta: Record<string, string>;
}

const SYNC_TARGET_PREFIX = 'wfe_event_sync_target_';

/**
 * Writes the freshly created target post IDs into their select fields, so a subsequent
 * save updates the remote event instead of creating another one.
 *
 * @param meta      The event meta as returned by the REST API.
 * @param postTitle The title to label the newly added option with.
 */
function updateSyncFields(meta: Record<string, string>, postTitle: string): void {
    Object.keys(meta)
        .filter((property) => property.startsWith(SYNC_TARGET_PREFIX))
        .forEach((property) => {
            const field = document.getElementById(property) as HTMLSelectElement | null;

            // The field is absent when the sync for this site is switched off
            if (!field) {
                return;
            }

            // Leave the field alone if it already points at a remote event
            if (field.value) {
                return;
            }

            const targetId = meta[property];

            // First add a new option to the select field, then trigger the value change
            const option = document.createElement('option');
            option.value = targetId;
            option.textContent = postTitle;
            field.insertBefore(option, field.firstChild);
            field.value = targetId;

            if (typeof jQuery !== 'undefined') {
                jQuery(`#${property}`).val(targetId).trigger('change');
            }
        });
}

/** The prefix of the identifiers of our notices in the `core/notices` store. */
const NOTICE_PREFIX = 'wfe-date-notice-';

/** The number of date notices that are currently shown. */
let shownNotices = 0;

/**
 * Shows the dates and times that were ignored when the event was saved, as warnings in the block editor.
 * The notices are stored by Controllers\Events::store_date_notices() while saving the meta boxes.
 *
 * @param postId The ID of the event.
 */
function showDateNotices(postId: number): void {
    if (!postId || !wp.apiFetch) {
        return;
    }

    wp.apiFetch({ path: `wfe/v1/date-notices/${postId}` })
        .then((response: { notices?: string[] }) => {
            const notices = wp.data.dispatch('core/notices');

            if (!notices) {
                return;
            }

            for (let i = 0; i < shownNotices; i++) {
                notices.removeNotice(NOTICE_PREFIX + i);
            }

            shownNotices = 0;

            (response.notices ?? []).forEach((notice, index) => {
                notices.createWarningNotice(notice, { id: NOTICE_PREFIX + index, isDismissible: true });
                shownNotices++;
            });
        })
        .catch((error: unknown) => console.error(error));
}

/**
 * Subscribes to the editor store and back-fills the sync fields after every save.
 */
function initializeSyncFieldUpdater(): void {
    if (typeof wp === 'undefined' || !wp.data) {
        return;
    }

    const editor = wp.data.select('core/editor') as EditorSelectors;

    if (!editor) {
        return;
    }

    let wasSaving = false;
    let wasSavingMetaBoxes = false;
    let checkedInitialNotices = false;

    wp.data.subscribe(() => {
        // Only applies to events
        if (editor.getCurrentPostType() !== 'events') {
            return;
        }

        // Notices that were stored by an earlier save, such as one that reloaded the page
        if (!checkedInitialNotices && editor.getCurrentPostId()) {
            checkedInitialNotices = true;
            showDateNotices(editor.getCurrentPostId());
        }

        // The event settings are saved in the meta boxes, after the post itself
        const editPost = wp.data.select('core/edit-post') as { isSavingMetaBoxes?: () => boolean } | undefined;
        const savingMetaBoxes = Boolean(editPost?.isSavingMetaBoxes?.());

        if (savingMetaBoxes) {
            wasSavingMetaBoxes = true;
        } else if (wasSavingMetaBoxes && !editor.isSavingPost()) {
            wasSavingMetaBoxes = false;
            showDateNotices(editor.getCurrentPostId());
        }

        if (editor.isSavingPost()) {
            wasSaving = true;
            return;
        }

        if (wasSaving) {
            const postId = editor.getCurrentPostId();
            const postTitle = String(editor.getEditedPostAttribute('title') ?? '');

            // We have to fetch our data somewhat later, because the updated meta is not immediately available.
            setTimeout(() => {
                wp.apiFetch({ path: `wp/v2/events/${postId}` })
                    .then((post: EventRestResponse) => {
                        // Nothing to update
                        if (!post.meta || Object.keys(post.meta).length === 0) {
                            return;
                        }

                        updateSyncFields(post.meta, postTitle);
                    })
                    .catch((error: unknown) => console.error(error));
            }, 1000);
        }

        wasSaving = false;
    });
}

initializeSyncFieldUpdater();
