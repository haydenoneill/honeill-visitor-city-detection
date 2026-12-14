<?php
/**
 * City-level lookups. Visitor Country Detection owns the database (download, licence rules, IP
 * resolution); this file reads the extra City fields from it, or from Cloudflare's location headers.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Every field this plugin returns, all null when unknown. */
function honeill_visitor_city_detection_empty() {
    return array(
        'city'        => null,
        'region'      => null,
        'region_code' => null,
        'postcode'    => null,
        'latitude'    => null,
        'longitude'   => null,
        'radius_km'   => null,
        'time_zone'   => null,
    );
}

/** MaxMind ships names in these languages; anything else falls back to English. */
function honeill_visitor_city_detection_language() {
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
function honeill_visitor_city_detection_from_record($record, $language = 'en') {
    $out = honeill_visitor_city_detection_empty();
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
function honeill_visitor_city_detection_from_cloudflare($server) {
    $get = static function ($key) use ($server) {
        $value = isset($server[$key]) ? trim(sanitize_text_field(wp_unslash((string) $server[$key]))) : '';
        return $value !== '' ? $value : null;
    };

    $city = $get('HTTP_CF_IPCITY');
    $lat = $get('HTTP_CF_IPLATITUDE');
    if ($city === null && $lat === null) {
        return null;
    }

    $out = honeill_visitor_city_detection_empty();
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
function honeill_visitor_city_detection_from_cloudflare_now() {
    if (get_option('honeill_visitor_city_detection_cloudflare') !== '1' || !function_exists('honeill_visitor_country_detection_resolve')) {
        return null;
    }
    $resolved = honeill_visitor_country_detection_resolve();
    return !empty($resolved['cloudflare']) ? honeill_visitor_city_detection_from_cloudflare($_SERVER) : null;
}

/**
 * Look any IP address up in the City database. Never cached; suits the settings screen and WP-CLI.
 *
 * @return array<string,mixed>
 */
function honeill_visitor_city_detection_lookup($ip) {
    $reader = function_exists('honeill_visitor_country_detection_reader') ? honeill_visitor_country_detection_reader() : false;
    if (!$reader || !filter_var($ip, FILTER_VALIDATE_IP)) {
        return honeill_visitor_city_detection_empty();
    }
    try {
        $record = $reader->get($ip);
    } catch (\Throwable $e) {
        Honeill_Visitor_City_Detection_Logger::warning('lookup_failed', __('An address couldn\'t be looked up in the database.', 'honeill-visitor-city-detection'), array('exception' => $e->getMessage())); // never the address
        return honeill_visitor_city_detection_empty();
    }
    return honeill_visitor_city_detection_from_record($record, honeill_visitor_city_detection_language());
}

/**
 * Everything known about the current visitor. Uses Visitor Country Detection's IP handling, its
 * salted cache key and, when enabled, Cloudflare's location headers instead of the database.
 *
 * @return array<string,mixed>
 */
function honeill_visitor_city_detection_visitor() {
    static $visitor = null;
    if ($visitor !== null) {
        return $visitor;
    }
    $visitor = honeill_visitor_city_detection_empty();
    if (!function_exists('honeill_visitor_country_detection_client_ip')) {
        return $visitor;
    }

    $from_cf = honeill_visitor_city_detection_from_cloudflare_now();
    if ($from_cf !== null) {
        $visitor = $from_cf;
        return $visitor;
    }

    $ip = honeill_visitor_country_detection_client_ip();
    if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return $visitor;
    }
    $key = wp_hash($ip, 'nonce');
    $cached = wp_cache_get($key, 'honeill_visitor_city_detection');
    if (is_array($cached) && array_keys($cached) === array_keys($visitor)) {
        $visitor = $cached;
        return $visitor;
    }
    $visitor = honeill_visitor_city_detection_lookup($ip);
    if (!honeill_visitor_city_detection_db_ready()) {
        return $visitor; // no City database yet (or only the Country one): don't cache "no city"
    }
    wp_cache_set($key, $visitor, 'honeill_visitor_city_detection', 10 * MINUTE_IN_SECONDS);
    Honeill_Visitor_City_Detection_Logger::debug('lookup', 'Visitor looked up in the database.', array('found_city' => $visitor['city'] !== null)); // never who or where
    return $visitor;
}

/*
 * Filters, in the style of Visitor Country Detection: a value an earlier callback supplied wins.
 *   apply_filters( 'honeill_visitor_city_detection_city', '' )         // 'Newcastle upon Tyne'
 *   apply_filters( 'honeill_visitor_city_detection_region', '' )       // 'England'
 *   apply_filters( 'honeill_visitor_city_detection_region_code', '' )  // 'ENG'
 *   apply_filters( 'honeill_visitor_city_detection_postcode', '' )     // 'NE1' (often partial)
 *   apply_filters( 'honeill_visitor_city_detection_time_zone', '' )    // 'Europe/London'
 *   apply_filters( 'honeill_visitor_city_detection_coordinates', null ) // [ 'latitude', 'longitude', 'radius_km' ] or null
 */
function honeill_visitor_city_detection_filter_field($field) {
    return static function ($value = '') use ($field) {
        if (is_string($value) && $value !== '') {
            return $value;
        }
        $visitor = honeill_visitor_city_detection_visitor();
        return $visitor[$field] !== null ? (string) $visitor[$field] : '';
    };
}
foreach (array('city', 'region', 'region_code', 'postcode', 'time_zone') as $honeill_visitor_city_detection_field) {
    add_filter('honeill_visitor_city_detection_' . $honeill_visitor_city_detection_field, honeill_visitor_city_detection_filter_field($honeill_visitor_city_detection_field));
}
unset($honeill_visitor_city_detection_field);

add_filter('honeill_visitor_city_detection_coordinates', 'honeill_visitor_city_detection_detect_coordinates');
function honeill_visitor_city_detection_detect_coordinates($coordinates = null) {
    if (is_array($coordinates)) {
        return $coordinates;
    }
    $visitor = honeill_visitor_city_detection_visitor();
    if ($visitor['latitude'] === null) {
        return null;
    }
    return array('latitude' => $visitor['latitude'], 'longitude' => $visitor['longitude'], 'radius_km' => $visitor['radius_km']);
}

