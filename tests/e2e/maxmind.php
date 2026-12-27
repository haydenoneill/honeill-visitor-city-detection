<?php
/**
 * Must-use plugin for the throwaway test site only: a stand-in for MaxMind, so that Visitor Country Detection has a
 * City database to download. It holds none of MaxMind's data. Two records of our own are written in MaxMind's file
 * format: addresses up to 127.255.255.255 are in Newcastle, the rest in Glasgow. There are no IPv6 addresses, so
 * looking one up fails inside the reader, with the address in the reader's message.
 *
 * 02-journeys.spec.js copies it into the site.
 */

// WordPress's background jobs, downloads among them, run when a test asks (wp cron event run) and not behind a page
// load, where they would overlap what the test is doing.
define('DISABLE_WP_CRON', true);

define('HONEILL_VCD_ACCOUNT_ID', '1');
define('HONEILL_VCD_LICENSE_KEY', 'not_a_real_licence_key');

/** One value as the format stores it: a byte or two for its type and size, then the value. */
function honeill_e2e_mmdb($value) {
    $list = is_array($value) && $value === array_values($value);
    if (is_string($value)) {
        list($type, $size, $body) = array(2, strlen($value), $value);
    } elseif (is_float($value)) {
        list($type, $size, $body) = array(3, 8, pack('E', $value));
    } elseif (is_int($value)) {
        list($type, $size, $body) = array(6, 4, pack('N', $value));
    } else {
        list($type, $size, $body) = array($list ? 11 : 7, count($value), '');
        foreach ($value as $key => $item) {
            $body .= ($list ? '' : honeill_e2e_mmdb($key)) . honeill_e2e_mmdb($item);
        }
    }
    $short = min($size, 29);
    return ($type > 7 ? chr($short) . chr($type - 7) : chr($type << 5 | $short)) . ($size > 28 ? chr($size - 29) : '') . $body;
}

function honeill_e2e_place($city, $region, $code, $postcode, $latitude, $longitude) {
    return honeill_e2e_mmdb(array(
        'city' => array('names' => array('en' => $city)),
        'continent' => array('code' => 'EU'),
        'country' => array('iso_code' => 'GB'),
        'location' => array('accuracy_radius' => 20, 'latitude' => $latitude, 'longitude' => $longitude, 'time_zone' => 'Europe/London'),
        'postal' => array('code' => $postcode),
        'subdivisions' => array(array('iso_code' => $code, 'names' => array('en' => $region))),
    ));
}

/** The database, in the .tar.gz MaxMind sends it in. */
function honeill_e2e_archive($edition) {
    $newcastle = honeill_e2e_place('Newcastle upon Tyne', 'England', 'ENG', 'NE1', 54.9738, -1.6132);
    $glasgow = honeill_e2e_place('Glasgow', 'Scotland', 'SCT', 'G1', 55.8642, -4.2518);
    // The search tree is one node: an address's first bit picks the left or the right half, and each half holds the
    // place of its record, counted from the end of the tree (one node, then 16 empty bytes).
    $tree = substr(pack('N', 1 + 16), 1) . substr(pack('N', 1 + 16 + strlen($newcastle)), 1);
    $file = $tree . str_repeat("\0", 16) . $newcastle . $glasgow . "\xAB\xCD\xEFMaxMind.com" . honeill_e2e_mmdb(array(
        'binary_format_major_version' => 2,
        'binary_format_minor_version' => 0,
        'build_epoch' => filemtime(__FILE__),
        'database_type' => $edition,
        'description' => array('en' => 'Made up for tests'),
        'ip_version' => 4,
        'languages' => array('en'),
        'node_count' => 1,
        'record_size' => 24,
    ));
    $header = str_pad(str_pad($edition . '.mmdb', 124, "\0") . sprintf('%011o', strlen($file)), 156, "\0") . '0';
    return gzencode(str_pad($header, 512, "\0") . $file . str_repeat("\0", 1024));
}

add_filter('pre_http_request', static function ($response, $args, $url) {
    if (wp_parse_url($url, PHP_URL_HOST) !== 'download.maxmind.com') {
        return $response;
    }
    $answer = array('headers' => array(), 'body' => '', 'response' => array('code' => 200, 'message' => 'OK'), 'cookies' => array(), 'filename' => null);
    if (empty($args['stream'])) {
        // Asked with the licence key, MaxMind replies with an address to fetch the file from without it.
        return array('headers' => array('location' => $url), 'response' => array('code' => 302, 'message' => 'Found')) + $answer;
    }
    $archive = honeill_e2e_archive(strpos($url, 'GeoLite2-City') !== false ? 'GeoLite2-City' : 'GeoLite2-Country');
    file_put_contents($args['filename'], substr($url, -7) === '.sha256' ? hash('sha256', $archive) : $archive);
    return $answer;
}, 20, 3);
