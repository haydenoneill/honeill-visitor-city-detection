<?php
/**
 * Logic and Public API contract checks that don't need a WordPress install. WordPress and Visitor
 * Country Detection functions are replaced by small stand-ins below. Run: php tests/run.php
 */

define('ABSPATH', __DIR__ . '/');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);
define('DAY_IN_SECONDS', 86400);

$GLOBALS['options'] = array('honeill_city_log_db' => '1');
$GLOBALS['filters'] = array();
$GLOBALS['shortcodes'] = array();
function add_action($hook, $cb = null) { $GLOBALS['actions'][$hook][] = $cb; }
function add_filter($hook, $cb) { $GLOBALS['filters'][$hook][] = $cb; }
function remove_filter($hook, $cb) { $GLOBALS['filters'][$hook] = array_values(array_filter($GLOBALS['filters'][$hook] ?? array(), function ($c) use ($cb) { return $c !== $cb; })); }
function apply_filters($hook, $value, ...$args) { foreach ($GLOBALS['filters'][$hook] ?? array() as $cb) { $value = $cb($value, ...$args); } return $value; }
function register_activation_hook(...$a) {}
function register_deactivation_hook(...$a) {}
function plugin_basename($f) { return basename(dirname($f)) . '/' . basename($f); }
function __($s) { return $s; }
function esc_attr($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function esc_html__($s) { return esc_html($s); }
function sanitize_text_field($s) { return trim(strip_tags((string) $s)); }
function wp_unslash($s) { return $s; }
function get_option($k, $d = false) { return $GLOBALS['options'][$k] ?? $d; }
function get_locale()
{
    if (!empty($GLOBALS['language_by_region'])) { // a site that chooses its language by where the visitor is
        $GLOBALS['region_then'] = apply_filters('honeill_city_region_code', '');
    }
    return $GLOBALS['locale'] ?? 'en_GB';
}
function wp_enqueue_script($h) { $GLOBALS['enqueued'][] = $h; }
function wp_enqueue_style($h) { $GLOBALS['styles'][] = $h; }
function shortcode_atts($defaults, $atts) { return array_merge($defaults, array_intersect_key((array) $atts, $defaults)); }
function do_shortcode($s) { return $s; }
function register_rest_route($ns, $route, $args) { $GLOBALS['routes'][] = $ns . $route; }
function wp_hash($s) { return hash('sha256', 'salt' . $s); }
function did_action($hook) { return (int) ($GLOBALS['begun'] ?? true); } // WordPress has started, except where a check says it hasn't yet
function wp_cache_get() { return false; }
function current_user_can() { return $GLOBALS['can'] ?? true; }
function get_current_screen() { return ($GLOBALS['screen'] ?? '') === '' ? null : (object) array('id' => $GLOBALS['screen']); }
function wp_cache_set() { $GLOBALS['cache_sets'] = ($GLOBALS['cache_sets'] ?? 0) + 1; return true; }
final class WP_REST_Server { const READABLE = 'GET'; }
function wp_rand($min, $max) { return $GLOBALS['rand'] ?? 2; }
function update_option($k, $v) { $GLOBALS['options'][$k] = $v; return true; }
function wp_count_posts($type) { return (object) array('publish' => $GLOBALS['published'][$type] ?? 0); }
final class Fake_City_WPDB
{
    public $posts = 'wp_posts';
    public $content = array();
    public $prefix = 'wp_';
    public $rows = array();
    public function insert($table, $data) { $this->rows[] = $data; return 1; }
    public function esc_like($s) { return addcslashes($s, '_%\\'); }
    public function prepare($query, ...$args) { return array($query, $args); }
    public function get_var($prepared)
    {
        $needle = str_replace(array('\\_', '\\%'), array('_', '%'), trim($prepared[1][0], '%'));
        foreach ($this->content as $text) {
            if (strpos($text, $needle) !== false) {
                return '1';
            }
        }
        return null;
    }
}
$GLOBALS['wpdb'] = new Fake_City_WPDB();

// Visitor Country Detection 1.10.0's public API, as the add-on uses it.
function honeill_vcd_settings_tabs() { return apply_filters('honeill_vcd_settings_tabs', array()); }
function honeill_vcd_installed_edition() { return $GLOBALS['installed'] ?? 'GeoLite2-City'; }
function honeill_vcd_db_path() { return $GLOBALS['db_path'] ?? __FILE__; } // readable unless a test points it elsewhere
function honeill_vcd_reader() { return $GLOBALS['reader'] ?? false; }
function get_transient($k) { return $GLOBALS['transients'][$k][0] ?? false; }
function set_transient($k, $v, $seconds = 0) { $GLOBALS['transients'][$k] = array($v, $seconds); return true; }
function sanitize_key($s) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $s)); }
function wp_json_encode($v) { return json_encode($v); }
function honeill_vcd_check_edition() {}
function honeill_vcd_client_ip() { return $GLOBALS['client_ip'] ?? ''; }
function honeill_vcd_resolve() { return array('ip' => '', 'cloudflare' => !empty($GLOBALS['cloudflare_hop'])); }

