# Waterfall Events

Waterfall Events adds events to the [Waterfall WordPress theme](https://makeitwork.press/wordpress-themes/waterfall/). It registers an `events` post type with categories, tags, locations and organizers, and fields for dates and times, timezones, recurrence, status, attendance, price and registration. Events can be shown as a list, a Google Maps map or a FullCalendar calendar. Every component is available as a Gutenberg block and as an Elementor widget. Single events and event archives are configured in the customizer. Events are also published as schema.org data and as iCalendar files and feeds.

The plugin extends the theme and does not work on its own. It adds its post type, fields, options, assets and Elementor widgets to the configuration of the theme, which registers them through its own packages (WP Custom Fields, WP Components and others).

- **Version:** 0.1.10
- **Text domain:** `wfe`
- **License:** GPL-3.0

## Table of contents

- [Requirements](#requirements)
- [Installation and updates](#installation-and-updates)
- [Features](#features)
  - [Post type and taxonomies](#post-type-and-taxonomies)
  - [Event fields](#event-fields)
  - [Recurring events](#recurring-events)
  - [Timezones and dates](#timezones-and-dates)
  - [Single events](#single-events)
  - [Event archives](#event-archives)
  - [iCalendar files and feeds](#icalendar-files-and-feeds)
  - [Add to calendar](#add-to-calendar)
  - [Structured data](#structured-data)
  - [Multisite syncing](#multisite-syncing)
  - [Cron and stored occurrences](#cron-and-stored-occurrences)
  - [Notices for invalid dates](#notices-for-invalid-dates)
- [Gutenberg blocks](#gutenberg-blocks)
- [Block themes](#block-themes)
- [Elementor widgets](#elementor-widgets)
- [Settings](#settings)
- [Developers](#developers)
- [Development](#development)
- [Changelog](#changelog)
- [About](#about)

## Requirements

- **The Waterfall theme**, active as the theme or as the parent of a child theme. The plugin checks for the theme on `after_setup_theme`. Without it, the plugin does nothing and shows an admin notice to users who can activate plugins.
- **PHP 8.1** or higher (`Requires PHP` in the plugin header).
- **WordPress:** the plugin header sets no minimum version. The current Waterfall theme requires WordPress 6.9.
- **Optional:** a Google Maps API key for the events map, the location maps and the address search in the admin. Elementor, if you use the widgets.

## Installation and updates

1. Install and activate the Waterfall theme, or a child theme of it.
2. Upload the plugin to `wp-content/plugins/waterfall-events` and activate it. Network activation is supported.
3. To use maps, enter a Google Maps API key under **Waterfall → General → Google Maps API Key**. This is a theme option (`maps_api_key`) that all Waterfall extensions share.

Rewrite rules are flushed automatically once per site after activation and after each version update, so `/events/` URLs work without saving the permalink settings.

**Updates.** The plugin bundles [`makeitworkpress/wp-updater`](https://github.com/makeitworkpress/wp-updater) in `vendor/` and registers itself for updates from `https://github.com/makeitworkpress/waterfall-events`. The updater reads the tags of that repository through the GitHub API. When a tag that looks like a version number (an optional `v` prefix is allowed) is higher than the installed version, WordPress offers the update in the normal update screens. Update checks are cached for 12 hours by default. The plugin folder must be named `waterfall-events`.

## Features

### Post type and taxonomies

The post type and taxonomies are defined in `config/general.php`.

**Post type `events`**: hierarchical, with an archive at `/events/`, available in the REST API and the block editor. Supports title, editor, excerpt, featured image, author, comments and custom fields.

| Taxonomy | Hierarchical | URL slug |
| --- | --- | --- |
| `events_category` | yes | `events/category` |
| `events_tag` | no | `events/tag` |
| `events_location` | yes | `events/location` |
| `events_organizer` | yes | `events/organizer` |

The slugs can be translated (with the `wfe` text domain). The taxonomy archives and their feeds work next to the hierarchical post type, because the plugin moves the taxonomy rewrite rules in front of the catch-all rule of the post type. It also removes the attachment rule `events/[^/]+/([^/]+)/?$`.

### Event fields

The fields are defined in `config/meta.php` and shown in the **Event Settings** box, which has four tabs.

**General Settings**

| Meta key | Field | Notes |
| --- | --- | --- |
| `wfe_type` | select | `normal` (Regular, default) or `multiday`. |
| `wfe_description` | textarea | Short description. Used by the summary, the map info window, calendar exports and schema. Falls back to the excerpt. |
| `wfe_registration` | url | Registration link. |
| `wfe_registration_label` | text | Label of the registration button. Without it, the customizer label is used (default *Register*). |
| `wfe_multiday_date` | repeatable | Multi-day events only. Each day has a `title`, `date`, `starttime` and `endtime`. |
| `wfe_startdate` / `wfe_enddate` | datepicker | Start and end date of a regular event. |
| `wfe_starttime` / `wfe_endtime` | time | `HH:MM`. |
| `wfe_timezone` | select | The timezone of the event. Empty means the timezone of the site. |
| `wfe_status` | select | `scheduled` (default), `cancelled`, `postponed` or `rescheduled`. |
| `wfe_attendance` | select | `offline` (on location, default), `online` or `mixed`. |
| `wfe_online_url` | url | Public link to join online. Shown when attendance is not `offline`. |
| `wfe_currency` | text | Currency of this event. Falls back to the global currency in the options. |
| `wfe_cost` | number | Price. A price of `0` is shown as *Free* (filter `wfe_free_price_label`). An empty price shows nothing. |
| `wfe_website` | url | External website of the event. |

There is no separate all-day field. An event (or a day of a multi-day event) without times counts as all-day. An event without an end time lasts until the end of its end date. An end time earlier than the start time on the same date means that the event ends the next day.

**Recurrence**: see [Recurring events](#recurring-events).

**Custom Location**

| Meta key | Field | Notes |
| --- | --- | --- |
| `wfe_location` | location | Address with `street`, `number`, `postal_code`, `city`, `country`, `lat` and `lng`. Use it instead of a location term. |
| `wfe_location_icon` | media | Custom map marker for this event. |

**Advanced**

| Meta key | Field | Notes |
| --- | --- | --- |
| `wfe_disable_components` | switch | Turns off the automatic output of the event components on this single event, so you can build the page yourself, for example with blocks. |
| `wfe_event_sync_{blog_id}` / `wfe_event_sync_target_{blog_id}` | switch / select | Multisite syncing, see [Multisite syncing](#multisite-syncing). |

**Term fields**

- `events_organizer` → `wfe_organizer_meta` with `email`, `phone` and `website`.
- `events_location` → `wfe_location_meta` with a `location` address field, `email`, `phone`, `website` and `location_icon` (custom map marker).

The Locations component uses the custom location of the event if any of its fields is filled, and the assigned location terms otherwise. The events map uses the custom location if it has coordinates, and the location terms otherwise. Locations without coordinates are listed but get no map marker.

**Calculated meta.** When an event is saved (on `save_post`, priority 15, after the fields), the plugin also saves:

| Meta key | Notes |
| --- | --- |
| `wfe_sort_date` | Start of the first occurrence (UTC timestamp), `0` without dates. |
| `wfe_end_date` | End of the last occurrence (UTC timestamp). Used to filter upcoming and past events. |
| `wfe_recurring_open` | `1` for recurring events without an end. |

These keys are protected: they are not available in the REST API and cannot be set directly. Events saved with older versions are migrated in batches on `wp_loaded`: 100 per request in the admin, cron and WP-CLI, and 10 on other requests. Progress is stored in the `wfe_dates_version` and `wfe_dates_cursor` options.

### Recurring events

Regular events can repeat. Multi-day events cannot.

| Meta key | Notes |
| --- | --- |
| `wfe_recurrence` | `none` (default), `daily`, `weekly`, `monthly` or `yearly`. |
| `wfe_recurrence_interval` | Repeat every 1 to 99 days, weeks, months or years. |
| `wfe_recurrence_weekdays` | Weekly only: `MO` to `SU`. Defaults to the weekday of the start date. |
| `wfe_recurrence_monthly` | Monthly only: the same day of the month (`day`, default), the same weekday position such as the second Tuesday (`weekday`), or the last such weekday of the month (`last`). |
| `wfe_recurrence_end` | `never` (default), `until` a date (`wfe_recurrence_until`) or `count` (`wfe_recurrence_count`, 1 to 999). |
| `wfe_recurrence_exceptions` | Skipped dates, such as holidays. |

The start date and times of the event are those of the first occurrence. The rules follow RFC 5545, so they can be exported as an `RRULE`. Months without the day (such as the 31st) and 29 February in other years are skipped, and the count includes skipped dates.

`Models\Schedule` calculates all occurrences in the timezone of the event, so a time such as 19:30 stays the same across daylight saving time changes. Occurrences are calculated up to two years ahead (filter `wfe_recurrence_horizon`), with a maximum of 1000 per event (filter `wfe_max_occurrences`).

- Single events show the next occurrence, or the next few (customizer setting), and a description such as *Every 2 weeks on Sunday*.
- Calendars show every occurrence from one year ago (filter `wfe_calendar_recurring_lookback`) up to the horizon.
- Lists, maps and summaries show the next occurrence.

### Timezones and dates

Each event uses the timezone of the site unless `wfe_timezone` is set. Dates and times are shown in the timezone of the event. Events with their own timezone also show its abbreviation, such as EST. Schema data, calendar files and add-to-calendar links include the timezone.

The datepicker of the theme saves a date as the timestamp of midnight in the browser of the editor. `Schedule::normalize_date()` converts this back to the calendar date: a timestamp that is midnight in the timezone of the site or the event gives that date, and any other timestamp is rounded to the nearest midnight UTC. This gives the right date for editors between UTC−12 and UTC+12. Dates saved as `Y-m-d` are used as they are.

Date and time formats come from the plugin options and fall back to the formats of the site.

### Single events

On single events, the content atom of WP Components (used by the theme) fires `components_content_before` and `components_content_after` around the content. The plugin shows its components there, as set in **Customizer → Layout → Events**. Each of these components can be placed before the content, after it, or hidden:

| Component | Default position | Shows |
| --- | --- | --- |
| Summary | before | Short description, registration button and dates. |
| Dates | hidden | Status, dates and times, the upcoming dates and the recurrence description of recurring events, and the timezone abbreviation. |
| Price | hidden | Currency and amount, or *Free*. |
| Details | after | Dates, attendance and online link, price, categories, tags, website, registration button and add-to-calendar links. |
| Organizers | after | Organizer terms with email, phone and website. |
| Locations | after | Addresses, contact details and a map. |
| Add to Calendar | hidden | Links to Google Calendar, Outlook.com and the `.ics` file. |

Components are only shown for the event that is being viewed, and not for events nested in the page, such as related events. They are not shown when `wfe_disable_components` is set. An event without content still shows its components.

Event components show nothing for password protected events until the password has been entered. Blocks and widgets only show events that the visitor may read.

### Event archives

The settings in **Customizer → Layout → Events Archives** apply to the events archive and to the archives of the four event taxonomies:

- **Display:** the default archive of the theme, an events list with event details, a map or a calendar. A map or calendar can show the list of events below it.
- **Sorting:** default sorting of the theme, by event date (next occurrence first, or latest first), by publication date or by title. A sorting set in the URL takes precedence.
- **Period:** all, upcoming and ongoing, or past events.
- **Subscribe link:** a `webcal://` link and a download link for the iCalendar feed of the archive.
- **Events list:** show the dates, location, price, categories, tags and registration button of each event. The list uses the archive settings of the theme, such as columns and image size.
- **Map:** center, zoom, fit to markers, clustering and grid size, country/category/tag filters, height and custom JSON styles (for example from Snazzy Maps).
- **Calendar:** initial view (month, week, day or list), language, and the source of events (this site or the whole network, if enabled in the options).

On taxonomy archives, the map and calendar only show the events of that term. The map filters work in the browser on the markers that have been loaded. Maps and calendars load up to 1000 events (filters `wfe_map_max_events` and `wfe_calendar_max_events`).

When an Elementor Pro theme builder template is assigned to single events or event archives, the matching customizer settings are hidden, because the template replaces the output of the plugin.

### iCalendar files and feeds

`Controllers\Ical` serves iCalendar files when the `wfe-ical` query argument is present:

| URL | Result |
| --- | --- |
| `/events/my-event/?wfe-ical=1` | Downloads the event as `{slug}.ics`. |
| `/events/?wfe-ical=1` | Feed of all events. |
| `/events/category/{term}/?wfe-ical=1` (also tag, location and organizer) | Feed of the events of that term, including child terms. |
| `/?wfe-ical=feed` | Feed of all events, served on the front page or blog page. Used when the post type has no archive link. |

- Feeds contain published events without a password that have not ended or ended less than a month ago, with a maximum of 500 (filters `wfe_ical_max_events` and `wfe_ical_feed_args`). Feeds are served inline, so calendar applications can subscribe to them.
- Events are exported in their own timezone with a `VTIMEZONE` component. Recurring events are exported as one series with `RRULE` and `EXDATE`. Each day of a multi-day event is a separate event. The status, location and URL are included.
- Feeds are cached in transients for an hour (filter `wfe_ical_cache_time`). The cache is cleared when an event is saved or deleted, or when an event term is assigned, edited or deleted. The cache key also contains the date and the locale.
- Password protected single events are not exported.
- **Maintenance mode:** when the maintenance or coming soon mode of Elementor applies to the visitor, no iCalendar file is served and the request continues to the maintenance page. The plugin follows the exclusion settings of Elementor (logged-in users or selected roles). Change the result with the `wfe_ical_maintenance_mode` filter.
- `wfe_get_ical_url( $id, $term )` returns these URLs.

### Add to calendar

The Add to Calendar component links to:

- **Google Calendar**, with the recurrence rule for recurring events;
- **Outlook.com** and, if enabled, **Office 365**, with the next occurrence;
- the **`.ics` download** ("Apple Calendar or other").

The links are hidden for cancelled events and for events without upcoming dates. Use them as a single event component, inside Details, as the `wfe/add-to-calendar` block or as the **Add to Calendar** Elementor widget.

### Structured data

`Views\Schema` adds a schema.org [Event](https://schema.org/Event) as JSON-LD to single events. The event is added to the JSON-LD graph of the Waterfall theme (see the Structured data section of WP Components), as the `mainEntity` of the webpage. Without that graph, it is printed as a separate script in the footer. Lists of events are described as a list (`ItemList`) of the events; no microdata is used. It contains the name, description, URL, image, the start and end of the next (or last) occurrence, `eventStatus`, `eventAttendanceMode`, a `Place` with address and coordinates and/or a `VirtualLocation`, an `Offer` with the price, and the organizers. Recurring events also get an `eventSchedule`.

There is no output for password protected events, for events without dates, or when structured data is disabled for the `events` post type in the theme options. Change or remove the data with the `wfe_event_schema` filter, for example when an SEO plugin already adds event markup. Currency symbols are converted to ISO 4217 codes through `wfe_currency_symbols`.

### Multisite syncing

A super admin can enable **Enable Multisite Events Syncing** in the event options. The **Advanced** tab of an event then shows, for every other site in the network, a switch to sync the event and a select for the target event on that site.

- **Sites:** other sites in the network that are not archived, deleted or spam, and where the plugin is active (on the network or on that site). Up to 100 sites (filter `wfe_sync_max_sites`).
- **Target event:** leave the select empty to create a new event on the first save. The ID of the new event is saved as the target, so later saves update it. A target that no longer exists is replaced by a new event. The select lists up to 500 events (filter `wfe_sync_max_events`): published events, and other events only if the current user can read them.
- **What is synced:** the title, content, excerpt and status; all `wfe_*` meta of the plugin except the sync settings and the calculated dates, which are calculated again on the target site; the theme meta `waterfall_meta`, `wpcf_singular_css_fields` and `_wp_page_template` (extend with `wfe_sync_meta_keys`); and the featured image and custom map marker. Images are sideloaded to the target site, or an existing attachment with the same name and file size is reused.
- **What is not synced:** taxonomy terms and the meta of other plugins. Syncing is one-way.
- **Permissions:** the current user must be able to edit the target event, or create events on the target site.
- **Trash and delete:** when the source event is trashed, its copies are trashed. When it is deleted permanently, copies that are in the trash are deleted, and other copies are moved to the trash. A trashed copy is restored when its source event is saved again.

The sync fields only load on the edit screens of events, because they switch to every site. The target fields are available in the REST API, so the block editor can fill in the new target IDs after the first save (`assets/scripts/wfe-admin.ts`).

A second network option, **Enable Multisite Events Calendar**, lets calendars load events from all public sites in the network (up to 100 sites, filter `wfe_calendar_max_sites`). Both network options are kept when an administrator who is not a super admin saves the theme options (filter `wfe_network_option_keys`).

### Cron and stored occurrences

The occurrences of all events are stored in a table per site, `{$wpdb->prefix}wfe_occurrences` (`event_id`, `start_utc`, `end_utc`, `all_day`). The table is updated when an event is saved and is used to sort events by their next occurrence. Filtering on upcoming and past events uses the `wfe_sort_date` and `wfe_end_date` meta.

The daily cron event `wfe_daily` updates the occurrences of recurring events without an end, because their horizon moves with time. It processes 500 events per run (filter `wfe_extend_max_events`), the series with the earliest last occurrence first. The event is scheduled on `init` and removed when the plugin is deactivated, for every site on network deactivation. On sites without traffic or a working WP-Cron, open series are not extended.

### Notices for invalid dates

After an event is saved on its edit screen, the plugin checks the dates and times that it had to ignore:

- times that are not valid `HH:MM` (00:00 to 23:59);
- an end date before the start date;
- an end date or times without a start date;
- a recurrence end date before the start date;
- days of a multi-day event without a valid date.

The notices are stored for the current user for 10 minutes. The classic editor shows them as an admin notice. The block editor gets them from the REST route [`wfe/v1/date-notices/{id}`](#rest-route) and shows them as warnings.

## Gutenberg blocks

All components are server-rendered blocks in the **Waterfall Events** category, registered by `Views\Blocks`. The block attributes come from `Component::get_atts()` and are sanitized on render, because contributors can edit them. Blocks support wide and full alignment and the styles of the block editor (see [Styles of blocks](#styles-of-blocks)). Event blocks show the current event unless another event is selected. Empty text attributes use the customizer setting.

| Block | Purpose | Main attributes |
| --- | --- | --- |
| `wfe/add-to-calendar` | Links to add an event to a calendar. | `post_id`, `label`, `google` (true), `outlook` (true), `office365` (false), `ical` (true) |
| `wfe/calendar` | Events in a calendar. | `display` (`month`, `week`, `day`, `list`), `locale`, `source` (`local`, `network`), `categories`, `tags` |
| `wfe/dates` | Dates and times of an event. | `post_id`, `separator`, `summarize`, `upcoming` (1 to 50, default 1), `recurrence`, `status` |
| `wfe/details` | Event details. | `post_id`, `title`, `titles`, `display_style` (`card`, `plain`), `dates`, `price`, `categories`, `tags`, `website`, `register`, `register_label`, `attendance`, `calendar`, `upcoming` |
| `wfe/events` | Events in a list or grid. | `inherit` (use the main query on event archives, default false), `view` (`list`, `grid`), `columns`, `gap`, `number` (1 to 100, default 10), `sort`, `period`, `filter_categories`, `filter_tags`, `pagination`, `none` (text when no events are found), `excerpt`, `location`, `date`, `price`, `categories`, `tags`, `register`, `title_tag`, `image_size`, `image_float`, `image_enlarge`, `appear`, `height` |
| `wfe/locations` | Locations of an event with a map. | `post_id`, `title`, `display_style`, `map`, `zoom` (1 to 20, default 12) |
| `wfe/map` | Events on a map. | `lat`, `lng`, `zoom`, `fit`, `cluster`, `clustersize`, `filter_country`, `filter_categories`, `filter_tags`, `country_label`, `categories_label`, `tags_label`, `categories`, `tags`, `period`, `height`, `styles` (JSON) |
| `wfe/organizers` | Organizers of an event. | `post_id`, `title`, `display_style` |
| `wfe/price` | Price of an event. | `post_id` |
| `wfe/summary` | Description, registration button and dates. | `post_id`, `description`, `register`, `register_label`, `dates` |

`source: network` only works when the network calendar option is enabled. The block editor shows a preview through `ServerSideRender`, including maps and calendars.

### Styles of blocks

Blocks have the styles of the block editor: text, background and link colors (with the palette and gradients of the theme), a background image, typography, margin, padding and borders. Set them for a single block under Styles in the block settings, or for all blocks of a type under Styles, Blocks in the site editor.

Under *Part Styles*, every block has styles for its parts, such as the title, text, price or button of the items in a list. Each part opens a popover with the styles it supports: text color, background (a color or gradient), typography (font, size, appearance, line height, letter spacing, letter case and decoration), border color and radius, and padding. The colors, gradients, fonts and font sizes are those of the theme. Hover and active states, such as buttons on hover, are parts of their own.

| Block | Parts |
| --- | --- |
| `wfe/add-to-calendar` | Add to Calendar Button, Add to Calendar Button on Hover, Add to Calendar Links Box, Add to Calendar Links, Add to Calendar Links on Hover, Icons |
| `wfe/calendar` | Calendar, Title, Buttons, Buttons on Hover, Active Buttons, Weekdays, Weekday Names, Days, Day Numbers, Days of Other Months, Day Numbers of Other Months, Today, Day Number of Today, Events, Event Titles, Event Times, More Events Links, List Day Headers, List Events on Hover, Times in Week and Day Views, Current Time Line |
| `wfe/dates` | Dates, Days, Times, Date Titles, Recurrence and Timezone, Status, Icons |
| `wfe/details` | Card, Title, Item Titles, Links, Links on Hover, Items, Categories and Tags, Dates, Days, Times, Date Titles, Recurrence and Timezone, Status, Price, Price Currency, Icons, Registration Button, Registration Button on Hover, Add to Calendar Button, Add to Calendar Button on Hover, Add to Calendar Links Box, Add to Calendar Links, Add to Calendar Links on Hover |
| `wfe/events` | Items, Images, Titles, Titles on Hover, Text, Buttons, Buttons on Hover, Pagination, Current Page, Locations, Categories and Tags, Dates, Days, Times, Date Titles, Recurrence and Timezone, Status, Price, Price Currency, Icons, Registration Button, Registration Button on Hover |
| `wfe/locations` | Card, Title, Item Titles, Links, Links on Hover, Locations, Addresses, Contact Details, Icons, Map |
| `wfe/map` | Filters, Map, Popup, Popup Titles, Popup Description, Popup Details, Status, Icons, Registration Button, Registration Button on Hover |
| `wfe/organizers` | Card, Title, Item Titles, Links, Links on Hover, Organizers, Contact Details, Icons |
| `wfe/price` | Price, Currency, Value |
| `wfe/summary` | Summary, Description, Dates, Days, Times, Date Titles, Recurrence and Timezone, Status, Icons, Registration Button, Registration Button on Hover |

The calendar uses the css custom properties of FullCalendar where it has them, such as for the colors of buttons, events, today and the grid lines, and css for the other styles. The text color of the block also applies to the title, weekdays and day numbers of the calendar. The parts of a block are defined by `Component::get_parts()`, with a css selector and the styles they support. The styles are stored in the `styles` attribute of the block, as `part => [style => value]`, and the Part Styles of WP Components (part of the Waterfall theme, version 4.0 and higher) turn them into css for a class that is unique for these styles (`wpc-parts-{hash}`). This css is printed in the head of block themes or in the footer of other themes, and included in the previews of the block editor. Values are validated: colors and gradients have a strict format, and other values are checked with `safecss_filter_attr()`.

The `style` attribute of blocks holds the block supports of WordPress, so the card or plain style of the details, organizers and locations is the `display_style` attribute in blocks (`Component::BLOCK_ALIASES`). Blocks saved with a `style` such as `plain` keep working, and are converted when they are edited. Elementor widgets still use `style`.

## Block themes

When Waterfall runs as a block theme (Block Theme under the theme settings, General), the plugin adds block templates for events. They follow the default lay-out of events in the classic theme, and can be changed in the site editor, under Appearance, Editor, Templates.

| Template | Used for | Contents |
| --- | --- | --- |
| Single Event (`single-events`) | Single events | Title and featured image, then the summary, the content, the details, the organizers and the locations. |
| Events Archive (`archive-events`) | The event archive | The archive title and the events of the archive (`wfe/events` with `inherit`), in a grid with pagination. |
| Event Category, Tag, Location and Organizer Archive (`taxonomy-events_category`, `taxonomy-events_tag`, `taxonomy-events_location`, `taxonomy-events_organizer`) | The event taxonomies | As the events archive. |

The templates are in `templates/blocks/` and are registered with `register_block_template()`. Templates of the theme or a child theme with the same name take precedence, and changes made in the site editor are saved by WordPress.

- **Components:** within block themes, the components of single events are not added around the content, as the Single Event template contains their blocks. Add, remove or move the blocks, such as Dates, Price or Add to Calendar, to change them.
- **Customizer:** block themes don't use the customizer, so the plugin does not add its customizer settings there, and the saved settings are not applied. The plugin uses the defaults of the settings instead, such as for the sorting and period of archives. The saved settings are kept, and apply again when the classic theme is used. A map or calendar can be added to the archive templates with the Map and Calendar blocks.

## Elementor widgets

All widgets are in the **Waterfall** widget category and extend `Views\Elementor\Widget`, which turns widget settings into component attributes.

| Widget | Name |
| --- | --- |
| Events List | `wfe-events` |
| Events Calendar | `wfe-calendar` |
| Events Map | `wfe-map` |
| Event Summary | `wfe-summary` |
| Event Dates | `wfe-dates` |
| Event Details | `wfe-details` |
| Event Price | `wfe-price` |
| Event Organizers | `wfe-organizers` |
| Event Locations | `wfe-locations` |
| Add to Calendar | `wfe-add-to-calendar` |

The list, map and calendar widgets can be limited to categories and tags. The list and map widgets can also be limited to a period. All widgets have content and style controls. Settings of widgets saved with earlier versions keep working. In the Elementor editor, the appear animation of the events list is turned off, and an empty widget shows a placeholder.

## Settings

**Waterfall → Event Settings** (theme options page, option `waterfall_options`):

| Setting | Description |
| --- | --- |
| Global Currency for Events (`events_currency`) | Currency for events that do not have their own. |
| Cluster Icons Custom Path (`events_cluster_icon_path`) | URL of a folder with custom cluster icons named `m1.png` to `m5.png`. Defaults to the icons in `assets/img/`. |
| Date Format for Events (`events_date_format`) | Such as `j F Y`. Empty uses the date format of the site. |
| Time Format for Events (`events_time_format`) | Such as `H:i`. Empty uses the time format of the site. |
| Enable Multisite Events Syncing (`events_enable_syncing`) | Multisite, super admins only. See [Multisite syncing](#multisite-syncing). |
| Enable Multisite Events Calendar (`events_calendar_multisite_source`) | Multisite, super admins only. Lets calendars load events from all sites. |

The Google Maps API key is under **Waterfall → General**.

**Customizer** (`config/customizer.php`). The events sections appear when `events` is one of the *Customizer Post Types* in the theme options, which is the default.

- **Layout → Events:** position of each component, style of Details, Organizers and Locations (card or plain), registration button label, the elements of the summary and details, date separator, summarizing multi-day events, the number of upcoming dates of recurring events, the recurrence description, the add-to-calendar label, the titles of details, organizers and locations, and the locations map and its zoom level.
- **Layout → Events Archives:** see [Event archives](#event-archives).
- **Colors → Events Colors:** card background and border, organizer and location background, component and detail titles, icons, registration button, status label, price, and calendar events, buttons and current day.
- **Typography → Events:** summary description, component titles, detail/organizer/location titles, dates and price.

All defaults are defined in `wfe_get_layout_defaults()` (filter `wfe_layout_defaults`), which the customizer and the front-end both use.

## Developers

### Filters

| Filter | Parameters | Description |
| --- | --- | --- |
| `wfe_language_path` | `$path` | Path for `load_plugin_textdomain()`. |
| `waterfall_events_configurations` | `$configurations` | The configuration passed to the theme. Only the keys `register`, `options`, `enqueue` and `elementor` are used. |
| `wfe_layout_defaults` | `$defaults` | Defaults of all customizer settings. |
| `wfe_block_templates` | `$templates` | The block templates for block themes, as `slug => ['file', 'title', 'description']`. The file is the name of a template in `templates/blocks/`. |
| `wfe_components_template_{name}` | `$path` | Absolute path of a component template. |
| `wfe_components_props_{name}` | `$props`, `$params` | Variables passed to a component template. |
| `wfe_single_components` | `$components`, `$position` | Components rendered on single events, in order. |
| `wfe_single_component_params` | `$params`, `$component` | Parameters of a component on single events. |
| `wfe_archive_map_params` | `$params` | Parameters of the map on archives. |
| `wfe_archive_calendar_params` | `$params` | Parameters of the calendar on archives. |
| `wfe_block_settings` | `$settings`, `$name` | Settings of a block before `register_block_type()`. |
| `wfe_map_query_args` / `wfe_calendar_query_args` | `$args`, `$params` | Query arguments for the events of a map or calendar. |
| `wfe_map_max_events` / `wfe_calendar_max_events` | `$number` | Maximum events on a map or calendar. Default 1000. |
| `wfe_calendar_max_sites` | `$number` | Maximum sites for the network calendar. Default 100. |
| `wfe_calendar_recurring_lookback` | `$seconds` | How far back calendars show occurrences of recurring events. Default one year. |
| `wfe_recurrence_horizon` | `$seconds`, `$event_id` | How far ahead occurrences are calculated. Default two years. |
| `wfe_max_occurrences` | `$number`, `$event_id` | Maximum occurrences per event. Default 1000. |
| `wfe_recurrence_description` | `$description`, `$schedule` | Text that describes how an event repeats. |
| `wfe_extend_max_events` | `$number` | Open series processed per `wfe_daily` run. Default 500. |
| `wfe_event_schema` | `$schema`, `$event_id` | Schema of a single event. Return an empty value to disable it. |
| `wfe_currency_symbols` | `$symbols` | Currency symbols mapped to ISO 4217 codes for the schema. |
| `wfe_free_price_label` | `$label`, `$event_id` | Label for a price of 0. Default *Free*. |
| `wfe_ical_max_events` | `$number` | Maximum events in a feed. Default 500. |
| `wfe_ical_feed_args` | `$args`, `$term` | Query arguments of a feed. `$term` is `null` for the feed of all events. |
| `wfe_ical_cache_time` | `$seconds` | Cache lifetime of feeds. Default one hour. |
| `wfe_ical_maintenance_mode` | `$active` | Whether iCalendar files are withheld because Elementor's maintenance mode applies to the visitor. |
| `wfe_sync_max_sites` | `$number` | Maximum sites in the sync settings. Default 100. |
| `wfe_sync_max_events` | `$number` | Maximum events in the target select. Default 500. |
| `wfe_sync_meta_keys` | `$keys`, `$event_id` | Meta keys besides `wfe_*` that are copied to synced events. |
| `wfe_network_option_keys` | `$keys` | Network options kept when a user who is not a super admin saves the theme options. |

`{name}` is the lowercase class name of the component: `add_to_calendar`, `calendar`, `dates`, `details`, `events`, `locations`, `map`, `organizers`, `price` or `summary`.

### Actions

| Action | Parameters | Description |
| --- | --- | --- |
| `wfe_archive_display` | `$molecule` | Renders the map or calendar that replaces the posts of an archive. |
| `wfe_daily` | | Daily cron event that extends recurring events without an end. |

### REST route

`GET /wp-json/wfe/v1/date-notices/{id}` returns `{ "notices": [ ... ] }` with the date notices of the last save of event `{id}` by the current user, and then deletes them. The user must be able to edit the event.

### Utility functions

Defined in `functions/utilities.php`:

| Function | Returns |
| --- | --- |
| `wfe_get_data( $type, $keys )` | Theme data (`options`, `layout` or `customizer`). Uses `wf_get_data()` of the theme if available. |
| `wfe_get_layout( $key )` | Customizer layout values including the plugin defaults. |
| `wfe_get_layout_defaults( $key )` | Defaults of the customizer settings. |
| `wfe_get_taxonomies()` | The four event taxonomies. |
| `wfe_get_date_format()` / `wfe_get_time_format()` | Date and time format for events. |
| `wfe_get_event_timestamps( $id )` | `['start' => …, 'end' => …]`: start of the first and end of the last occurrence, as UTC timestamps. |
| `wfe_get_event_status( $id )` / `wfe_get_status_options()` | Status of an event, and all statuses. |
| `wfe_get_event_attendance( $id )` / `wfe_get_attendance_options()` | Attendance mode of an event, and all modes. |
| `wfe_get_event_locations( $id )` | Locations of an event: its custom location, or its location terms. |
| `wfe_get_event_description( $id )` | Short description without HTML, falling back to the excerpt. |
| `wfe_get_ical_url( $id, $term )` | URL of the iCalendar file of an event, or of the feed of all events or a term. |
| `wfe_get_sort_options()` / `wfe_get_period_options()` | Sorting and period options. |

Other helpers: `wfe_add_sort_query_args( $args, $sort )` and `wfe_add_period_query_args( $args, $period )` add sorting and period filtering to `WP_Query` arguments. Sorting by event date uses the occurrences table: you can also add `'wfe_event_order' => 'ASC'` (or `'DESC'`) to a query yourself. `wfe_format_time()`, `wfe_format_location_line()`, `wfe_parse_id_list()`, `wfe_network_source_enabled()`, `wfe_is_event_edit_request()` and `wfe_json()` are used internally.

### Components and template overrides

Everything is rendered by classes in `Waterfall_Events\Views\Components`, which extend `Component`:

```php
use Waterfall_Events\Views\Components as Components;

// From untrusted attributes, as blocks and widgets do: sanitized first
echo Components\Dates::render_attributes( ['post_id' => get_the_ID(), 'separator' => '–'] );

// From parameters, returning the markup
$summary = new Components\Summary( ['post_id' => get_the_ID()] );
$markup  = $summary->render( false );
```

Templates are in `templates/components/{name}.php`. The plugin does **not** look for templates in the theme. Override a template with a filter:

```php
add_filter( 'wfe_components_template_dates', function( $path ) {
    return get_stylesheet_directory() . '/waterfall-events/dates.php';
} );

add_filter( 'wfe_components_props_dates', function( $props, $params ) {
    $props['separator'] = 'until';
    return $props;
}, 10, 2 );
```

### Stored data

- Options: `wfe_rewrite_version`, `wfe_dates_version`, `wfe_dates_cursor`, `wfe_db_version` and `wfe_ical_cache_version`.
- The table `{$wpdb->prefix}wfe_occurrences` for each site.
- Transients for feeds (`wfe_ical_*`) and date notices (`wfe_date_notices_*`).

The plugin has no uninstall routine, so this data stays when the plugin is deleted.

### Constants

- `WFE_VERSION`: read from the `Version` header of `waterfall-events.php`.
- `WFE_PATH`: plugin directory path.
- `WFE_URI`: plugin directory URL.

## Development

The front-end is written in TypeScript and LESS and bundled with [esbuild](https://esbuild.github.io/) (`esbuild.mjs`).

```sh
npm install
npm run build        # minified, without source maps
npm run watch        # rebuilds on change, unminified with source maps
npm run type-check   # tsc --noEmit (esbuild does not type-check)
```

The tests cover the dates of repeating events and the copies of events in a multisite network. They run against a local WordPress installation with Waterfall and this plugin active, and remove the data they create:

```sh
php tests/run.php /path/to/wp-load.php example.local   # the host of the (main) site, required for a multisite
```

| Source | Output |
| --- | --- |
| `assets/scripts/waterfall-events.ts` | `assets/js/waterfall-events.min.js` |
| `assets/scripts/wfe-admin.ts` | `assets/js/wfe-admin.min.js` |
| `assets/less/waterfall-events.less` | `assets/css/waterfall-events.min.css` |
| `assets/scripts/blocks/{name}/edit.tsx` | `assets/js/blocks/wfe-{name}-edit.min.js` |

Block scripts are built from a generated entry that registers each block as `wfe/{name}`. JSX compiles to `wp.element.createElement`, and WordPress packages are used through the `wp` global. The build output is committed, so the plugin works without a build step. When you change `Views\Components\Map::get_config()` or the configuration in `Views\Components\Calendar`, update `assets/scripts/types.ts` too.

PHP dependencies (only `makeitworkpress/wp-updater`) are installed with `composer install` and committed in `vendor/`. They are loaded by the plugin's own autoloader, not by Composer's.

### Folder structure

```
waterfall-events.php        Plugin header, autoloader, constants, activation and deactivation hooks
functions/utilities.php     Helper functions (wfe_*)
classes/
  class-plugin.php          Boots the plugin, checks for the theme, adds the configurations (after_setup_theme, priority 5)
  class-base.php            Base class that registers actions and filters
  controllers/              Event dates and multisite syncing, the occurrences table and cron, iCalendar files
  models/                   Schedule (dates, recurrence, timezones) and the iCalendar builder
  views/                    Single events, archives, schema, blocks
    components/             The components
    elementor/              The Elementor widgets
config/                     Post type, fields, options and customizer configurations for the theme
languages/                  Translation template (wfe.pot)
templates/blocks/           Block templates for block themes
templates/components/       Component templates
templates/archive/          Wrapper for the map or calendar on archives
assets/
  scripts/                  TypeScript sources: front-end, block editor, blocks
  less/                     LESS sources
  js/, css/                 Build output
  vendor/                   FullCalendar and MarkerClusterer
  img/                      Default cluster icons
vendor/                     Composer dependencies
```

## Changelog

**0.1.10**

- Blocks support colors with gradients, a background image, typography and borders, and styles for each of their parts, such as the title, text, location, price and button of the items in a list, or the toolbar, buttons, days and events of the calendar (*Part Styles*), with colors, typography, borders and padding. The style attribute of the details, organizers and locations blocks is renamed to `display_style`, as `style` holds the block supports; saved blocks keep working.
- Part Styles use those of WP Components (Waterfall 4.0 and higher), and their css classes are `wpc-parts-{hash}`. The calendar, map and iCalendar feeds load the data of all events in a few queries, instead of several queries per event.
- Synchronized copies of events keep the password of the event, and scheduled events stay scheduled on the other sites.
- The event is added to the JSON-LD graph of the theme, as the main entity of the webpage. Lists of events no longer pass microdata attributes, as WP Components and the theme use JSON-LD.
- Block templates for single events and the event archives in block themes, such as Waterfall with its block theme enabled. See [Block themes](#block-themes). The `wfe/events` block and the events component support `inherit`, which displays the events of the main query on event archives. Adds the `wfe_block_templates` filter.
- Gutenberg blocks and Elementor widgets for all components, including the new Add to Calendar component.
- Customizer settings for single events (position, content and style of each component) and archives (list, map or calendar display, sorting, period, subscribe link).
- Recurring events with interval, end date or count, and skipped dates, stored in an occurrences table and extended by a daily cron.
- Event timezone, status (cancelled, postponed, rescheduled) and online, offline or mixed attendance.
- schema.org Event data, iCalendar downloads and cached feeds. Feeds respect the maintenance mode of Elementor.
- A price of 0 is shown as *Free*.
- Notices for invalid dates and times after saving, also in the block editor.
- Multisite syncing only to sites where the plugin is active, copies only event and theme meta, and trashes or deletes copies together with the source event. Network settings are kept when a site administrator saves the options.
- Fixes: 404s on taxonomy archives, events without content not showing their details, custom locations without coordinates, the theme check on multisite sites with a missing child theme, and the daily cron on network deactivation.

**0.1.9**

- Rewrite rules are flushed automatically after activation.
- The version is read from the plugin header.
- Event components are no longer repeated under nested events, such as related events.
- The plugin stays inactive with a notice when the theme is missing. The front-end scripts were moved to TypeScript.

## About

Maintained by [Make it WorkPress](https://makeitwork.press).
