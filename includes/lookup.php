<?php
/**
 * City-level lookups. Visitor Country Detection owns the database (download, licence rules, IP
 * resolution); this file reads the extra City fields from it, or from Cloudflare's location headers.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Every field this plugin returns, all null when unknown. */
function honeill_city_empty() {
    return array(
        'city' => null,
        'region' => null,
        'region_code' => null,
        'postcode' => null,
        'latitude' => null,
        'longitude' => null,
        'radius_km' => null,
        'time_zone' => null,
    );
}

/** MaxMind ships names in these languages; anything else falls back to English. */
function honeill_city_language() {
    $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
    $locale = str_replace('_', '-', (string) $locale);
    foreach (array($locale, substr($locale, 0, 2)) as $candidate) {
        if (in_array($candidate, array('de', 'en', 'es', 'fr', 'ja', 'pt-BR', 'ru', 'zh-CN'), true)) {
            return $candidate;
        }
    }
    return 'en';
}

/**
 * The City fields from one MaxMind record.
 *
 * @param mixed  $record   What MaxMind\Db\Reader::get() returned.
 * @param string $language Preferred name language.
 * @return array<string,mixed>
 */
function honeill_city_from_record($record, $language = 'en') {
    $out = honeill_city_empty();
    if (!is_array($record)) {
        return $out;
    }

    $name = static function ($names) use ($language) {
        if (!is_array($names)) {
            return null;
        }
        foreach (array($language, 'en') as $key) {
            if (isset($names[$key]) && is_string($names[$key]) && $names[$key] !== '') {
                return $names[$key];
            }
        }
        return null;
    };

    $out['city'] = $name($record['city']['names'] ?? null);
    $region = $record['subdivisions'][0] ?? null;
    if (is_array($region)) {
        $out['region'] = $name($region['names'] ?? null);
        $code = isset($region['iso_code']) ? strtoupper((string) $region['iso_code']) : '';
        $out['region_code'] = preg_match('/^[A-Z0-9]{1,3}$/', $code) ? $code : null;
    }
    $postcode = isset($record['postal']['code']) ? (string) $record['postal']['code'] : '';
    $out['postcode'] = $postcode !== '' ? $postcode : null;

    $location = $record['location'] ?? array();
    if (isset($location['latitude'], $location['longitude']) && is_numeric($location['latitude']) && is_numeric($location['longitude'])) {
        $out['latitude'] = (float) $location['latitude'];
        $out['longitude'] = (float) $location['longitude'];
        $out['radius_km'] = isset($location['accuracy_radius']) && is_numeric($location['accuracy_radius']) ? (int) $location['accuracy_radius'] : null;
    }
    $zone = isset($location['time_zone']) ? (string) $location['time_zone'] : '';
    $out['time_zone'] = preg_match('#^[A-Za-z_]+(?:/[A-Za-z0-9_+\-]+)*$#', $zone) ? $zone : null;

    return $out;
}

/**
 * Cloudflare's visitor location headers ("Add visitor location headers" managed transform).
 * Only call this when the request is known to have come through Cloudflare. Cloudflare gives no
 * accuracy radius, so radius_km stays null.
 *
 * @param array<string,mixed> $server $_SERVER.
 * @return array<string,mixed>|null Null when the headers aren't there.
 */
function honeill_city_from_cloudflare($server) {
    $get = static function ($key) use ($server) {
        $value = isset($server[$key]) ? trim(sanitize_text_field(wp_unslash((string) $server[$key]))) : '';
        return $value !== '' ? $value : null;
    };

    $city = $get('HTTP_CF_IPCITY');
    $lat = $get('HTTP_CF_IPLATITUDE');
    if ($city === null && $lat === null) {
        return null;
    }

    $out = honeill_city_empty();
    $out['city'] = $city;
    $out['region'] = $get('HTTP_CF_REGION');
    $code = strtoupper((string) $get('HTTP_CF_REGION_CODE'));
    $out['region_code'] = preg_match('/^[A-Z0-9]{1,3}$/', $code) ? $code : null;
    $out['postcode'] = $get('HTTP_CF_POSTAL_CODE');
    $lng = $get('HTTP_CF_IPLONGITUDE');
    if (is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180) {
        $out['latitude'] = (float) $lat;
        $out['longitude'] = (float) $lng;
    }
    $zone = (string) $get('HTTP_CF_TIMEZONE');
    $out['time_zone'] = preg_match('#^[A-Za-z_]+(?:/[A-Za-z0-9_+\-]+)*$#', $zone) ? $zone : null;
    return $out;
}

