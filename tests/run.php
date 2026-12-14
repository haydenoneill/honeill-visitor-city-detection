<?php
/**
 * Logic and Public API contract checks that don't need a WordPress install. WordPress and Visitor
 * Country Detection functions are replaced by small stand-ins below. Run: php tests/run.php
 */

define('ABSPATH', __DIR__ . '/');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);
define('DAY_IN_SECONDS', 86400);

$GLOBALS['options'] = array('honeill_visitor_city_detection_log_db' => '1');
$GLOBALS['filters'] = array();
$GLOBALS['shortcodes'] = array();
function add_action(...$a) {}
function add_filter($hook, $cb) { $GLOBALS['filters'][$hook][] = $cb; }
function remove_filter($hook, $cb) { $GLOBALS['filters'][$hook] = array_values(array_filter($GLOBALS['filters'][$hook] ?? array(), function ($c) use ($cb) { return $c !== $cb; })); }
function apply_filters($hook, $value, ...$args) { foreach ($GLOBALS['filters'][$hook] ?? array() as $cb) { $value = $cb($value, ...$args); } return $value; }
function register_activation_hook(...$a) {}
function register_deactivation_hook(...$a) {}
function plugin_basename($f) { return basename(dirname($f)) . '/' . basename($f); }
function __($s) { return $s; }
function esc_attr($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function sanitize_text_field($s) { return trim(strip_tags((string) $s)); }
function wp_unslash($s) { return $s; }
function get_option($k, $d = false) { return $GLOBALS['options'][$k] ?? $d; }
function get_locale() { return $GLOBALS['locale'] ?? 'en_GB'; }
function wp_enqueue_script($h) { $GLOBALS['enqueued'][] = $h; }
function wp_enqueue_style($h) { $GLOBALS['styles'][] = $h; }
function shortcode_atts($defaults, $atts) { return array_merge($defaults, array_intersect_key((array) $atts, $defaults)); }
function do_shortcode($s) { return $s; }
function register_rest_route($ns, $route, $args) { $GLOBALS['routes'][] = $ns . $route; }
function wp_hash($s) { return hash('sha256', 'salt' . $s); }
function wp_cache_get() { return false; }
function wp_cache_set() { $GLOBALS['cache_sets'] = ($GLOBALS['cache_sets'] ?? 0) + 1; return true; }
final class WP_REST_Server { const READABLE = 'GET'; }

// Visitor Country Detection 1.6.1's public API, as the add-on uses it.
function honeill_visitor_country_detection_settings_tabs() { return apply_filters('honeill_visitor_country_detection_settings_tabs', array()); }
function honeill_visitor_country_detection_installed_edition() { return $GLOBALS['installed'] ?? 'GeoLite2-City'; }
function honeill_visitor_country_detection_db_path() { return $GLOBALS['db_path'] ?? __FILE__; } // readable unless a test points it elsewhere
function honeill_visitor_country_detection_reader() { return false; }
function honeill_visitor_country_detection_check_edition() {}
function honeill_visitor_country_detection_client_ip() { return $GLOBALS['client_ip'] ?? ''; }
function honeill_visitor_country_detection_resolve() { return array('ip' => '', 'cloudflare' => !empty($GLOBALS['cloudflare_hop'])); }

require dirname(__DIR__) . '/honeill-visitor-city-detection.php';
honeill_visitor_city_detection_boot();

$failures = 0;
function check(string $name, $actual, $expected): void
{
    global $failures;
    if ($actual === $expected) {
        echo "ok   {$name}\n";
        return;
    }
    $failures++;
    echo "FAIL {$name}\n     expected: " . var_export($expected, true) . "\n     actual:   " . var_export($actual, true) . "\n";
}

// --- MaxMind City records (shapes as MaxMind documents them). ----------------------------------------
$record = array(
    'city'         => array('names' => array('en' => 'Newcastle upon Tyne', 'de' => 'Newcastle')),
    'subdivisions' => array(array('iso_code' => 'eng', 'names' => array('en' => 'England', 'fr' => 'Angleterre'))),
    'postal'       => array('code' => 'NE1'),
    'location'     => array('latitude' => 54.9738, 'longitude' => -1.6132, 'accuracy_radius' => 20, 'time_zone' => 'Europe/London'),
    'country'      => array('iso_code' => 'GB'),
);
check('a full City record maps to every field', honeill_visitor_city_detection_from_record($record, 'en'), array(
    'city' => 'Newcastle upon Tyne', 'region' => 'England', 'region_code' => 'ENG', 'postcode' => 'NE1',
    'latitude' => 54.9738, 'longitude' => -1.6132, 'radius_km' => 20, 'time_zone' => 'Europe/London',
));
$fr = honeill_visitor_city_detection_from_record($record, 'fr');
check('names use the site language where MaxMind has it, English otherwise', array($fr['region'], $fr['city']), array('Angleterre', 'Newcastle upon Tyne'));
check('a country-only record gives nulls, not errors', honeill_visitor_city_detection_from_record(array('country' => array('iso_code' => 'GB')), 'en'), honeill_visitor_city_detection_empty());
check('a non-record gives nulls', honeill_visitor_city_detection_from_record(null), honeill_visitor_city_detection_empty());
$odd = honeill_visitor_city_detection_from_record(array('subdivisions' => array(array('iso_code' => '<script>')), 'location' => array('time_zone' => '../../etc', 'latitude' => 'x', 'longitude' => 1)), 'en');
check('malformed codes, time zones and coordinates are dropped', array($odd['region_code'], $odd['time_zone'], $odd['latitude']), array(null, null, null));

$GLOBALS['locale'] = 'pt_BR';
check('pt_BR maps to MaxMind\'s pt-BR', honeill_visitor_city_detection_language(), 'pt-BR');
$GLOBALS['locale'] = 'de_DE_formal';
check('de_DE_formal maps to de', honeill_visitor_city_detection_language(), 'de');
$GLOBALS['locale'] = 'cy';
check('an unsupported language falls back to English', honeill_visitor_city_detection_language(), 'en');

// --- Cloudflare location headers. ------------------------------------------------------------------
$cf = honeill_visitor_city_detection_from_cloudflare(array('HTTP_CF_IPCITY' => 'Glasgow', 'HTTP_CF_REGION' => 'Scotland', 'HTTP_CF_REGION_CODE' => 'sct', 'HTTP_CF_POSTAL_CODE' => 'G1', 'HTTP_CF_IPLATITUDE' => '55.86', 'HTTP_CF_IPLONGITUDE' => '-4.25', 'HTTP_CF_TIMEZONE' => 'Europe/London'));
check('Cloudflare headers map to the same fields, with no radius', $cf, array('city' => 'Glasgow', 'region' => 'Scotland', 'region_code' => 'SCT', 'postcode' => 'G1', 'latitude' => 55.86, 'longitude' => -4.25, 'radius_km' => null, 'time_zone' => 'Europe/London'));
check('no Cloudflare headers, no result', honeill_visitor_city_detection_from_cloudflare(array()), null);
check('impossible coordinates are dropped', honeill_visitor_city_detection_from_cloudflare(array('HTTP_CF_IPLATITUDE' => '91', 'HTTP_CF_IPLONGITUDE' => '0'))['latitude'], null);

// --- Show for location markup. --------------------------------------------------------------------
check('no rule yet: everyone sees the content', honeill_visitor_city_detection_show_markup(array('countries' => ' , '), '<p>Hi</p>'), '<p>Hi</p>');
$show = honeill_visitor_city_detection_show_markup(array('countries' => 'GB, ie ,GB', 'label' => 'UK offer'), '<p>Hi</p>');
check('"show" content starts hidden (shown by the script for matching visitors)', strpos($show, ' hidden>') !== false, true);
check('lists are tidied and de-duplicated', strpos($show, 'data-countries="GB, ie"') !== false, true);
check('the view script is enqueued only when needed', $GLOBALS['enqueued'] ?? array(), array('honeill-visitor-city-detection-view'));
$hide = honeill_visitor_city_detection_show_markup(array('mode' => 'hide', 'cities' => 'Leeds'), 'x');
check('"hide" content starts visible (the fallback without JavaScript)', strpos($hide, 'hidden') === false && strpos($hide, 'data-mode="hide"') !== false, true);
check('attribute values are escaped', strpos(honeill_visitor_city_detection_show_markup(array('cities' => 'a"onmouseover=alert(1)'), 'x'), 'a"onmouseover') === false, true);
check('the block styles come with the markup', array_unique($GLOBALS['styles'] ?? array()), array('honeill-visitor-city-detection'));
check('"UK" is read as GB, the code MaxMind gives UK visitors', strpos(honeill_visitor_city_detection_show_markup(array('countries' => 'uk, IE, Ukraine'), 'x'), 'data-countries="GB, IE, Ukraine"') !== false, true);
$long = honeill_visitor_city_detection_clean_list(str_repeat('é', 120));
check('long names are cut by character and stay valid UTF-8', array(mb_strlen($long), mb_check_encoding($long, 'UTF-8')), array(80, true));
check('the shortcode uses the same markup', honeill_visitor_city_detection_shortcode(array('regions' => 'SCT'), 'Scottish offer'), honeill_visitor_city_detection_show_markup(array('regions' => 'SCT'), 'Scottish offer'));

// --- Caching: "unknown" because no database is installed must not be cached. ------------------------
$GLOBALS['client_ip'] = '81.2.69.160';
$GLOBALS['cache_sets'] = 0;
check('with no database, the visitor is unknown', honeill_visitor_city_detection_visitor(), honeill_visitor_city_detection_empty());
check('and that unknown result is not cached', $GLOBALS['cache_sets'], 0);
$GLOBALS['client_ip'] = '';

// --- Cloudflare is only trusted when the setting is on and the request really came through it. -------
$_SERVER['HTTP_CF_IPCITY'] = 'Glasgow';
check('Cloudflare headers are ignored with the setting off', honeill_visitor_city_detection_from_cloudflare_now(), null);
$GLOBALS['options']['honeill_visitor_city_detection_cloudflare'] = '1';
check('and ignored without a real Cloudflare hop (so city_ready isn\'t claimed)', honeill_visitor_city_detection_from_cloudflare_now(), null);
$GLOBALS['cloudflare_hop'] = true;
check('and used with both', honeill_visitor_city_detection_from_cloudflare_now()['city'] ?? null, 'Glasgow');
unset($_SERVER['HTTP_CF_IPCITY'], $GLOBALS['options']['honeill_visitor_city_detection_cloudflare'], $GLOBALS['cloudflare_hop']);

// --- Block editor scripts change version when the file changes, so editors never get a stale copy. ----
foreach (array('show-for-location', 'nearest-location') as $block) {
    $asset = require dirname(__DIR__) . "/blocks/{$block}/index.asset.php";
    check("{$block} editor script version follows the file", $asset['version'], (string) filemtime(dirname(__DIR__) . "/blocks/{$block}/index.js"));
}

// --- Public API contract: never rename or remove in a minor release. ----------------------------------
foreach (array('ready', 'edition', 'lookup', 'visitor', 'from_record', 'from_cloudflare', 'empty', 'locations') as $fn) {
    check("public function honeill_visitor_city_detection_{$fn}() exists", function_exists('honeill_visitor_city_detection_' . $fn), true);
}
foreach (array('city', 'region', 'region_code', 'postcode', 'time_zone', 'coordinates') as $hook) {
    check("filter honeill_visitor_city_detection_{$hook} is answered", !empty($GLOBALS['filters']['honeill_visitor_city_detection_' . $hook]), true);
}
check('the lookup returns exactly these fields', array_keys(honeill_visitor_city_detection_lookup('81.2.69.160')), array('city', 'region', 'region_code', 'postcode', 'latitude', 'longitude', 'radius_km', 'time_zone'));
check('an earlier filter value wins', apply_filters('honeill_visitor_city_detection_city', 'Durham'), 'Durham');
check('Visitor Country Detection is asked for the City database', apply_filters('honeill_visitor_country_detection_edition', 'GeoLite2-Country'), 'GeoLite2-City');
check('the City and Locations tabs are added to Visitor Country Detection\'s settings screen', apply_filters('honeill_visitor_country_detection_settings_tabs', array()), array('city' => 'City', 'locations' => 'Locations'));
honeill_visitor_city_detection_register_rest();
check('REST route /location', in_array('honeill-visitor-city-detection/v1/location', $GLOBALS['routes'] ?? array(), true), true);
check('block and shortcode names', array(json_decode(file_get_contents(dirname(__DIR__) . '/blocks/show-for-location/block.json'), true)['name'], json_decode(file_get_contents(dirname(__DIR__) . '/blocks/nearest-location/block.json'), true)['name']), array('honeill-city/show-for-location', 'honeill-city/nearest-location'));

echo $failures ? "\n{$failures} check(s) failed.\n" : "\nAll checks passed.\n";
exit($failures ? 1 : 0);