// Already on the running version: the one-time upgrade is checked on its own in tests/upgrade.php
$GLOBALS['options']['honeill_city_version'] = preg_match('/^ \* Version: (\S+)$/m', (string) file_get_contents(dirname(__DIR__) . '/honeill-visitor-city-detection.php'), $m) ? $m[1] : '';
require dirname(__DIR__) . '/honeill-visitor-city-detection.php';
honeill_city_boot();
if (defined('HONEILL_EARLY_ONLY')) { // run again in a process of its own, as nothing has been remembered there yet
    $ask = static function () { return apply_filters('honeill_city_city', ''); };
    $GLOBALS['options'] += array('honeill_city_cloudflare' => '1', 'honeill_city_telemetry' => 'yes', 'honeill_city_telemetry_counts' => 'yes');
    $GLOBALS['rand'] = 1;
    $GLOBALS['begun'] = false;
    $_SERVER['HTTP_CF_IPCITY'] = 'Glasgow';
    $seen = array('plugins loaded' => $ask());
    $GLOBALS['cloudflare_hop'] = true; // the theme has loaded, and names the site's load balancer
    $seen['theme loaded'] = $ask();
    $GLOBALS['cloudflare_hop'] = false; // a visitor who is looked up in the database, on a site that asks again meanwhile
    $GLOBALS['client_ip'] = '81.2.69.160';
    $GLOBALS['language_by_region'] = true;
    $GLOBALS['reader'] = new class { public function get($ip) { return array('city' => array('names' => array('en' => 'London')), 'subdivisions' => array(array('iso_code' => 'ENG'))); } };
    $seen['asked in turn'] = array($ask(), $GLOBALS['region_then'] ?? null);
    $GLOBALS['cloudflare_hop'] = true;
    $GLOBALS['begun'] = true;
    $seen['later'] = $ask();
    echo json_encode($seen + array('counted' => array_values(get_option('honeill_city_lookups', array()))));
    exit;
}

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
    'city' => array('names' => array('en' => 'Newcastle upon Tyne', 'de' => 'Newcastle')),
    'subdivisions' => array(array('iso_code' => 'eng', 'names' => array('en' => 'England', 'fr' => 'Angleterre'))),
    'postal' => array('code' => 'NE1'),
    'location' => array('latitude' => 54.9738, 'longitude' => -1.6132, 'accuracy_radius' => 20, 'time_zone' => 'Europe/London'),
    'country' => array('iso_code' => 'GB'),
);
check('a full City record maps to every field', honeill_city_from_record($record, 'en'), array(
    'city' => 'Newcastle upon Tyne', 'region' => 'England', 'region_code' => 'ENG', 'postcode' => 'NE1',
    'latitude' => 54.9738, 'longitude' => -1.6132, 'radius_km' => 20, 'time_zone' => 'Europe/London',
));
$fr = honeill_city_from_record($record, 'fr');
check('names use the site language where MaxMind has it, English otherwise', array($fr['region'], $fr['city']), array('Angleterre', 'Newcastle upon Tyne'));
check('a country-only record gives nulls, not errors', honeill_city_from_record(array('country' => array('iso_code' => 'GB')), 'en'), honeill_city_empty());
check('a non-record gives nulls', honeill_city_from_record(null), honeill_city_empty());
$odd = honeill_city_from_record(array('subdivisions' => array(array('iso_code' => '<script>')), 'location' => array('time_zone' => '../../etc', 'latitude' => 'x', 'longitude' => 1)), 'en');
check('malformed codes, time zones and coordinates are dropped', array($odd['region_code'], $odd['time_zone'], $odd['latitude']), array(null, null, null));

