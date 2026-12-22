<?php
/**
 * This class controls how data moves in and out from events
 * While technically not really a controller, it is named as such
 *
 * - Saves the start of the first occurrence (wfe_sort_date) and the end of the last occurrence (wfe_end_date) of events,
 *   used for filtering upcoming and past events, and the occurrences themselves (see Controllers\Occurrences), used for
 *   sorting. Existing events are migrated in batches.
 * - Synchronizes events to other sites in a multisite network, if enabled in the options.
 */
namespace Waterfall_Events\Controllers;
use Waterfall_Events\Models\Schedule as Schedule;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Events extends \Waterfall_Events\Base {

    /**
     * The version of the saved event dates. Raise it to recalculate the dates of all events.
     */
    const DATES_VERSION = 2;

    /**
     * The number of events migrated per request
     */
    const MIGRATION_BATCH = 100;

    /**
     * Meta keys that are never copied to synchronized events
     */
    const SYNC_SKIP_META = ['_edit_lock', '_edit_last', '_thumbnail_id', '_wp_old_slug', '_wp_old_date', '_encloseme', '_pingme', '_wp_trash_meta_status', '_wp_trash_meta_time', 'wfe_location_icon'];

    /**
     * Meta keys of other packages that are copied to synchronized events: the post settings of the Waterfall theme, the styles
     * generated for those settings and the page template. All meta of this plugin (wfe_) is copied as well. Other meta, such as
     * that of other plugins, is not copied. Use the wfe_sync_meta_keys filter to copy additional keys.
     */
    const SYNC_META = ['waterfall_meta', 'wpcf_singular_css_fields', '_wp_page_template'];

    /**
     * Checks if we are already syncing. Prevents infinite loops
     */
    private $syncing = false;

    /**
     * Registers our hooks. Is automatically performed upon initialization, as we extend the Base class
     */
    protected function register() {
        $this->actions = [
            ['init', 'register_meta'],
            ['wp_loaded', 'migrate_event_dates'],
            // After the meta boxes are saved, which happens on save_post with priority 10
            ['save_post', 'save_event', 15, 2],
            // Synchronized events follow their source event to the trash, and are removed when it is deleted
            ['wp_trash_post', 'trash_synced_events'],
            ['before_delete_post', 'delete_synced_events', 10, 2],
            // Informs editors about dates and times that were ignored when saving an event
            ['rest_api_init', 'register_notices_route'],
            ['admin_notices', 'show_date_notices']
        ];
    }

    /**
     * Registers our meta. The synchronisation targets are exposed in the REST API, so they are recognized by the block editor
     * and the values can be updated in JavaScript (see assets/scripts/wfe-admin.ts).
     */
    public function register_meta() {

        foreach( ['wfe_sort_date', 'wfe_end_date', 'wfe_recurring_open'] as $key ) {
            register_post_meta( 'events', $key, [
                'auth_callback'     => '__return_false', // Calculated on save, never set directly
                'show_in_rest'      => false,
                'single'            => true,
                'type'              => 'integer'
            ] );
        }

        if( ! is_multisite() || ! self::syncing_enabled() ) {
            return;
        }

        foreach( self::get_other_sites() as $site ) {
            register_post_meta( 'events', 'wfe_event_sync_target_' . $site->blog_id, [
                'auth_callback'     => function( $allowed, $meta_key, $post_id ) {
                    return current_user_can( 'edit_post', $post_id );
                },
                'sanitize_callback' => function( $value ) {
                    return $value ? (string) absint($value) : '';
                },
                'show_in_rest'      => true,
                'single'            => true,
                'type'              => 'string'
            ] );
        }

    }

    /**
     * Whether syncing events throughout a network is enabled
     *
     * @return bool
     */
    public static function syncing_enabled() {
        return is_multisite() && (bool) wf_get_data( 'options', 'events_enable_syncing' );
    }

    /**
     * Returns the other sites in the network
     *
     * @return \WP_Site[]
     */
    public static function get_other_sites() {

        if( ! is_multisite() ) {
            return [];
        }

        static $cache = [];

        $current = get_current_blog_id();

        if( isset($cache[$current]) ) {
            return $cache[$current];
        }

        $sites = get_sites( [
            'archived'      => 0,
            'deleted'       => 0,
            'number'        => (int) apply_filters( 'wfe_sync_max_sites', 100 ),
            'site__not_in'  => [$current],
            'spam'          => 0
        ] );

        // Events can only be synchronized to sites where this plugin is active, as other sites do not know events
        $cache[$current] = array_values( array_filter( is_array($sites) ? $sites : [], [__CLASS__, 'plugin_active_on_site'] ) );

        return $cache[$current];

    }

    /**
     * Whether this plugin is active on a site, either for the whole network or for the site itself
     *
     * @param \WP_Site $site The site
     * @return bool
     */
    public static function plugin_active_on_site( $site ) {

        $plugin = plugin_basename( WFE_PATH . 'waterfall-events.php' );

        if( array_key_exists($plugin, (array) get_site_option('active_sitewide_plugins', [])) ) {
            return true;
        }

        return in_array( $plugin, (array) get_blog_option($site->blog_id, 'active_plugins', []), true );

    }

    /**
     * Returns the synchronized copies of an event, as site ID => post ID, for the sites the event is synchronized to.
     * Targets of sites for which synchronisation is switched off are ignored.
     *
     * @param int $id The ID of the source event
     * @return array The copies
     */
    private function get_synced_copies( $id ) {

        $copies = [];

        foreach( self::get_other_sites() as $site ) {

            $target_id = absint( get_post_meta($id, 'wfe_event_sync_target_' . $site->blog_id, true) );

            if( $target_id && get_post_meta($id, 'wfe_event_sync_' . $site->blog_id, true) ) {
                $copies[(int) $site->blog_id] = $target_id;
            }

        }

        return $copies;

    }

    /**
     * Moves the synchronized copies of an event to the trash when the event is trashed
     *
     * @param int $id The ID of the trashed post
     */
    public function trash_synced_events( $id ) {

        if( $this->syncing || get_post_type($id) !== 'events' || ! self::syncing_enabled() ) {
            return;
        }

        $this->syncing = true;

        foreach( $this->get_synced_copies($id) as $site_id => $target_id ) {

            switch_to_blog( $site_id );

            $target = get_post( $target_id );

            if( $target && $target->post_type === 'events' && $target->post_status !== 'trash' && current_user_can('delete_post', $target_id) ) {
                wp_trash_post( $target_id );
            }

            restore_current_blog();

        }

        $this->syncing = false;

    }

    /**
     * Removes the synchronized copies of an event when the event is deleted permanently. Copies that are in the trash are
     * deleted as well, while copies that are not (anymore) are moved to the trash, so nothing is lost unexpectedly.
     *
     * @param int           $id   The ID of the deleted post
     * @param \WP_Post|null $post The deleted post
     */
    public function delete_synced_events( $id, $post = null ) {

        $post = $post instanceof \WP_Post ? $post : get_post( $id );

        if( $this->syncing || ! $post || $post->post_type !== 'events' || ! self::syncing_enabled() ) {
            return;
        }

        $this->syncing = true;

        foreach( $this->get_synced_copies($id) as $site_id => $target_id ) {

            switch_to_blog( $site_id );

            $target = get_post( $target_id );

            if( $target && $target->post_type === 'events' && current_user_can('delete_post', $target_id) ) {
                if( $target->post_status === 'trash' ) {
                    wp_delete_post( $target_id, true );
                } else {
                    wp_trash_post( $target_id );
                }
            }

            restore_current_blog();

        }

        $this->syncing = false;

    }

    /**
     * Saves the dates of an event: the start of the first and the end of the last occurrence as meta, and all occurrences
     * in the occurrences table. Events without a date get 0 as start and end, so they are still included when sorting by date.
     * Recurring events without an end are marked with wfe_recurring_open, so their occurrences are extended daily.
     *
     * @param int $id The post ID
     */
    public static function save_event_dates( $id ) {

        if( ! $id ) {
            return;
        }

        Schedule::flush( $id );

        $schedule       = Schedule::get( $id );
        $occurrences    = $schedule->get_occurrences();
        $range          = $schedule->get_range();

        foreach( ['wfe_sort_date' => $range['start'], 'wfe_end_date' => $range['end']] as $key => $value ) {
            if( get_post_meta($id, $key, true) === '' || (int) get_post_meta($id, $key, true) !== (int) $value ) {
                update_post_meta( $id, $key, (int) $value );
            }
        }

        if( $schedule->open ) {
            update_post_meta( $id, 'wfe_recurring_open', '1' );
        } else {
            delete_post_meta( $id, 'wfe_recurring_open' );
        }

        Occurrences::save( $id, $occurrences );

    }

    /**
     * Returns the problems with the dates and times of an event, which are ignored when the dates of the event are calculated
     * (see Models\Schedule).
     *
     * Invalid times may already be removed when the fields are saved, so the values that were submitted can be given as well.
     *
     * @param int   $id     The ID of the event
     * @param array $posted The submitted values of the event settings, such as $_POST
     * @return string[] The descriptions of the problems
     */
    public static function get_date_problems( $id, $posted = [] ) {

        $problems   = [];
        $timezone   = Schedule::get_event_timezone( $id );
        $invalid    = function( $value ) {
            return is_scalar($value) && trim( (string) $value ) !== '' && Schedule::normalize_time( trim((string) $value) ) === '';
        };

        if( get_post_meta($id, 'wfe_type', true) === 'multiday' ) {

            $days = isset($posted['wfe_multiday_date']) && is_array($posted['wfe_multiday_date']) ? $posted['wfe_multiday_date'] : get_post_meta( $id, 'wfe_multiday_date', true );

            foreach( is_array($days) ? array_values($days) : [] as $index => $day ) {

                if( ! is_array($day) ) {
                    continue;
                }

                $number = $index + 1;
                $filled = array_filter( array_intersect_key($day, array_flip(['title', 'starttime', 'endtime'])), function( $value ) {
                    return is_scalar($value) && trim( (string) $value ) !== '';
                } );

                if( ! Schedule::normalize_date( isset($day['date']) ? $day['date'] : '', $timezone ) ) {
                    if( $filled ) {
                        /* translators: %d: The number of the day of a multi-day event */
                        $problems[] = sprintf( __('Day %d has no valid date and has been ignored.', 'wfe'), $number );
                    }
                    continue;
                }

                foreach( ['starttime' => __('start time', 'wfe'), 'endtime' => __('end time', 'wfe')] as $key => $label ) {
                    if( isset($day[$key]) && $invalid($day[$key]) ) {
                        /* translators: 1: The number of the day, 2: start time or end time, 3: The entered time */
                        $problems[] = sprintf( __('The %2$s "%3$s" of day %1$d is not a valid time (HH:MM, 00:00 to 23:59) and has been ignored.', 'wfe'), $number, $label, (string) $day[$key] );
                    }
                }

            }

            return $problems;

        }

        $start  = Schedule::normalize_date( get_post_meta($id, 'wfe_startdate', true), $timezone );
        $end    = Schedule::normalize_date( get_post_meta($id, 'wfe_enddate', true), $timezone );

        foreach( ['wfe_starttime' => __('start time', 'wfe'), 'wfe_endtime' => __('end time', 'wfe')] as $key => $label ) {
            $value = isset($posted[$key]) && is_scalar($posted[$key]) ? $posted[$key] : get_post_meta( $id, $key, true );
            if( $invalid($value) ) {
                /* translators: 1: start time or end time, 2: The entered time */
                $problems[] = sprintf( __('The %1$s "%2$s" is not a valid time (HH:MM, 00:00 to 23:59) and has been ignored.', 'wfe'), $label, (string) $value );
            }
        }

        if( ! $start ) {
            if( $end || $problems || Schedule::normalize_time( get_post_meta($id, 'wfe_starttime', true) ) || Schedule::normalize_time( get_post_meta($id, 'wfe_endtime', true) ) ) {
                $problems[] = __('The event has no start date, so its end date and times are ignored.', 'wfe');
            }
            return $problems;
        }

        if( $end && $end < $start ) {
            $problems[] = __('The end date is before the start date and has been ignored.', 'wfe');
        }

        $recurrence = (string) get_post_meta( $id, 'wfe_recurrence', true );

        if( $recurrence && $recurrence !== 'none' && get_post_meta($id, 'wfe_recurrence_end', true) === 'until' ) {
            $until = Schedule::normalize_date( get_post_meta($id, 'wfe_recurrence_until', true), $timezone );
            if( $until && $until < $start ) {
                $problems[] = __('The date on which the repetition ends is before the start date, so the event takes place only once.', 'wfe');
            }
        }

        return $problems;

    }

    /**
     * Returns the key of the transient that holds the date notices of an event for the current user
     *
     * @param int $id The ID of the event
     * @return string
     */
    private static function notices_key( $id ) {
        return 'wfe_date_notices_' . get_current_user_id() . '_' . (int) $id;
    }

    /**
     * Stores the problems with the dates of an event for the current user, so they can be shown after saving
     *
     * @param int $id The ID of the event
     */
    public static function store_date_notices( $id ) {

        // Only the submitted times are needed, the dates are read from the saved meta
        $posted = [];

        foreach( ['wfe_starttime', 'wfe_endtime', 'wfe_multiday_date'] as $key ) {
            if( isset($_POST[$key]) ) {
                $posted[$key] = map_deep( wp_unslash($_POST[$key]), 'sanitize_text_field' );
            }
        }

        $problems = self::get_date_problems( $id, $posted );

        if( $problems ) {
            set_transient( self::notices_key($id), $problems, 10 * MINUTE_IN_SECONDS );
        } else {
            delete_transient( self::notices_key($id) );
        }

    }

    /**
     * Returns and removes the stored date notices of an event for the current user
     *
     * @param int $id The ID of the event
     * @return string[] The notices
     */
    public static function pull_date_notices( $id ) {

        $notices = get_transient( self::notices_key($id) );

        if( $notices !== false ) {
            delete_transient( self::notices_key($id) );
        }

        return is_array($notices) ? array_values( array_map('strval', $notices) ) : [];

    }

    /**
     * Registers the route from which the block editor retrieves the date notices after saving (see assets/scripts/wfe-admin.ts)
     */
    public function register_notices_route() {

        register_rest_route( 'wfe/v1', '/date-notices/(?P<id>\d+)', [
            'methods'               => \WP_REST_Server::READABLE,
            'args'                  => [
                'id' => ['validate_callback' => function( $value ) { return is_numeric($value); }]
            ],
            'permission_callback'   => function( $request ) {
                $id = (int) $request['id'];
                return get_post_type($id) === 'events' && current_user_can( 'edit_post', $id );
            },
            'callback'              => function( $request ) {
                return rest_ensure_response( ['notices' => self::pull_date_notices( (int) $request['id'] )] );
            }
        ] );

    }

    /**
     * Shows the date notices on the edit screen of the classic editor. The block editor shows them through wfe-admin.ts.
     */
    public function show_date_notices() {

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        if( ! $screen || $screen->base !== 'post' || $screen->post_type !== 'events' || $screen->is_block_editor() || ! isset($_GET['post']) ) {
            return;
        }

        $id = absint( wp_unslash($_GET['post']) );

        if( ! $id || ! current_user_can('edit_post', $id) ) {
            return;
        }

        $notices = self::pull_date_notices( $id );

        if( ! $notices ) {
            return;
        }

        echo '<div class="notice notice-warning is-dismissible"><p><strong>' . esc_html__('Some dates or times of this event have been ignored:', 'wfe') . '</strong></p><ul>';

        foreach( $notices as $notice ) {
            echo '<li>' . esc_html($notice) . '</li>';
        }

        echo '</ul></div>';

    }

    /**
     * Saves the dates and occurrences of existing events after an update, in batches of events per request.
     * A short lock prevents simultaneous requests from doing the same work.
     */
    public function migrate_event_dates() {

        global $wpdb;

        if( (int) get_option('wfe_dates_version') >= self::DATES_VERSION || ! Occurrences::is_ready() || get_transient('wfe_migrating_dates') ) {
            return;
        }

        set_transient( 'wfe_migrating_dates', 1, MINUTE_IN_SECONDS );

        // Visitors only carry a small batch, so their page loads are not slowed down much
        $batch  = is_admin() || wp_doing_cron() || ( defined('WP_CLI') && WP_CLI ) ? self::MIGRATION_BATCH : 10;
        $cursor = (int) get_option( 'wfe_dates_cursor' );
        $events = $wpdb->get_col( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'events' AND ID > %d ORDER BY ID ASC LIMIT %d",
            $cursor,
            $batch
        ) );

        foreach( $events as $id ) {
            self::save_event_dates( (int) $id );
        }

        if( count($events) < $batch ) {
            update_option( 'wfe_dates_version', self::DATES_VERSION );
            delete_option( 'wfe_dates_cursor' );
        } else {
            update_option( 'wfe_dates_cursor', (int) end($events), false );
        }

        delete_transient( 'wfe_migrating_dates' );

    }

    /**
     * Saves the dates of an event and synchronizes it to other sites
     *
     * @param int      $id   The ID of the saved post
     * @param \WP_Post $post The saved post
     */
    public function save_event( $id, $post ) {

        if( ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) || wp_is_post_revision($id) || wp_is_post_autosave($id) ) {
            return;
        }

        if( ! $post instanceof \WP_Post || $post->post_type !== 'events' ) {
            return;
        }

        // Saving the dates is required for sorting, so it also happens if posts are saved programmatically
        self::save_event_dates( $id );

        // When the event settings are saved from the edit screen, the editor is informed about dates that were ignored
        if( wfe_is_event_edit_request() && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && get_current_user_id() ) {
            self::store_date_notices( $id );
        }

        // Synchronized events are also saved, which should not synchronize them again. Trashed events are handled by trash_synced_events().
        if( $this->syncing || in_array($post->post_status, ['auto-draft', 'trash'], true) || ! self::syncing_enabled() ) {
            return;
        }

        if( ! current_user_can('edit_post', $id) ) {
            return;
        }

        $this->sync_event( $id, $post );

    }

    /**
     * Synchronizes an event to the sites for which synchronisation is enabled in the event settings.
     * Taxonomies are not synchronized.
     *
     * @param int      $id   The ID of the event
     * @param \WP_Post $post The event
     */
    private function sync_event( $id, $post ) {

        $sites = [];

        foreach( self::get_other_sites() as $site ) {
            if( get_post_meta($id, 'wfe_event_sync_' . $site->blog_id, true) ) {
                $sites[] = $site;
            }
        }

        if( ! $sites ) {
            return;
        }

        // Read all data before switching, as attachments and meta are stored per site
        $featured_image = $this->get_attachment_data( (int) get_post_thumbnail_id($id) );
        $marker_image   = $this->get_attachment_data( (int) rtrim( (string) get_post_meta($id, 'wfe_location_icon', true), ',' ) );
        $meta           = [];
        $meta_keys      = (array) apply_filters( 'wfe_sync_meta_keys', self::SYNC_META, $id );

        foreach( (array) get_post_meta($id) as $key => $values ) {
            if( in_array($key, self::SYNC_SKIP_META, true) || strpos($key, 'wfe_event_sync_') === 0 || ! isset($values[0]) ) {
                continue;
            }
            // Only our own meta and that of the theme is copied, see SYNC_META
            if( strpos($key, 'wfe_') !== 0 && ! in_array($key, $meta_keys, true) ) {
                continue;
            }
            $meta[$key] = maybe_unserialize( $values[0] );
        }

        $this->syncing = true;

        foreach( $sites as $site ) {

            $target_id = absint( get_post_meta($id, 'wfe_event_sync_target_' . $site->blog_id, true) );

            switch_to_blog( $site->blog_id );

            $synced_id = $this->sync_to_current_site( $post, $target_id, $meta, $featured_image, $marker_image );

            restore_current_blog();

            if( $synced_id && $synced_id !== $target_id ) {
                update_post_meta( $id, 'wfe_event_sync_target_' . $site->blog_id, (string) $synced_id );
            }

        }

        $this->syncing = false;

    }

    /**
     * Creates or updates the synchronized event on the current (switched) site
     *
     * @param \WP_Post   $post           The source event
     * @param int        $target_id      The ID of the synchronized event on this site, 0 to create one
     * @param array      $meta           The meta of the source event
     * @param array|bool $featured_image The data of the featured image
     * @param array|bool $marker_image   The data of the marker image
     *
     * @return int The ID of the synchronized event, or 0 if it could not be saved
     */
    private function sync_to_current_site( $post, $target_id, $meta, $featured_image, $marker_image ) {

        $target = $target_id ? get_post( $target_id ) : null;

        // A target that has been removed or is not an event is replaced by a new event
        if( ! $target || $target->post_type !== 'events' ) {
            $target_id = 0;
        }

        // The user should be able to edit events on the target site
        if( $target_id ? ! current_user_can('edit_post', $target_id) : ! current_user_can('edit_posts') ) {
            return 0;
        }

        // A copy that was trashed is restored when its source event is saved again
        if( $target_id && $target->post_status === 'trash' ) {
            wp_untrash_post( $target_id );
            delete_post_meta( $target_id, '_wp_trash_meta_status' );
            delete_post_meta( $target_id, '_wp_trash_meta_time' );
        }

        $data = [
            'post_content'  => $post->post_content,
            'post_excerpt'  => $post->post_excerpt,
            'post_password' => $post->post_password, // A copy of a password protected event is protected as well
            'post_status'   => $post->post_status,
            'post_title'    => $post->post_title,
            'post_type'     => 'events'
        ];

        // The publish date is copied, so scheduled events are also scheduled on other sites instead of being published right away.
        // The date in UTC is converted into the timezone of this site, as this runs while switched to it.
        if( $post->post_date_gmt && $post->post_date_gmt !== '0000-00-00 00:00:00' ) {
            $data['post_date_gmt']  = $post->post_date_gmt;
            $data['post_date']      = get_date_from_gmt( $post->post_date_gmt );
        }

        if( $target_id ) {
            $data['ID'] = $target_id;
        }

        // wp_insert_post expects slashed data
        $synced_id = wp_insert_post( wp_slash($data), true );

        if( is_wp_error($synced_id) || ! $synced_id ) {
            return 0;
        }

        foreach( $meta as $key => $value ) {
            if( in_array($key, ['wfe_sort_date', 'wfe_end_date', 'wfe_recurring_open'], true) ) {
                continue;
            }
            update_post_meta( $synced_id, $key, wp_slash($value) );
        }

        // The dates are calculated again, as the timezone of the site may differ
        self::save_event_dates( $synced_id );

        if( $featured_image ) {
            $featured_id = $this->upload_attachment( $featured_image );
            if( $featured_id ) {
                set_post_thumbnail( $synced_id, $featured_id );
            }
        }

        if( $marker_image ) {
            $marker_id = $this->upload_attachment( $marker_image );
            if( $marker_id ) {
                update_post_meta( $synced_id, 'wfe_location_icon', (string) $marker_id );
            }
        }

        return (int) $synced_id;

    }

    /**
     * Retrieves the attachment data that is needed to copy it to another site. Should be called on the site of the attachment.
     *
     * @param int $attachment_id The ID for the attachment
     * @return bool|array The attachment data, or false if there is no attachment
     */
    private function get_attachment_data( $attachment_id = 0 ) {

        if( ! $attachment_id ) {
            return false;
        }

        $attachment = get_post( $attachment_id );

        if( ! $attachment || $attachment->post_type !== 'attachment' ) {
            return false;
        }

        $file   = get_attached_file( $attachment_id );
        $url    = wp_get_attachment_url( $attachment_id );

        if( ! $url ) {
            return false;
        }

        return [
            'name'  => $attachment->post_name,
            'size'  => $file && file_exists($file) ? (int) filesize($file) : 0,
            'url'   => $url
        ];

    }

    /**
     * Returns the ID of an existing similar attachment on the current site, or sideloads the attachment
     *
     * @param array $attachment The attachment data, see get_attachment_data()
     * @return int The id of the attachment, or 0 if it could not be uploaded
     */
    private function upload_attachment( $attachment ) {

        $existing = get_page_by_path( $attachment['name'], OBJECT, 'attachment' );

        // If the sizes and names are similar, the file is most likely the same
        if( $existing ) {
            $file = get_attached_file( $existing->ID );
            if( $file && file_exists($file) && (int) filesize($file) === (int) $attachment['size'] ) {
                return (int) $existing->ID;
            }
        }

        if( ! function_exists('media_sideload_image') ) {
            require_once( ABSPATH . 'wp-admin/includes/media.php' );
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            require_once( ABSPATH . 'wp-admin/includes/image.php' );
        }

        $upload = media_sideload_image( $attachment['url'], 0, null, 'id' );

        return ! is_wp_error($upload) && is_numeric($upload) ? (int) $upload : 0;

    }

}
