<?php
/**
 * Tests for the dates of events and the copies of events in a multisite network:
 * - the dates of repeating events, with a count, skipped dates and the last weekday of a month;
 * - the times of repeating events when daylight saving time starts;
 * - copies of events keep the password and the publish date of scheduled events.
 *
 * The tests run against an installed WordPress site with Waterfall and this plugin active, and remove the data they create.
 * Run them from the command line, with the path to wp-load.php (defaults to the WordPress root of this plugin):
 *
 *     php tests/run.php [/path/to/wp-load.php] [host]
 *
 * The host is the domain of the (main) site, required for a multisite. Exits with 1 if a test fails.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}

$wp_load = $argv[1] ?? dirname(__DIR__, 4) . '/wp-load.php';
$_SERVER['HTTP_HOST'] = $argv[2] ?? 'localhost';
$_SERVER['SERVER_NAME'] = $_SERVER['HTTP_HOST'];
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

require $wp_load;

use Waterfall_Events\Controllers\Events;
use Waterfall_Events\Models\Schedule;

$wfe_tests = [];

/**
 * Registers a test
 */
function wfe_test(string $name, callable $test): void
{
    global $wfe_tests;
    $wfe_tests[$name] = $test;
}

/**
 * Checks that two values are equal within a test
 */
function wfe_assert_equals($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

/**
 * Runs a test with an event with the given meta, and removes the event afterwards
 *
 * @param array    $meta The meta of the event
 * @param callable $test The test, which receives the schedule of the event
 */
function wfe_with_event(array $meta, callable $test): void
{
    $event = wp_insert_post(['post_type' => 'events', 'post_status' => 'draft', 'post_title' => 'Schedule test event']);

    try {
        foreach ($meta as $key => $value) {
            update_post_meta($event, $key, $value);
        }

        Schedule::flush($event);
        $test(Schedule::get($event));
    } finally {
        wp_delete_post($event, true);
    }
}

$super_admins = is_multisite() ? get_super_admins() : [];
$admin = $super_admins ? get_user_by('login', $super_admins[0]) : (get_users(['role' => 'administrator', 'number' => 1]) ?: [null])[0];

if ($admin) {
    wp_set_current_user($admin->ID);
}

/**
 * 1. A monthly event on the last friday, which takes place 5 times, without one of these dates
 */
wfe_test('a monthly series on the last friday with a count and a skipped date', function () {
    wfe_with_event([
        'wfe_startdate' => '2027-01-29',
        'wfe_starttime' => '19:00',
        'wfe_timezone' => 'Europe/Amsterdam',
        'wfe_recurrence' => 'monthly',
        'wfe_recurrence_monthly' => 'last',
        'wfe_recurrence_end' => 'count',
        'wfe_recurrence_count' => 5,
        'wfe_recurrence_exceptions' => [['date' => '2027-03-26']],
    ], function (Schedule $schedule) {
        // The skipped date counts as one of the 5 dates, as in iCalendar
        wfe_assert_equals(['2027-01-29', '2027-02-26', '2027-04-30', '2027-05-28'], array_column($schedule->get_occurrences(), 'date'), 'the dates');
        wfe_assert_equals(false, $schedule->open, 'whether the series continues after the horizon');
    });
});

/**
 * 2. A weekly event keeps its local time when daylight saving time starts (on March 28, 2027 in Europe)
 */
wfe_test('a weekly series keeps its local time when daylight saving time starts', function () {
    wfe_with_event([
        'wfe_startdate' => '2027-03-21',
        'wfe_starttime' => '10:00',
        'wfe_endtime' => '11:30',
        'wfe_timezone' => 'Europe/Amsterdam',
        'wfe_recurrence' => 'weekly',
        'wfe_recurrence_weekdays' => ['SU' => 1],
        'wfe_recurrence_end' => 'count',
        'wfe_recurrence_count' => 3,
    ], function (Schedule $schedule) {
        $occurrences = $schedule->get_occurrences();
        $utc = array_map(function ($occurrence) {
            return gmdate('Y-m-d H:i', $occurrence['start']);
        }, $occurrences);

        // 10:00 is 09:00 UTC in winter time and 08:00 UTC in summer time
        wfe_assert_equals(['2027-03-21 09:00', '2027-03-28 08:00', '2027-04-04 08:00'], $utc, 'the start times in UTC');
        wfe_assert_equals(90 * MINUTE_IN_SECONDS, $occurrences[1]['end'] - $occurrences[1]['start'], 'the duration on the day the clocks change');
    });
});

/**
 * 3. A copy of an event on another site keeps the password, and a scheduled event stays scheduled
 */
wfe_test('copies keep the password and the publish date of scheduled events', function () {
    if (!is_multisite()) {
        throw new LogicException('skipped: not a multisite');
    }

    $date_gmt = gmdate('Y-m-d H:i:s', time() + WEEK_IN_SECONDS);
    $source = wp_insert_post(['post_type' => 'events', 'post_status' => 'future', 'post_title' => 'Sync test event', 'post_password' => 'secret', 'post_date_gmt' => $date_gmt, 'post_date' => get_date_from_gmt($date_gmt)]);
    $site_id = wpmu_create_blog(get_network()->domain, get_network()->path . 'wfe-sync-test-' . time() . '/', 'Sync test', get_current_user_id());

    try {
        if (!is_int($site_id)) {
            throw new RuntimeException('the test site could not be created');
        }

        $post = get_post($source);
        wfe_assert_equals('future', $post->post_status, 'the status of the source event');

        // The copy is made on the other site, as when the event is saved with synchronisation enabled
        $method = new ReflectionMethod(Events::class, 'sync_to_current_site');
        $method->setAccessible(true);

        switch_to_blog($site_id);
        $copy_id = $method->invoke(new Events(), $post, 0, [], false, false);
        $copy = get_post($copy_id);
        restore_current_blog();

        wfe_assert_equals(true, $copy instanceof WP_Post, 'a copy is created');
        wfe_assert_equals('secret', $copy->post_password, 'the password of the copy');
        wfe_assert_equals('future', $copy->post_status, 'the status of the copy');
        wfe_assert_equals($date_gmt, $copy->post_date_gmt, 'the publish date of the copy');
    } finally {
        if (ms_is_switched()) {
            restore_current_blog();
        }

        wp_delete_post($source, true);

        if (is_int($site_id)) {
            require_once ABSPATH . 'wp-admin/includes/ms.php';
            wpmu_delete_blog($site_id, true);
        }
    }
});

$wfe_failures = 0;

foreach ($wfe_tests as $name => $test) {
    try {
        $test();
        echo "PASS  $name\n";
    } catch (LogicException $exception) {
        echo "SKIP  $name (" . $exception->getMessage() . ")\n";
    } catch (Throwable $exception) {
        $wfe_failures++;
        echo "FAIL  $name: " . $exception->getMessage() . "\n";
    }
}

exit($wfe_failures ? 1 : 0);