// --- A database whose records can't be read: MaxMind's C extension names the address in its message. ---
$GLOBALS['reader'] = new class {
    public function get($ip) { throw new RuntimeException('Error looking up ' . $ip . '. The MaxMind DB file\'s search tree is corrupt'); }
};
$entry = '{"exception":"Error looking up [IP address]. The MaxMind DB file\'s search tree is corrupt"}';
$found = array(honeill_city_lookup('81.2.69.160'), honeill_city_lookup('81.2.69.160'), honeill_city_lookup('2001:db8::1'));
check('a lookup that fails gives nulls', $found, array_fill(0, 3, honeill_city_empty()));
check('and is logged once, without the address', array_column($GLOBALS['wpdb']->rows, 'context'), array($entry));
check('for an hour', $GLOBALS['transients'] ?? array(), array('honeill_city_lookup_failed' => array(1, HOUR_IN_SECONDS)));
unset($GLOBALS['transients']);
honeill_city_lookup('2001:db8::1');
check('and again after it, if lookups still fail', array_column($GLOBALS['wpdb']->rows, 'context'), array($entry, $entry));
check('uninstalling clears the marker that limits it', strpos((string) file_get_contents(dirname(__DIR__) . '/uninstall.php'), "delete_transient(\$prefix . '_lookup_failed')") !== false, true);
unset($GLOBALS['reader'], $GLOBALS['transients']);
check('the log is cleaned up by an event WordPress books on every site of a network, not only by the main site\'s licence check', in_array(array('Honeill_City_Logger', 'prune'), $GLOBALS['actions']['wp_privacy_delete_old_export_files'] ?? array(), true), true);

$GLOBALS['locale'] = 'pt_BR';
check('pt_BR maps to MaxMind\'s pt-BR', honeill_city_language(), 'pt-BR');
$GLOBALS['locale'] = 'de_DE_formal';
check('de_DE_formal maps to de', honeill_city_language(), 'de');
$GLOBALS['locale'] = 'cy';
check('an unsupported language falls back to English', honeill_city_language(), 'en');

// --- Cloudflare location headers. ------------------------------------------------------------------
$cf = honeill_city_from_cloudflare(array('HTTP_CF_IPCITY' => 'Glasgow', 'HTTP_CF_REGION' => 'Scotland', 'HTTP_CF_REGION_CODE' => 'sct', 'HTTP_CF_POSTAL_CODE' => 'G1', 'HTTP_CF_IPLATITUDE' => '55.86', 'HTTP_CF_IPLONGITUDE' => '-4.25', 'HTTP_CF_TIMEZONE' => 'Europe/London'));
check('Cloudflare headers map to the same fields, with no radius', $cf, array('city' => 'Glasgow', 'region' => 'Scotland', 'region_code' => 'SCT', 'postcode' => 'G1', 'latitude' => 55.86, 'longitude' => -4.25, 'radius_km' => null, 'time_zone' => 'Europe/London'));
check('no Cloudflare headers, no result', honeill_city_from_cloudflare(array()), null);
check('impossible coordinates are dropped', honeill_city_from_cloudflare(array('HTTP_CF_IPLATITUDE' => '91', 'HTTP_CF_IPLONGITUDE' => '0'))['latitude'], null);

// --- Show for location markup. --------------------------------------------------------------------
check('no rule yet: everyone sees the content', honeill_city_show_markup(array('countries' => ' , '), '<p>Hi</p>'), '<p>Hi</p>');
$show = honeill_city_show_markup(array('countries' => 'GB, ie ,GB', 'label' => 'UK offer'), '<p>Hi</p>');
check('"show" content starts hidden (shown by the script for matching visitors)', strpos($show, ' hidden>') !== false, true);
check('lists are tidied and de-duplicated', strpos($show, 'data-countries="GB, ie"') !== false, true);
check('the view script is enqueued only when needed', $GLOBALS['enqueued'] ?? array(), array('honeill-city-view'));
$hide = honeill_city_show_markup(array('mode' => 'hide', 'cities' => 'Leeds'), 'x');
check('"hide" content starts visible (the fallback without JavaScript)', strpos($hide, 'hidden') === false && strpos($hide, 'data-mode="hide"') !== false, true);
check('attribute values are escaped', strpos(honeill_city_show_markup(array('cities' => 'a"onmouseover=alert(1)'), 'x'), 'a"onmouseover') === false, true);
check('the block styles come with the markup', array_unique($GLOBALS['styles'] ?? array()), array('honeill-visitor-city-detection'));
check('"UK" is read as GB, the code MaxMind gives UK visitors', strpos(honeill_city_show_markup(array('countries' => 'uk, IE, Ukraine'), 'x'), 'data-countries="GB, IE, Ukraine"') !== false, true);
$long = honeill_city_clean_list(str_repeat('é', 120));
check('long names are cut by character and stay valid UTF-8', array(mb_strlen($long), mb_check_encoding($long, 'UTF-8')), array(80, true));
check('the shortcode uses the same markup', honeill_city_shortcode(array('regions' => 'SCT'), 'Scottish offer'), honeill_city_show_markup(array('regions' => 'SCT'), 'Scottish offer'));