/**
 * Cloudflare's location for this request: only when the setting is on, Visitor Country Detection
 * saw a real Cloudflare hop (so the headers can't be spoofed) and the headers are there.
 *
 * @return array<string,mixed>|null
 */
function honeill_city_from_cloudflare_now() {
    if (get_option('honeill_city_cloudflare') !== '1' || !function_exists('honeill_vcd_resolve')) {
        return null;
    }
    $resolved = honeill_vcd_resolve();
    return !empty($resolved['cloudflare']) ? honeill_city_from_cloudflare($_SERVER) : null;
}

/**
 * Look any IP address up in the City database. Never cached; suits the settings screen and WP-CLI.
 *
 * @return array<string,mixed>
 */
function honeill_city_lookup($ip) {
    $reader = function_exists('honeill_vcd_reader') ? honeill_vcd_reader() : false;
    if (!$reader || !filter_var($ip, FILTER_VALIDATE_IP)) {
        return honeill_city_empty();
    }
    try {
        $record = $reader->get($ip);
    } catch (\Throwable $e) {
        // A damaged database fails every lookup, so at most one entry an hour. MaxMind's reader names the address in some messages: it is taken out.
        if (!get_transient('honeill_city_lookup_failed')) {
            set_transient('honeill_city_lookup_failed', 1, HOUR_IN_SECONDS);
            Honeill_City_Logger::warning('lookup_failed', __('An address couldn\'t be looked up in the database.', 'honeill-visitor-city-detection'), array('exception' => str_replace((string) $ip, '[IP address]', $e->getMessage())));
        }
        return honeill_city_empty();
    }
    return honeill_city_from_record($record, honeill_city_language());
}

/**
 * Everything known about the current visitor. Uses Visitor Country Detection's IP handling, its
 * salted cache key and, when enabled, Cloudflare's location headers instead of the database. Like
 * the country it is remembered for the rest of the request from `init` on: until then the theme may
 * still name a proxy to trust, and the two would not agree.
 *
 * @return array<string,mixed>
 */
function honeill_city_visitor() {
    static $visitor = null;
    static $counted = false;
    if ($visitor !== null) {
        return $visitor;
    }
    $visitor = honeill_city_empty(); // what a callback gets if it asks in turn, as a site that picks its language by the visitor's region does
    $looked_up = false;
    $answer = honeill_city_find_visitor($looked_up);
    if ($looked_up && !$counted) {
        $counted = true; // however often it is asked before it is remembered
        honeill_city_count_lookup();
    }
    $visitor = did_action('init') ? $answer : null;
    return $answer;
}

/**
 * The answer of honeill_city_visitor(), worked out now.
 *
 * @param bool $looked_up Set to true when that took more than reading the cache.
 * @return array<string,mixed>
 */
function honeill_city_find_visitor(&$looked_up) {
    $visitor = honeill_city_empty();
    if (!function_exists('honeill_vcd_client_ip')) {
        return $visitor;
    }

    $from_cf = honeill_city_from_cloudflare_now();
    if ($from_cf !== null) {
        $looked_up = true;
        return $from_cf;
    }

    $ip = honeill_vcd_client_ip();
    if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return $visitor;
    }
    $key = wp_hash($ip, 'nonce');
    $cached = wp_cache_get($key, 'honeill_city');
    if (is_array($cached) && array_keys($cached) === array_keys($visitor)) {
        return $cached;
    }
    $visitor = honeill_city_lookup($ip);
    $looked_up = true;
    if (!honeill_city_db_ready()) {
        return $visitor; // no City database yet (or only the Country one): don't cache "no city"
    }
    wp_cache_set($key, $visitor, 'honeill_city', 10 * MINUTE_IN_SECONDS);
    Honeill_City_Logger::debug('lookup', 'Visitor looked up in the database.', array('found_city' => $visitor['city'] !== null)); // never who or where
    return $visitor;
}

