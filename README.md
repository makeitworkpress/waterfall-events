# Waterfall Events

Waterfall Events upgrades the [Waterfall WordPress theme](https://makeitwork.press/wordpress-themes/waterfall/) with event capabilities: an `events` post type, event metadata (dates, price, registration, locations, organizers), and front-end views including a FullCalendar calendar, a Google Maps map with clustering and filtering, and an events list. Events can repeat daily, weekly, monthly or yearly, have their own timezone, a status (cancelled, postponed) and online attendance, and are published as schema.org Event data and as iCalendar files and feeds. Every view is available as a Gutenberg block and as an Elementor widget, and single events and event archives can be configured in the customizer.

The plugin is an *extension* of Waterfall rather than a standalone plugin. It does not register its own admin page or its own asset pipeline; instead it injects configuration arrays into the theme's configuration handler, which then performs the actual registration through the theme's `WP_Register`, `WP_Enqueue` and `WP_Custom_Fields` packages.

- **Version:** 0.1.10
- **Requires:** WordPress, the Waterfall theme (as template or parent), PHP 8.1+
- **Recommended:** a Google Maps API key; Elementor if you prefer widgets over blocks
- **Text domain:** `wfe`
- **License:** GPL-3.0

## Table of contents

- [Installation](#installation)
- [Configuration](#configuration)
- [What the plugin registers](#what-the-plugin-registers)
- [Event fields](#event-fields)
- [Recurring events](#recurring-events)
- [Timezones](#timezones)
- [Schema and calendar export](#schema-and-calendar-export)
- [Customizer](#customizer)
- [Blocks](#blocks)
- [Elementor widgets](#elementor-widgets)
- [Components and templates](#components-and-templates)
- [Multisite](#multisite)
- [Hook reference](#hook-reference)
- [Architecture](#architecture)
- [Development](#development)
- [Caveats](#caveats)

## Installation

1. Install and activate the Waterfall theme (or a child theme with `Template: waterfall`). Without it the plugin disables itself and shows an admin notice.
2. Drop this plugin into `wp-content/plugins/waterfall-events` and activate it.
3. Set a Google Maps API key under **Waterfall → Maps API Key** if you intend to use the map, the single-event location map, or the address autocomplete in the admin.

Rewrite rules are flushed automatically on the first request after activation, so `/events/…` URLs work straight away.

The plugin keeps itself up to date from its GitHub repository through `makeitworkpress/wp-updater`, which is bundled in `vendor/`.

## Configuration

Settings are appended to the theme's own options screen rather than a separate page.

**WP Admin → Waterfall → Event Settings** (stored in the `waterfall_options` option):

| Setting | Description |
| --- | --- |
| `events_currency` | Global currency symbol, used as a fallback when an event has no `wfe_currency` of its own. |
| `events_date_format` / `events_time_format` | Date and time formats of events, such as `j F Y` and `H:i`. Fall back to the formats of the site. |
| `events_cluster_icon_path` | URL to a directory containing custom marker cluster icons named `m1.png` … `m5.png`. Defaults to the bundled icons in `assets/img/`. |
| `events_enable_syncing` | Multisite only, super admins only. Reveals the per-event cross-site sync fields. |
| `events_calendar_multisite_source` | Multisite only, super admins only. Lets the calendar widget pull events from every public site in the network. |

The Google Maps key is a *theme* option (`maps_api_key`), shared with all other Waterfall extensions.

## What the plugin registers

Defined in `config/general.php` and handed to the theme as the `register` configuration.

**Post type `events`** — hierarchical, has an archive, `show_in_rest`, `dashicons-calendar`, menu position 20. Supports `author`, `comments`, `editor`, `excerpt`, `thumbnail`, `title` and `custom-fields`.

**Taxonomies** (all on `events`, all `show_in_rest`, all shown as admin columns):

| Taxonomy | Hierarchical | Rewrite slug |
| --- | --- | --- |
| `events_category` | yes | `events/category` |
| `events_tag` | no | `events/tag` |
| `events_location` | yes | `events/location` |
| `events_organizer` | yes | `events/organizer` |

All slugs pass through `_x()` and are therefore translatable. The plugin also removes the core attachment rewrite rule `events/[^/]+/([^/]+)/?$` via `rewrite_rules_array`, because it would otherwise shadow the taxonomy archives.

## Event fields

Registered in `config/meta.php` and rendered by the theme's `WP_Custom_Fields` package.

### Event post meta — "Event Settings" box

| Meta key | Type | Notes |
| --- | --- | --- |
| `wfe_type` | select | `normal` (default) or `multiday`. |
| `wfe_status` | select | `scheduled` (default), `cancelled`, `postponed` or `rescheduled`. Shown as a badge in dates, calendars and maps, and used in the schema and iCalendar data. |
| `wfe_attendance` | select | `offline` (default), `online` or `mixed`. |
| `wfe_online_url` | url | Link to the stream or meeting, for online and mixed events. |
| `wfe_timezone` | select | The timezone of the event. Empty uses the timezone of the site. |
| `wfe_description` | textarea | Short description, used by the summary and the map info window. |
| `wfe_registration` | url | Registration link. |
| `wfe_registration_label` | text | Button label, falls back to *Register*. |
| `wfe_multiday_date` | repeatable | Only for `multiday` events. Rows of `title`, `date`, `starttime`, `endtime`. |
| `wfe_startdate` / `wfe_enddate` | datepicker | Stored as Unix timestamps. |
| `wfe_starttime` / `wfe_endtime` | time | `HH:MM` strings. |
| `wfe_currency` | text | Overrides the global `events_currency`. |
| `wfe_cost` | number | Event price. |
| `wfe_website` | url | Event website. |
| `wfe_location` | location | Composite field with `street`, `number`, `postal_code`, `city`, `country`, `lat`, `lng`. |
| `wfe_location_icon` | media | Custom map marker for this event. |
| `wfe_disable_components` | checkbox | Suppresses the automatic summary/details/organizers/locations output on the single event. |
| `wfe_sort_date` | *derived* | Start timestamp written on save, used for sorting events chronologically. `0` for events without a date. Not a UI field. |
| `wfe_end_date` | *derived* | End timestamp written on save, used to filter upcoming and past events. A missing end time counts as the end of the day. For recurring events, the end of the last occurrence. Not a UI field. |
| `wfe_recurring_open` | *derived* | `1` for recurring events without an end, which are extended daily. Not a UI field. |

The **"Recurrence"** section holds the repeat settings, see [Recurring events](#recurring-events).

The derived dates are written on `save_post` at priority 15, after the fields have been saved at priority 10. Events saved with earlier versions are migrated on `wp_loaded`, in batches of 100 in the admin, cron and WP-CLI and of 10 on other requests, tracked by the `wfe_dates_version` option and an ID cursor in `wfe_dates_cursor`.

Dates and times that are ignored when the dates are calculated, such as an end date before the start date or an invalid time, are reported to the editor after saving: in the block editor as warnings retrieved from the `wfe/v1/date-notices/<id>` REST route by `wfe-admin.ts`, and in the classic editor as an admin notice.

### Term meta

- **`events_organizer`** → `wfe_organizer_meta` with `email`, `phone`, `website`.
- **`events_location`** → `wfe_location_meta` with a `location` composite field, plus `email`, `phone`, `website` and `location_icon`.

An event's location may come from either its own `wfe_location` meta or from an assigned `events_location` term; the components prefer the post meta and fall back to the term when no coordinates are present.

## Recurring events

The **Recurrence** section of the event settings lets a regular (not multi-day) event repeat:

| Meta key | Notes |
| --- | --- |
| `wfe_recurrence` | `none` (default), `daily`, `weekly`, `monthly` or `yearly`. |
| `wfe_recurrence_interval` | Every 1–99 days, weeks, months or years. |
| `wfe_recurrence_weekdays` | Weekly only: the weekdays (`MO` … `SU`). Defaults to the weekday of the start date. |
| `wfe_recurrence_monthly` | Monthly only: on the same day of the month (`day`), on the same weekday position such as the second Tuesday (`weekday`), or on the last such weekday (`last`). |
| `wfe_recurrence_end` | `never`, `until` a date (`wfe_recurrence_until`) or after a number of times (`wfe_recurrence_count`, max 999). |
| `wfe_recurrence_exceptions` | Dates on which the event does not take place. |

The start date and times of the event are those of the first occurrence. The rules follow RFC 5545, so they translate one-to-one into an `RRULE` for calendar applications: months without the day (such as the 31st) and 29 February in other years are skipped, and the count includes the exceptions.

**Calculation.** `Models\Schedule` calculates all occurrences in the timezone of the event, so 19:30 stays 19:30 across daylight saving time changes. It is the single source of dates for every component: single events show the next occurrence (or the next few, see the *upcoming* setting) and a description such as *Every 2 weeks on Sunday*, calendars show every occurrence, and lists, maps and summaries show the next one. Occurrences are calculated up to two years ahead (filter `wfe_recurrence_horizon`) and up to 1000 per event (filter `wfe_max_occurrences`).

**Storage and queries.** Occurrences are also stored in a custom table, `{$wpdb->prefix}wfe_occurrences` (one per site, with `event_id`, `start_utc`, `end_utc` and `all_day`), written by `Controllers\Occurrences` whenever an event is saved. Filtering on upcoming and past events stays a plain meta query on `wfe_sort_date` and `wfe_end_date`, which span the whole series. Sorting by event date joins the table to order events by their *next* occurrence, so a weekly event that started last year is listed among this week's events. Add `'wfe_event_order' => 'ASC'` (or `DESC`) to a `WP_Query` to use it in your own queries; `wfe_add_sort_query_args()` does this for you. Until the table exists and all events are migrated, sorting falls back to the first date.

Series without an end are extended by the `wfe_daily` cron event, which rewrites the occurrences of events with `wfe_recurring_open`, 500 per run (filter `wfe_extend_max_events`). The table is created on `init` and upgraded when `Occurrences::DB_VERSION` changes; it is not removed when the plugin is deleted.

## Timezones

Each event has the timezone of the site, unless one is chosen in `wfe_timezone`. Dates and times are shown in the timezone of the event, with its abbreviation when it differs from the site, and exported with the timezone to schema and calendar applications.

The datepicker of the theme stores dates as the timestamp of midnight in the browser of the editor. `Schedule::normalize_date()` therefore recovers the calendar date, rather than using the timestamp as a moment: a timestamp that is midnight in the timezone of the site or the event gives that date, any other is rounded to the nearest midnight in UTC, which is correct for editors anywhere between UTC−12 and UTC+12. Dates stored as `Y-m-d` strings are used as they are. The times are combined with the date in the timezone of the event, so an event no longer shifts by a few hours.

## Schema and calendar export

**Schema.** `Views\Schema` adds an [Event](https://schema.org/Event) as JSON-LD to single events, with the dates of the current occurrence, the status, the attendance mode, the place or virtual location, the price as an offer and the organizers. Recurring events also get an `eventSchedule`. Filter the data with `wfe_event_schema`, or disable it with the theme option that disables schema for the `events` post type. The currency symbols are mapped to ISO codes through `wfe_currency_symbols`.

**iCalendar.** `Controllers\Ical` serves `.ics` files with timezones, recurrence rules and exceptions:

- `?wfe-ical=1` on a single event downloads that event.
- `?wfe-ical=1` on the events archive or an event taxonomy archive returns a subscribable feed of the events of the archive that ended less than a month ago (max 500, filters `wfe_ical_max_events` and `wfe_ical_feed_args`). `/?wfe-ical=feed` returns the feed of all events. Feeds are cached for an hour (filter `wfe_ical_cache_time`) and refreshed when a post changes. Password protected events are left out.
- `wfe_get_ical_url( $id, $term )` returns these URLs.

**Add to calendar.** The `Add_To_Calendar` component links to Google Calendar (with the recurrence), Outlook.com, Office 365 (the next occurrence) and the `.ics` download. It is hidden for cancelled events and events without upcoming dates. It can be placed on single events through the customizer, shown inside Details, or used as the `wfe/add-to-calendar` block or the **Add to Calendar** Elementor widget. Archives can show a subscribe link to the feed (`events_archive_subscribe`).

## Customizer

The plugin adds settings to the sections that the theme creates for the `events` post type (`config/customizer.php`). All defaults live in `wfe_get_layout_defaults()` (filter `wfe_layout_defaults`), so the customizer and the front-end always agree.

**Layout → Events (single)**

- The position of each component: Summary, Dates, Price, Details, Add to Calendar, Organizers and Locations can each be shown before or after the content, or hidden. Summary is shown before, Details, Organizers and Locations after the content by default.
- The style (card or plain) of Details, Organizers and Locations, and the default registration button label.
- The properties of each component, such as which elements the summary and details show (including attendance and the add to calendar links), the number of upcoming dates of recurring events, the date separator, the titles and the zoom level of the locations map.

**Layout → Events (archives)** — applies to the events archive and to the archives of the event taxonomies.

- Display: the default archive of the theme, an events list with event details, a map or a calendar. A map or calendar can show the list of events below it.
- Sorting (by event date, newest first, publication date or title) and period (all, upcoming or past events).
- A link to subscribe to the events in a calendar application.
- The elements of the events list, the map settings (center, zoom, fit, clustering, filters, height, JSON styles) and the calendar settings (initial view, language, network source).

**Colors → Events Colors** and **Typography → Events** style the cards, titles, icons, registration buttons, prices and calendar.

When an Elementor Pro theme builder template is assigned to single events or event archives, the matching settings are not shown, as the template replaces our output.

## Blocks

Every component is available as a dynamic block in the **Waterfall Events** category, registered by `Views\Blocks`:

`wfe/add-to-calendar`, `wfe/calendar`, `wfe/dates`, `wfe/details`, `wfe/events`, `wfe/locations`, `wfe/map`, `wfe/organizers`, `wfe/price`, `wfe/summary`

The block attributes are generated from `Component::get_atts()` and rendered server side with `Component::render_attributes()`, which sanitizes them, as contributors can edit block attributes. The editor interfaces live in `assets/scripts/blocks/{name}/edit.tsx` and show a server side preview. Event components show the current event, unless an event is selected.

## Elementor widgets

All widgets appear under the **Waterfall** widget category and extend `Views\Elementor\Widget`, which converts the widget settings into component attributes:

- **Events Calendar** (`wfe-calendar`), **Events Map** (`wfe-map`) and **Events List** (`wfe-events`), with category, tag and period filters.
- **Event Dates**, **Add to Calendar**, **Event Price**, **Event Summary**, **Event Details**, **Event Organizers** and **Event Locations** (`wfe-dates`, `wfe-price`, ...), with content and style controls.

The settings of widgets saved with earlier versions keep working. In the Elementor editor, the appear animation of the events list is turned off, because ScrollReveal only reveals posts that exist when the page loads.

## Components and templates

Everything the plugin renders goes through `Waterfall_Events\Views\Components\*`, all extending the abstract `Component` class:

```php
use Waterfall_Events\Views\Components as Components;

// Render a component from (untrusted) attributes, as blocks and widgets do
echo Components\Dates::render_attributes( ['post_id' => get_the_ID(), 'separator' => '—'] );

// Or use the parameters directly and capture its markup
$summary = new Components\Summary( ['post_id' => get_the_ID()] );
$markup  = $summary->render( false );
```

| Component | Renders |
| --- | --- |
| `Summary` | Description, registration button and a nested `Dates` component. |
| `Dates` | Status, formatted start/end dates and times, collapsing multi-day events to first and last day when summarised. Recurring events show their upcoming occurrences and how they repeat. |
| `Details` | A card with dates, attendance, price, categories, tags, website, registration link and add to calendar links. |
| `Add_To_Calendar` | Links to add the event to Google Calendar, Outlook, Office 365 or another calendar application. |
| `Price` | Currency and amount. |
| `Organizers` | `events_organizer` terms with their contact details. |
| `Locations` | Addresses plus an embedded map. |
| `Map` | Map canvas with optional filter selects. |
| `Calendar` | Mount point for FullCalendar. |
| `Events` | Delegates to the theme's `posts` molecule. |

Event components render nothing for password protected events until the password is entered.

`Component::render()` resolves `templates/components/{name}.php`, extracts `$props` into local variables and includes the file. On single events, `Views\Single_Events` renders the components on `components_content_before` and `components_content_after`, according to the positions in the customizer. Those hooks are fired by the WP-Components `content` atom for both the content and the excerpt type, so they also run for every event nested inside the page, such as the related events. The class therefore only renders when the global post matches `get_queried_object_id()`, and when `wfe_disable_components` is not set on that event.

### Overriding a template

There is **no** `locate_template()` lookup, so dropping files into your theme has no effect. Override the path with a filter instead:

```php
add_filter( 'wfe_components_template_dates', function( $template ) {
    return get_stylesheet_directory() . '/waterfall-events/dates.php';
} );

add_filter( 'wfe_components_props_dates', function( $props, $params ) {
    $props['separator'] = 'until';
    return $props;
}, 10, 2 );
```

## Multisite

When `events_enable_syncing` is on, each event gets a per-site switch (`wfe_event_sync_<blog_id>`) and a target selector (`wfe_event_sync_target_<blog_id>`). On save, `Controllers\Events::save_event()` copies the event to each selected site, if the user can edit events there: post content, the meta of this plugin (`wfe_*`) and of the theme (`waterfall_meta`, `wpcf_singular_css_fields`, `_wp_page_template`, extendable with `wfe_sync_meta_keys`), the featured image and the custom marker image are sideloaded, and the created post ID is written back so subsequent saves update rather than duplicate. A target that no longer exists is replaced by a new event. Only sites where the plugin is active are offered, and the target selector only lists events that are published or readable by the current user. When the source event is trashed, its copies are trashed too; when it is deleted permanently, trashed copies are deleted and other copies are trashed. Copies are restored from the trash when the source is saved again. The sync fields only load on the screens that edit events, as they switch to every site.

Syncing is one-way, and **taxonomy terms are not copied**. The target ID is exposed through the REST API so the block editor script can back-fill it after the first save.

## Hook reference

| Hook | Type | Description |
| --- | --- | --- |
| `wfe_language_path` | filter | Path passed to `load_plugin_textdomain`. |
| `waterfall_events_configurations` | filter | The full configuration array before it is injected into the theme. Only the keys `register`, `options`, `enqueue` and `elementor` are honoured. |
| `wfe_layout_defaults` | filter | The defaults of all customizer settings. |
| `wfe_components_template_{name}` | filter | Absolute path to a component template. |
| `wfe_components_props_{name}` | filter | The props passed to a component template, with the parameters as second argument. |
| `wfe_single_components` | filter | The components rendered on single events and their positions. |
| `wfe_single_component_params` | filter | The parameters of a component on single events. |
| `wfe_archive_map_params` / `wfe_archive_calendar_params` | filter | The parameters of the map and calendar on archives. |
| `wfe_archive_display` | action | Renders the map or calendar in archives. |
| `wfe_block_settings` | filter | The settings of a block before it is registered. |
| `wfe_map_query_args` / `wfe_calendar_query_args` | filter | The query arguments for the events on a map or calendar. |
| `wfe_map_max_events` / `wfe_calendar_max_events` / `wfe_calendar_max_sites` | filter | Limits for the number of events and sites that are loaded. |
| `wfe_sync_max_sites` / `wfe_sync_max_events` | filter | Limits for the sites and target events in the multisite sync settings. |
| `wfe_recurrence_horizon` | filter | How far ahead occurrences are calculated, in seconds. Default two years. Receives the event ID. |
| `wfe_max_occurrences` | filter | The maximum number of occurrences of an event, default 1000. Receives the event ID. |
| `wfe_recurrence_description` | filter | The description of how an event repeats. |
| `wfe_extend_max_events` | filter | The number of open-ended series that the daily cron extends. |
| `wfe_calendar_recurring_lookback` | filter | How far back occurrences of recurring events are shown in calendars, default a year. |
| `wfe_event_schema` | filter | The schema of a single event, with the event ID. Return an empty value to disable it. |
| `wfe_currency_symbols` | filter | The mapping of currency symbols to ISO 4217 codes for the schema. |
| `wfe_ical_max_events` / `wfe_ical_feed_args` | filter | The number of events and the query arguments of iCalendar feeds. |
| `wfe_ical_cache_time` | filter | How long iCalendar feeds are cached, in seconds. Default an hour. Cached feeds are invalidated when an event or one of its terms changes. |
| `wfe_ical_maintenance_mode` | filter | Whether iCalendar files are withheld because Elementor's maintenance or coming soon mode applies to the visitor. |
| `wfe_free_price_label` | filter | The label shown for a price of 0, default "Free". Receives the event ID. |
| `wfe_sync_meta_keys` | filter | Meta keys besides `wfe_*` that are copied to synchronized events. Receives the event ID. |
| `wfe_network_option_keys` | filter | The network options that are preserved when a user who is not a super admin saves the theme options. |
| `wfe_daily` | action | Cron event that extends recurring events without an end. |

`{name}` is the lowercased component name: `add_to_calendar`, `calendar`, `dates`, `details`, `events`, `locations`, `map`, `organizers`, `price`, `summary`.

## Architecture

```
waterfall-events.php        Autoloader, boots Plugin on plugins_loaded
functions/utilities.php     Helpers for layout settings, dates, queries and formats
classes/
  class-plugin.php          Singleton, detects the theme and injects configurations on after_setup_theme @5
  class-base.php            Abstract declarative action/filter registration
  controllers/              Event dates, occurrences table, iCalendar endpoints and multisite syncing
  models/                   Schedule (dates, recurrence, timezones) and the iCalendar builder
  views/                    Single and archive output, schema, blocks, components, Elementor widgets
config/                     Configuration arrays consumed by the theme
templates/components/       Component markup
templates/archive/          Wrapper for maps and calendars on archives
assets/
  scripts/                  TypeScript sources (bundled by esbuild)
  less/                     LESS sources (compiled by esbuild)
  js/, css/                 Build output, committed so the plugin runs without a build step
  vendor/                   Vendored FullCalendar and MarkerClustererPlus
```

`Plugin::setup()` runs on `after_setup_theme` at priority **5**, deliberately before the theme's own `execute_configuration()` at priority 10, so the plugin's post types, fields and assets are merged in before anything is registered.

Class loading uses a custom `spl_autoload_register` (no Composer autoloader): `Waterfall_Events\Views\Components\Calendar` maps to `classes/views/components/class-calendar.php`, and `MakeitWorkPress\<Package>\<Class>` maps to `vendor/makeitworkpress/<package>/src/<Class>.php`.

### Theme detection

The plugin checks for the Waterfall theme on `after_setup_theme`, when the theme has loaded, by looking for the `Waterfall` class. It does not use `wp_get_theme()`, which describes the stylesheet (child theme) and returns a theme without a template if the stylesheet directory is missing. That happened on multisite sites whose `stylesheet` option pointed to a renamed child theme: WordPress still loaded the parent theme, but the plugin disabled itself. Without the theme, the plugin stays dormant and shows a notice to administrators.

### Constants

- `WFE_VERSION` — read from the `Version` header of `waterfall-events.php`, also used as the rewrite rules marker
- `WFE_PATH` — plugin directory path
- `WFE_URI` — plugin directory URL

### Rewrite rules

The post type and taxonomies are registered on `init` by the theme, which is well after `register_activation_hook` runs. Activating therefore only deletes the `wfe_rewrite_version` option, and `Plugin::maybe_flush_rewrite_rules()` performs the actual flush on `wp_loaded` once `events` exists. Because the stored version is the marker, this happens at most once per site per plugin version, covers every site of a network wide activation, and re-runs automatically when an update changes one of the rewrite slugs.

The `events` post type is hierarchical, which adds a catch-all rule for (child) events under `events/`. `Plugin::prioritize_taxonomy_rules()` moves the rules of the category, tag, location and organizer archives in front of the post type rules, so these archives and their feeds resolve.

## Development

The front-end is written in TypeScript and LESS, and bundled with [esbuild](https://esbuild.github.io/).

```sh
npm install
npm run build        # bundle TypeScript and LESS, minified, without source maps
npm run watch        # rebuild on change, unminified with source maps
npm run type-check   # tsc --noEmit, esbuild itself does not type-check
```

| Source | Output |
| --- | --- |
| `assets/scripts/waterfall-events.ts` | `assets/js/waterfall-events.min.js` |
| `assets/scripts/wfe-admin.ts` | `assets/js/wfe-admin.min.js` |
| `assets/less/waterfall-events.less` | `assets/css/waterfall-events.min.css` |
| `assets/scripts/blocks/{name}/edit.tsx` | `assets/js/blocks/wfe-{name}-edit.min.js` |

Block scripts are generated from a virtual entry that registers the block as `wfe/{name}`, as in WP Components. JSX compiles to `wp.element.createElement` and WordPress packages are used through the `wp` globals.

The build is defined in `esbuild.mjs`, which registers a small esbuild plugin that hands `.less` entry points to the `less` compiler so all `@import` directives are resolved in one place and partials are tracked in watch mode.

### Script layout

```
assets/scripts/
  waterfall-events.ts       Front-end entry point, initializes maps and calendars, also in Elementor and block previews
  wfe-admin.ts              Block editor entry point, back-fills the multisite sync fields
  globals.d.ts              Ambient declarations for wfe, FullCalendar, MarkerClusterer, wp, jQuery, elementorFrontend
  types.ts                  Shapes of the configurations in the data-wfe-config attributes
  utils.ts                  ready(), readConfig(), claimElements(), escapeHtml(), safeUrl()
  modules/
    calendar.ts             FullCalendar setup
    map.ts                  Google Maps setup, markers, escaped info windows, clustering, filtering
  editor/                   Shared block editor components (BlockWrapper, Preview, controls, data)
  blocks/{name}/edit.tsx    Block editor interfaces
```

`types.ts` mirrors `Views\Components\Map::get_config()` and the configuration in `Views\Components\Calendar::format()`. When you change those, update the interfaces alongside them.

Type definitions for the Google Maps JavaScript API come from `@types/google.maps`. The other runtime globals are enqueued separately by WordPress or the theme and are only described in `globals.d.ts`.

PHP dependencies come from Composer, but are loaded by the plugin's own autoloader:

```sh
composer install
```

## Caveats

- **The map needs a Google Maps API key** on the theme options page, otherwise the map canvas renders empty and the admin address autocomplete does not work.
- Maps and calendars load up to 1000 events (filterable) and inline them into the page. This does not scale to very large event archives.
- Map filtering happens entirely client-side on the already-loaded marker set; no AJAX request is involved.
- Dates are still stored by the theme's datepicker as midnight in the browser of the editor. The plugin recovers the right date for editors in the timezone of the site or the event, and for any editor between UTC−12 and UTC+12, see [Timezones](#timezones). Changing the storage itself requires a change to the datepicker of `wp-custom-fields`.
- Multi-day events cannot repeat.
- Recurring events are calculated up to two years ahead; series without an end are extended daily by WP-Cron, so a site without traffic or cron does not extend them.
- The occurrences table is not removed when the plugin is deleted.