// --- Caching: "unknown" because no database is installed must not be cached. ------------------------
$GLOBALS['client_ip'] = '81.2.69.160';
$GLOBALS['cache_sets'] = 0;
check('with no database, the visitor is unknown', honeill_city_visitor(), honeill_city_empty());
check('and that unknown result is not cached', $GLOBALS['cache_sets'], 0);
$GLOBALS['client_ip'] = '';

// --- Cloudflare is only trusted when the setting is on and the request really came through it. -------
$_SERVER['HTTP_CF_IPCITY'] = 'Glasgow';
check('Cloudflare headers are ignored with the setting off', honeill_city_from_cloudflare_now(), null);
$GLOBALS['options']['honeill_city_cloudflare'] = '1';
check('and ignored without a real Cloudflare hop (so city_ready isn\'t claimed)', honeill_city_from_cloudflare_now(), null);
$GLOBALS['cloudflare_hop'] = true;
check('and used with both', honeill_city_from_cloudflare_now()['city'] ?? null, 'Glasgow');
unset($_SERVER['HTTP_CF_IPCITY'], $GLOBALS['options']['honeill_city_cloudflare'], $GLOBALS['cloudflare_hop']);

// --- Asked before WordPress has started, by a plugin and then by a theme that names its proxy, and asked while it is worked out. ---
$seen = json_decode((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -d memory_limit=64M -r ' . escapeshellarg('define("HONEILL_EARLY_ONLY", 1); require ' . var_export(__FILE__, true) . ';')), true);
check('until WordPress has started the city is worked out afresh each time, so naming the proxy counts', array($seen['plugins loaded'] ?? null, $seen['theme loaded'] ?? null, $seen['later'] ?? null), array('', 'Glasgow', 'Glasgow'));
check('a site that chooses its language by the visitor\'s region, and so asks while the answer is worked out, gets "unknown" and then the city', $seen['asked in turn'] ?? null, array('London', ''));
check('and it is one visitor, however often it was asked', $seen['counted'] ?? null, array(20));

// --- Feature counts: sampled lookups, only with the site's yes, and totals only. ---------------------
honeill_city_count_lookup();
check('a lookup writes nothing unless the site shares feature counts', get_option('honeill_city_lookups', 'none'), 'none');
$GLOBALS['options']['honeill_city_telemetry'] = 'yes';
$GLOBALS['options']['honeill_city_telemetry_counts'] = 'yes';
honeill_city_count_lookup();
check('nor does a lookup that isn\'t sampled', get_option('honeill_city_lookups', 'none'), 'none');
$GLOBALS['rand'] = 1;
honeill_city_count_lookup();
honeill_city_count_lookup();
check('a sampled lookup adds 20 to today', get_option('honeill_city_lookups'), array(gmdate('Ymd') => 40));
$old = array();
for ($i = 12; $i >= 1; $i--) {
    $old[gmdate('Ymd', time() - $i * DAY_IN_SECONDS)] = 100;
}
$GLOBALS['options']['honeill_city_lookups'] = $old;
honeill_city_count_lookup();
check('only the last 8 days are kept', count(get_option('honeill_city_lookups')), 8);
$GLOBALS['published']['honeill_city_loc'] = 3;
$GLOBALS['wpdb']->content = array('<!-- wp:paragraph --><p>Hi</p>', '<!-- wp:honeill-city/nearest-location /-->');
$GLOBALS['options']['honeill_city_cloudflare'] = '1';
check('the feature counts are totals and yes/no answers only', honeill_city_telemetry_metrics(array()), array(
    'block_show_for_location' => false,
    'block_nearest_location' => true,
    'shortcode' => false,
    'locations' => 3,
    'city_database' => honeill_city_db_ready(),
    'cloudflare' => true,
    'lookups_7d' => 6 * 100 + 20,
));
unset($GLOBALS['rand'], $GLOBALS['published'], $GLOBALS['options']['honeill_city_lookups'], $GLOBALS['options']['honeill_city_telemetry'], $GLOBALS['options']['honeill_city_telemetry_counts'], $GLOBALS['options']['honeill_city_cloudflare']);
$GLOBALS['wpdb']->content = array();

// --- Block editor scripts change version when the file changes, so editors never get a stale copy. ----
foreach (array('show-for-location', 'nearest-location') as $block) {
    $asset = require dirname(__DIR__) . "/blocks/{$block}/index.asset.php";
    check("{$block} editor script version follows the file", $asset['version'], (string) filemtime(dirname(__DIR__) . "/blocks/{$block}/index.js"));
}

// --- Public API contract: never rename or remove in a minor release. ----------------------------------
foreach (array('ready', 'edition', 'lookup', 'visitor', 'from_record', 'from_cloudflare', 'empty', 'locations') as $fn) {
    check("public function honeill_city_{$fn}() exists", function_exists('honeill_city_' . $fn), true);
}
foreach (array('city', 'region', 'region_code', 'postcode', 'time_zone', 'coordinates') as $hook) {
    check("filter honeill_city_{$hook} is answered", !empty($GLOBALS['filters']['honeill_city_' . $hook]), true);
}
check('the lookup returns exactly these fields', array_keys(honeill_city_lookup('81.2.69.160')), array('city', 'region', 'region_code', 'postcode', 'latitude', 'longitude', 'radius_km', 'time_zone'));
check('an earlier filter value wins', apply_filters('honeill_city_city', 'Durham'), 'Durham');
check('Visitor Country Detection is asked for the City database', apply_filters('honeill_vcd_edition', 'GeoLite2-Country'), 'GeoLite2-City');
check('the City and Locations tabs are added to Visitor Country Detection\'s settings screen', apply_filters('honeill_vcd_settings_tabs', array()), array('city' => 'City', 'locations' => 'Locations'));
honeill_city_register_rest();
check('REST route /location', in_array('honeill-visitor-city-detection/v1/location', $GLOBALS['routes'] ?? array(), true), true);
check('block and shortcode names', array(json_decode(file_get_contents(dirname(__DIR__) . '/blocks/show-for-location/block.json'), true)['name'], json_decode(file_get_contents(dirname(__DIR__) . '/blocks/nearest-location/block.json'), true)['name']), array('honeill-city/show-for-location', 'honeill-city/nearest-location'));

// --- The "needs Visitor Country Detection" notice stays where it can be acted on (WordPress.org guideline 11). ---
function honeill_city_notice_on(string $screen): bool
{
    $GLOBALS['screen'] = $screen;
    ob_start();
    honeill_city_requires_notice();
    return ob_get_clean() !== '';
}
check('the "needs Visitor Country Detection" notice shows on Plugins, Updates and the settings screen', array_map('honeill_city_notice_on', array('plugins', 'plugins-network', 'update-core', 'update-core-network', 'settings_page_honeill-visitor-country-detection')), array(true, true, true, true, true));
check('and on no other admin page', array_map('honeill_city_notice_on', array('dashboard', 'edit-post', 'upload', 'edit-honeill_city_loc', '')), array(false, false, false, false, false));
$GLOBALS['can'] = false;
check('and never for someone who can\'t manage plugins', honeill_city_notice_on('plugins'), false);
unset($GLOBALS['can'], $GLOBALS['screen']);

// The one-time upgrade has its own stand-ins, so it runs in its own process
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/upgrade.php'), $upgrade_failed);
$failures += $upgrade_failed ? 1 : 0;
// So have the checks of what every HONeill plugin shares
foreach (array('telemetry', 'logger', 'uninstall') as $shared) {
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/' . $shared . '.php'), $shared_failed);
    $failures += $shared_failed ? 1 : 0;
}

echo $failures ? "\n{$failures} check(s) failed.\n" : "\nAll checks passed.\n";
exit($failures ? 1 : 0);