/*
 * Filters, in the style of Visitor Country Detection: a value an earlier callback supplied wins.
 *   apply_filters( 'honeill_city_city', '' )         // 'Newcastle upon Tyne'
 *   apply_filters( 'honeill_city_region', '' )       // 'England'
 *   apply_filters( 'honeill_city_region_code', '' )  // 'ENG'
 *   apply_filters( 'honeill_city_postcode', '' )     // 'NE1' (often partial)
 *   apply_filters( 'honeill_city_time_zone', '' )    // 'Europe/London'
 *   apply_filters( 'honeill_city_coordinates', null ) // [ 'latitude', 'longitude', 'radius_km' ] or null
 */
function honeill_city_filter_field($field) {
    return static function ($value = '') use ($field) {
        if (is_string($value) && $value !== '') {
            return $value;
        }
        $visitor = honeill_city_visitor();
        return $visitor[$field] !== null ? (string) $visitor[$field] : '';
    };
}
foreach (array('city', 'region', 'region_code', 'postcode', 'time_zone') as $honeill_city_field) {
    add_filter('honeill_city_' . $honeill_city_field, honeill_city_filter_field($honeill_city_field));
}
unset($honeill_city_field);

add_filter('honeill_city_coordinates', 'honeill_city_detect_coordinates');
function honeill_city_detect_coordinates($coordinates = null) {
    if (is_array($coordinates)) {
        return $coordinates;
    }
    $visitor = honeill_city_visitor();
    if ($visitor['latitude'] === null) {
        return null;
    }
    return array('latitude' => $visitor['latitude'], 'longitude' => $visitor['longitude'], 'radius_km' => $visitor['radius_km']);
}

/**
 * Roughly how many visitors are located, for the optional feature counts: as in Visitor Country
 * Detection, one lookup in 20 adds 20, nothing is written unless the site shares feature counts,
 * and only daily totals for the last 8 days are kept.
 */
function honeill_city_count_lookup() {
    if (wp_rand(1, 20) !== 1 || !Honeill_City_Telemetry::shares_counts()) {
        return;
    }
    $days = get_option('honeill_city_lookups', array());
    $days = is_array($days) ? $days : array();
    $today = gmdate('Ymd');
    $days[$today] = (int) ($days[$today] ?? 0) + 20;
    ksort($days);
    update_option('honeill_city_lookups', array_slice($days, -8, null, true), false);
}

add_filter('honeill_city_telemetry_metrics', 'honeill_city_telemetry_metrics');
/**
 * The feature counts sent with usage statistics, only when the site agreed to share them.
 *
 * @param array<string,mixed> $metrics
 * @return array<string,mixed>
 */
function honeill_city_telemetry_metrics($metrics) {
    global $wpdb;
    $since = gmdate('Ymd', time() - 7 * DAY_IN_SECONDS);
    $located = 0;
    foreach ((array) get_option('honeill_city_lookups', array()) as $day => $count) {
        if ((string) $day > $since) {
            $located += (int) $count;
        }
    }
    $used = array();
    foreach (array('block_show_for_location' => '<!-- wp:honeill-city/show-for-location', 'block_nearest_location' => '<!-- wp:honeill-city/nearest-location', 'shortcode' => '[honeill_location') as $name => $marker) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- once a week, and only with the site's yes to feature counts
        $used[$name] = (bool) $wpdb->get_var($wpdb->prepare("SELECT 1 FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_content LIKE %s LIMIT 1", '%' . $wpdb->esc_like($marker) . '%'));
    }
    return array_merge((array) $metrics, $used, array(
        'locations' => (int) (wp_count_posts('honeill_city_loc')->publish ?? 0),
        'city_database' => honeill_city_db_ready(),
        'cloudflare' => get_option('honeill_city_cloudflare') === '1',
        'lookups_7d' => $located,
    ));
}
