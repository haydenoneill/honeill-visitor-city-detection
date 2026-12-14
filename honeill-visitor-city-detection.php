<?php
/**
 * Plugin Name: Honeill Visitor City Detection
 * Description: Adds city, region, postcode, approximate coordinates and time zone to Honeill Visitor Country Detection, with a Show for location block and a Nearest location block that both work with page caching.
 * Version: 0.1.0
 * Author: Hayden O'Neill
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: honeill-visitor-city-detection
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: honeill-visitor-country-detection
 *
 * This product includes GeoLite2 Data created by MaxMind, available from https://www.maxmind.com.
 *
 * Honeill Visitor City Detection is free software: you can redistribute it and/or modify it under the terms of the
 * GNU General Public License as published by the Free Software Foundation, either version 2 of the
 * License, or (at your option) any later version.
 */

if (!defined('ABSPATH')) {
    exit;
}

const HONEILL_VISITOR_CITY_DETECTION_VERSION = '0.1.0';
const HONEILL_VISITOR_CITY_DETECTION_FILE = __FILE__;

require_once __DIR__ . '/includes/logger.php';
Honeill_Visitor_City_Detection_Logger::boot();
require_once __DIR__ . '/includes/telemetry.php';
Honeill_Visitor_City_Detection_Telemetry::boot(__FILE__, HONEILL_VISITOR_CITY_DETECTION_VERSION, array('settings_page_honeill-visitor-country-detection'));

/** Visitor Country Detection 1.6.1 or later is active (it owns the database this plugin reads, and the settings screen). */
function honeill_visitor_city_detection_ready() {
    return function_exists('honeill_visitor_country_detection_settings_tabs') && function_exists('honeill_visitor_country_detection_reader');
}

add_action('plugins_loaded', 'honeill_visitor_city_detection_boot');
function honeill_visitor_city_detection_boot() {
    if (!honeill_visitor_city_detection_ready()) {
        add_action('admin_notices', 'honeill_visitor_city_detection_requires_notice');
        return;
    }
    add_filter('honeill_visitor_country_detection_edition', 'honeill_visitor_city_detection_edition');
    require_once __DIR__ . '/includes/lookup.php';
    require_once __DIR__ . '/includes/locations.php';
    require_once __DIR__ . '/includes/blocks.php';
    add_action('honeill_visitor_country_detection_licence_check', array('Honeill_Visitor_City_Detection_Logger', 'prune'));
    add_filter('honeill_visitor_country_detection_settings_tabs', 'honeill_visitor_city_detection_tab');
    add_action('honeill_visitor_country_detection_settings_tab_city', 'honeill_visitor_city_detection_settings_page');
    add_action('honeill_visitor_country_detection_logs_tab_after', 'honeill_visitor_city_detection_logs_tab');
}

/** The City tab on Visitor Country Detection's settings screen: one place for everything about visitor location. */
function honeill_visitor_city_detection_tab($tabs) {
    $tabs['city'] = __('City', 'honeill-visitor-city-detection');
    $tabs['locations'] = __('Locations', 'honeill-visitor-city-detection');
    return $tabs;
}

function honeill_visitor_city_detection_requires_notice() {
    if (!current_user_can('activate_plugins')) {
        return;
    }
    echo '<div class="notice notice-error"><p>' . esc_html__('Honeill Visitor City Detection needs Honeill Visitor Country Detection 1.6.1 or later. Update or activate it, then city detection starts automatically.', 'honeill-visitor-city-detection') . '</p></div>';
}

/** Ask Visitor Country Detection for MaxMind's City database (it has the same country data, plus city fields). */
function honeill_visitor_city_detection_edition() {
    return 'GeoLite2-City';
}

/**
 * Switch the database straight away on activation and deactivation, instead of at the next
 * weekly update. Clearing the retry guard means an earlier failed attempt doesn't delay a switch
 * someone has just asked for.
 */
register_activation_hook(__FILE__, 'honeill_visitor_city_detection_activate');
function honeill_visitor_city_detection_activate() {
    Honeill_Visitor_City_Detection_Logger::maybe_install();
    if (honeill_visitor_city_detection_ready()) {
        add_filter('honeill_visitor_country_detection_edition', 'honeill_visitor_city_detection_edition');
        delete_transient('honeill_visitor_country_detection_switch_tried');
        honeill_visitor_country_detection_check_edition();
    }
}

register_deactivation_hook(__FILE__, 'honeill_visitor_city_detection_deactivate');
function honeill_visitor_city_detection_deactivate() {
    remove_filter('honeill_visitor_country_detection_edition', 'honeill_visitor_city_detection_edition');
    Honeill_Visitor_City_Detection_Telemetry::unschedule();
    if (honeill_visitor_city_detection_ready()) {
        delete_transient('honeill_visitor_country_detection_switch_tried');
        honeill_visitor_country_detection_check_edition();
    }
}

/* ---------------------------------------------------------------------------
 * REST: GET /wp-json/honeill-visitor-city-detection/v1/location
 * ------------------------------------------------------------------------- */

/** Whether the City database is really on disk (not just recorded as installed: the licence rules can delete it). */
function honeill_visitor_city_detection_db_ready() {
    return honeill_visitor_city_detection_ready()
        && honeill_visitor_country_detection_installed_edition() === 'GeoLite2-City'
        && is_readable(honeill_visitor_country_detection_db_path())
        && honeill_visitor_country_detection_reader(); // also false for a database past MaxMind's 30 days
}

add_action('rest_api_init', 'honeill_visitor_city_detection_register_rest');
function honeill_visitor_city_detection_register_rest() {
    if (!honeill_visitor_city_detection_ready()) {
        return;
    }
    register_rest_route('honeill-visitor-city-detection/v1', '/location', array(
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => 'honeill_visitor_city_detection_rest_location',
        'permission_callback' => '__return_true', // only ever describes the person asking
    ));
}

function honeill_visitor_city_detection_rest_location() {
    // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- reading Visitor Country Detection's documented filters, which this add-on extends.
    $response = new WP_REST_Response(array_merge(
        array(
            'country'   => apply_filters('honeill_visitor_country_detection_country_code', ''),
            'continent' => apply_filters('honeill_visitor_country_detection_continent_code', ''),
            'in_eu'     => (bool) apply_filters('honeill_visitor_country_detection_in_eu', false),
        ),
        honeill_visitor_city_detection_visitor(),
        array('city_ready' => honeill_visitor_city_detection_db_ready() || honeill_visitor_city_detection_from_cloudflare_now() !== null)
    ));
    // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
    foreach (wp_get_nocache_headers() as $name => $value) {
        $response->header($name, $value);
    }
    return $response;
}

/* ---------------------------------------------------------------------------
 * Privacy and Site Health
 * ------------------------------------------------------------------------- */

add_action('admin_init', 'honeill_visitor_city_detection_privacy_policy');
function honeill_visitor_city_detection_privacy_policy() {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }
    $content = '<p class="privacy-policy-tutorial">' . esc_html__('Honeill Visitor City Detection works out a visitor\'s approximate city, region, partial postcode, area and time zone from their IP address, on your own server (or from Cloudflare\'s location headers, if you turned that on). The result is accurate to an area, sometimes a few kilometres across and sometimes hundreds, never to a street or household. Nothing is stored about visitors; with a persistent object cache the result is kept for up to 10 minutes under a scrambled key. The visitor\'s browser also keeps it for the rest of their visit (session storage) so blocks don\'t ask again on every page. If you turned on analytics events, the label of the location-based content shown is sent to your tag manager, subject to your cookie consent setup.', 'honeill-visitor-city-detection') . '</p>'
        . '<p><strong class="privacy-policy-tutorial">' . esc_html__('Suggested text:', 'honeill-visitor-city-detection') . ' </strong>'
        . esc_html__('When you visit this site, we use your IP address to work out your approximate location (for example your town or region), so we can show you relevant content such as your nearest branch. This happens on our own server: your IP address and location are not stored for this purpose or shared with anyone. The lookup uses GeoLite2 data created by MaxMind.', 'honeill-visitor-city-detection') . '</p>';
    wp_add_privacy_policy_content(__('Honeill Visitor City Detection', 'honeill-visitor-city-detection'), wp_kses_post($content));
}

add_filter('site_status_tests', 'honeill_visitor_city_detection_site_health_tests');
function honeill_visitor_city_detection_site_health_tests($tests) {
    $tests['direct']['honeill_visitor_city_detection'] = array(
        'label' => __('Visitor city database', 'honeill-visitor-city-detection'),
        'test'  => 'honeill_visitor_city_detection_site_health',
    );
    return $tests;
}

/** @return array<string,mixed> */
function honeill_visitor_city_detection_site_health() {
    $result = array(
        'label'       => __('City detection is working', 'honeill-visitor-city-detection'),
        'status'      => 'good',
        'badge'       => array('label' => __('Visitor city', 'honeill-visitor-city-detection'), 'color' => 'blue'),
        'description' => '<p>' . esc_html__('The City database is installed, so visitors\' approximate city, region and area can be detected.', 'honeill-visitor-city-detection') . '</p>',
        'actions'     => '<p><a href="' . esc_url(honeill_visitor_city_detection_settings_url()) . '">' . esc_html__('Open the city detection settings', 'honeill-visitor-city-detection') . '</a></p>',
        'test'        => 'honeill_visitor_city_detection',
    );
    if (!honeill_visitor_city_detection_ready()) {
        $result['status'] = 'critical';
        $result['label'] = __('City detection needs Visitor Country Detection 1.6.1 or later', 'honeill-visitor-city-detection');
        $result['description'] = '<p>' . esc_html__('Update or activate Honeill Visitor Country Detection.', 'honeill-visitor-city-detection') . '</p>';
    } elseif (!honeill_visitor_city_detection_db_ready()) {
        $result['status'] = 'recommended';
        $result['label'] = __('The City database hasn\'t been downloaded yet', 'honeill-visitor-city-detection');
        $result['description'] = '<p>' . esc_html__('Visitor Country Detection downloads it in the background once a MaxMind licence key is set. Until then only the country is known. Check its settings screen for errors.', 'honeill-visitor-city-detection') . '</p>';
    } elseif (($errors = Honeill_Visitor_City_Detection_Logger::count_since(Honeill_Visitor_City_Detection_Logger::ERROR, time() - DAY_IN_SECONDS)) > 0) {
        $result['status'] = 'recommended';
        /* translators: %d: number of errors. */
        $result['label'] = sprintf(_n('City detection logged %d error in the last 24 hours', 'City detection logged %d errors in the last 24 hours', $errors, 'honeill-visitor-city-detection'), $errors);
        $result['description'] = '<p>' . esc_html__('The log explains what happened and what to do.', 'honeill-visitor-city-detection') . '</p>';
        $result['actions'] = '<p><a href="' . esc_url(add_query_arg('tab', 'logs', honeill_visitor_city_detection_settings_url())) . '">' . esc_html__('Open the log', 'honeill-visitor-city-detection') . '</a></p>';
    }
    return $result;
}

/* ---------------------------------------------------------------------------
 * The City tab and log section on Visitor Country Detection's settings screen
 * ------------------------------------------------------------------------- */

function honeill_visitor_city_detection_settings_url() {
    return admin_url('options-general.php?page=honeill-visitor-country-detection&tab=city');
}

add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'honeill_visitor_city_detection_action_links');
function honeill_visitor_city_detection_action_links($links) {
    if (!honeill_visitor_city_detection_ready()) {
        return $links; // its settings live on Visitor Country Detection's screen
    }
    array_unshift($links, '<a href="' . esc_url(honeill_visitor_city_detection_settings_url()) . '">' . esc_html__('Settings', 'honeill-visitor-city-detection') . '</a>');
    return $links;
}

/** One-shot admin notice for the current user. */
function honeill_visitor_city_detection_set_notice($type, $message) {
    set_transient('honeill_visitor_city_detection_notice_' . get_current_user_id(), array('type' => $type, 'msg' => $message), MINUTE_IN_SECONDS);
}

add_action('admin_post_honeill_visitor_city_detection_save', 'honeill_visitor_city_detection_handle_save');
function honeill_visitor_city_detection_handle_save() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to do this.', 'honeill-visitor-city-detection'));
    }
    check_admin_referer('honeill_visitor_city_detection_save', '_honeill_visitor_city_detection_save_nonce');
    update_option('honeill_visitor_city_detection_cloudflare', empty($_POST['cloudflare']) ? '0' : '1', true);
    update_option('honeill_visitor_city_detection_track', empty($_POST['track']) ? '0' : '1');
    honeill_visitor_city_detection_set_notice('success', __('Settings saved.', 'honeill-visitor-city-detection'));
    wp_safe_redirect(honeill_visitor_city_detection_settings_url());
    exit;
}

add_action('admin_post_honeill_visitor_city_detection_lookup', 'honeill_visitor_city_detection_handle_lookup');
function honeill_visitor_city_detection_handle_lookup() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to do this.', 'honeill-visitor-city-detection'));
    }
    check_admin_referer('honeill_visitor_city_detection_lookup', '_honeill_visitor_city_detection_lookup_nonce');
    $ip = isset($_POST['ip']) ? trim(sanitize_text_field(wp_unslash($_POST['ip']))) : '';
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        honeill_visitor_city_detection_set_notice('error', __('That isn\'t a valid IPv4 or IPv6 address.', 'honeill-visitor-city-detection'));
    } elseif (!honeill_visitor_city_detection_ready() || !honeill_visitor_city_detection_db_ready()) {
        honeill_visitor_city_detection_set_notice('warning', __('The City database isn\'t installed yet, so nothing can be looked up.', 'honeill-visitor-city-detection'));
    } else {
        set_transient('honeill_visitor_city_detection_lookup_' . get_current_user_id(), array('ip' => $ip) + honeill_visitor_city_detection_lookup($ip), MINUTE_IN_SECONDS);
    }
    wp_safe_redirect(honeill_visitor_city_detection_settings_url());
    exit;
}

add_action('admin_post_honeill_visitor_city_detection_log', 'honeill_visitor_city_detection_handle_log');
function honeill_visitor_city_detection_handle_log() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to do this.', 'honeill-visitor-city-detection'));
    }
    check_admin_referer('honeill_visitor_city_detection_log', isset($_POST['_honeill_visitor_city_detection_clear_nonce']) ? '_honeill_visitor_city_detection_clear_nonce' : '_honeill_visitor_city_detection_level_nonce');
    if (isset($_POST['clear'])) {
        Honeill_Visitor_City_Detection_Logger::clear();
        honeill_visitor_city_detection_set_notice('success', __('Log cleared.', 'honeill-visitor-city-detection'));
    } else {
        Honeill_Visitor_City_Detection_Logger::set_level(isset($_POST['level']) ? absint($_POST['level']) : Honeill_Visitor_City_Detection_Logger::WARNING);
        honeill_visitor_city_detection_set_notice('success', __('Logging level saved.', 'honeill-visitor-city-detection'));
    }
    wp_safe_redirect(admin_url('options-general.php?page=honeill-visitor-country-detection&tab=logs#honeill-vcity-log'));
    exit;
}

/** One table row. */
function honeill_visitor_city_detection_row($label, $value) {
    echo '<tr><th scope="row">' . esc_html($label) . '</th><td>' . esc_html($value) . '</td></tr>';
}

/** Rows describing one lookup result; coordinates always carry their accuracy radius (MaxMind's terms). */
function honeill_visitor_city_detection_result_rows($found) {
    $dash = '—';
    honeill_visitor_city_detection_row(__('City', 'honeill-visitor-city-detection'), $found['city'] ?? $dash);
    honeill_visitor_city_detection_row(__('Region', 'honeill-visitor-city-detection'), $found['region'] !== null ? $found['region'] . ($found['region_code'] ? ' (' . $found['region_code'] . ')' : '') : $dash);
    honeill_visitor_city_detection_row(__('Postcode', 'honeill-visitor-city-detection'), $found['postcode'] ?? $dash);
    if ($found['latitude'] !== null) {
        $area = $found['radius_km'] !== null
            /* translators: 1: latitude, 2: longitude, 3: radius in kilometres. */
            ? sprintf(__('Somewhere within %3$d km of %1$s, %2$s', 'honeill-visitor-city-detection'), sprintf('%.4f', $found['latitude']), sprintf('%.4f', $found['longitude']), $found['radius_km'])
            /* translators: 1: latitude, 2: longitude. */
            : sprintf(__('Around %1$s, %2$s (approximate area)', 'honeill-visitor-city-detection'), sprintf('%.4f', $found['latitude']), sprintf('%.4f', $found['longitude']));
        honeill_visitor_city_detection_row(__('Area', 'honeill-visitor-city-detection'), $area);
    } else {
        honeill_visitor_city_detection_row(__('Area', 'honeill-visitor-city-detection'), $dash);
    }
    honeill_visitor_city_detection_row(__('Time zone', 'honeill-visitor-city-detection'), $found['time_zone'] ?? $dash);
}

add_action('admin_enqueue_scripts', 'honeill_visitor_city_detection_admin_styles');
function honeill_visitor_city_detection_admin_styles($hook) {
    if ($hook !== 'settings_page_honeill-visitor-country-detection') {
        return;
    }
    wp_register_style('honeill-visitor-city-detection-admin', false, array(), HONEILL_VISITOR_CITY_DETECTION_VERSION);
    wp_enqueue_style('honeill-visitor-city-detection-admin');
    wp_add_inline_style('honeill-visitor-city-detection-admin', '.honeill-vcity-code{background:#fff;border:1px solid #dcdcde;border-radius:4px;padding:12px 16px;margin:8px 0 20px;max-width:960px;overflow-x:auto;line-height:1.6}.honeill-vcity-code:focus{outline:2px solid #2271b1;outline-offset:2px}.honeill-vcity-code code{display:block;background:none;padding:0;margin:0;font-size:13px;white-space:pre}.honeill-vcity-inline{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:12px 0 16px}.honeill-vcity-section{margin-top:28px}.honeill-vcity-result th{width:12em}');
}

function honeill_visitor_city_detection_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $user = get_current_user_id();
    $notice = get_transient('honeill_visitor_city_detection_notice_' . $user);
    delete_transient('honeill_visitor_city_detection_notice_' . $user);
    if (is_array($notice)) {
        printf('<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr($notice['type']), esc_html($notice['msg']));
    }

    if (!honeill_visitor_city_detection_ready()) {
        return;
    }

    // Status.
    $edition = honeill_visitor_country_detection_installed_edition();
    $country_settings = admin_url('options-general.php?page=honeill-visitor-country-detection');
    $locations = admin_url('edit.php?post_type=honeill_city_loc');
    echo '<h2>' . esc_html__('Status', 'honeill-visitor-city-detection') . '</h2>';
    if (honeill_visitor_city_detection_db_ready()) {
        echo '<p>' . esc_html__('The City database is installed. Visitor Country Detection keeps it updated every week, using your MaxMind licence key.', 'honeill-visitor-city-detection') . '</p>';
    } else {
        echo '<div class="notice notice-warning inline"><p>' . wp_kses_post(sprintf(
            /* translators: %s: link to the Settings tab. */
            __('The City database isn\'t installed yet. It downloads in the background once a MaxMind licence key is set on the <a href="%s">Settings tab</a>; check there for any download error.', 'honeill-visitor-city-detection'),
            esc_url($country_settings)
        )) . '</p></div>';
    }

    // What it sees for you.
    $visitor = honeill_visitor_city_detection_visitor();
    echo '<h2>' . esc_html__('Check it works', 'honeill-visitor-city-detection') . '</h2>';
    echo '<table class="widefat striped honeill-vcity-result" style="max-width:720px"><caption class="screen-reader-text">' . esc_html__('Your detected location', 'honeill-visitor-city-detection') . '</caption><tbody>';
    honeill_visitor_city_detection_result_rows($visitor);
    echo '</tbody></table>';

    $found = get_transient('honeill_visitor_city_detection_lookup_' . $user);
    delete_transient('honeill_visitor_city_detection_lookup_' . $user);
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="honeill-vcity-inline">';
    wp_nonce_field('honeill_visitor_city_detection_lookup', '_honeill_visitor_city_detection_lookup_nonce');
    echo '<input type="hidden" name="action" value="honeill_visitor_city_detection_lookup">';
    echo '<label for="honeill-vcity-ip">' . esc_html__('Look up any IP address', 'honeill-visitor-city-detection') . '</label>';
    echo '<input id="honeill-vcity-ip" name="ip" type="text" class="regular-text" autocomplete="off" placeholder="81.2.69.160" value="' . esc_attr(is_array($found) ? $found['ip'] : '') . '">';
    submit_button(__('Look up', 'honeill-visitor-city-detection'), 'secondary', 'submit', false, array('id' => 'honeill-vcity-lookup'));
    echo '</form>';
    if (is_array($found)) {
        // The result of the lookup just made: focused so keyboard and screen-reader users land on it.
        echo '<table id="honeill-vcity-lookup-result" tabindex="-1" class="widefat striped honeill-vcity-result" style="max-width:720px"><caption>' . esc_html($found['ip']) . '</caption><tbody>';
        honeill_visitor_city_detection_result_rows($found);
        echo '</tbody></table>';
        wp_print_inline_script_tag("document.getElementById('honeill-vcity-lookup-result').focus();");
    }

    // Settings.
    echo '<h2 class="honeill-vcity-section">' . esc_html__('City options', 'honeill-visitor-city-detection') . '</h2>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('honeill_visitor_city_detection_save', '_honeill_visitor_city_detection_save_nonce');
    echo '<input type="hidden" name="action" value="honeill_visitor_city_detection_save">';
    echo '<table class="form-table" role="presentation">';
    echo '<tr><th scope="row">' . esc_html__('Cloudflare', 'honeill-visitor-city-detection') . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html__('Cloudflare', 'honeill-visitor-city-detection') . '</legend><label><input type="checkbox" name="cloudflare" value="1" aria-describedby="honeill-vcity-cloudflare-help"' . checked(get_option('honeill_visitor_city_detection_cloudflare'), '1', false) . '> ' . esc_html__('Use Cloudflare\'s visitor location headers when requests come through Cloudflare', 'honeill-visitor-city-detection') . '</label></fieldset>';
    echo '<p class="description" id="honeill-vcity-cloudflare-help">' . esc_html__('Turn on the "Add visitor location headers" managed transform in Cloudflare first. Cloudflare doesn\'t say how accurate a location is, so the Nearest location block is more cautious with it.', 'honeill-visitor-city-detection') . '</p></td></tr>';
    echo '<tr><th scope="row">' . esc_html__('Analytics', 'honeill-visitor-city-detection') . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html__('Analytics', 'honeill-visitor-city-detection') . '</legend><label><input type="checkbox" name="track" value="1" aria-describedby="honeill-vcity-track-help"' . checked(get_option('honeill_visitor_city_detection_track', '0'), '1', false) . '> ' . esc_html__('Send a vcd_location_variant_shown event to the data layer when a labelled Show for location block is shown', 'honeill-visitor-city-detection') . '</label></fieldset>';
    echo '<p class="description" id="honeill-vcity-track-help">' . esc_html__('Off by default. Only the label you gave the block is sent, never the visitor\'s location. With a consent plugin that supports the WP Consent API, it is only sent with consent to statistics; without one, check your cookie banner covers it.', 'honeill-visitor-city-detection') . '</p></td></tr>';
    echo '</table>';
    submit_button(__('Save settings', 'honeill-visitor-city-detection'), 'primary', 'submit', true, array('id' => 'honeill-vcity-save'));
    echo '</form>';

    // How to use it.
    echo '<h2 class="honeill-vcity-section">' . esc_html__('Use it', 'honeill-visitor-city-detection') . '</h2>';
    echo '<p>' . esc_html__('In the block editor, add a Show for location block and put content inside it, or a Nearest location block to list your Locations (on the Locations tab) nearest first. Both work with page caching. In classic content use the shortcode:', 'honeill-visitor-city-detection') . '</p>';
    echo '<pre class="honeill-vcity-code" tabindex="0"><code>' . esc_html('[honeill_location countries="GB" regions="SCT"]Scottish offer[/honeill_location]') . '</code></pre>';
    echo '<p>' . esc_html__('In PHP, where the page isn\'t cached:', 'honeill-visitor-city-detection') . '</p>';
    echo '<pre class="honeill-vcity-code" tabindex="0"><code>'
        . esc_html("// e.g. 'Newcastle upon Tyne', 'ENG' and 'Europe/London'\n\$city = apply_filters( 'honeill_visitor_city_detection_city', '' );\n\$region = apply_filters( 'honeill_visitor_city_detection_region_code', '' );\n\$zone = apply_filters( 'honeill_visitor_city_detection_time_zone', '' );")
        . '</code></pre>';
    echo '<p>' . esc_html__('Or over the REST API (handy for front-end JavaScript), or from the command line (WP-CLI):', 'honeill-visitor-city-detection') . '</p>';
    echo '<pre class="honeill-vcity-code" tabindex="0"><code>' . esc_html('GET ' . rest_url('honeill-visitor-city-detection/v1/location') . "\n\nwp honeill-city status\nwp honeill-city lookup 81.2.69.160\nwp honeill-city log") . '</code></pre>';

    echo '<p><a class="button" href="' . esc_url($locations) . '">' . esc_html__('Manage locations', 'honeill-visitor-city-detection') . '</a></p>';

    echo '<h2 class="honeill-vcity-section">' . esc_html__('Usage statistics (Visitor City Detection)', 'honeill-visitor-city-detection') . '</h2>';
    Honeill_Visitor_City_Detection_Telemetry::render_setting();
}

function honeill_visitor_city_detection_logs_tab() {
    if (!current_user_can('manage_options')) {
        return;
    }
    echo '<hr><h2 id="honeill-vcity-log">' . esc_html__('City detection log', 'honeill-visitor-city-detection') . '</h2>';
    $notice = get_transient('honeill_visitor_city_detection_notice_' . get_current_user_id());
    if (is_array($notice)) {
        delete_transient('honeill_visitor_city_detection_notice_' . get_current_user_id());
        printf('<div class="notice notice-%s inline"><p>%s</p></div>', esc_attr($notice['type']), esc_html($notice['msg']));
    }
    $level = Honeill_Visitor_City_Detection_Logger::level();
    $setting = get_option('honeill_visitor_city_detection_log_level', array());
    $names = array(1 => __('Error', 'honeill-visitor-city-detection'), 2 => __('Warning', 'honeill-visitor-city-detection'), 3 => __('Info', 'honeill-visitor-city-detection'), 4 => __('Debug', 'honeill-visitor-city-detection'));

    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('honeill_visitor_city_detection_log', '_honeill_visitor_city_detection_level_nonce');
    echo '<input type="hidden" name="action" value="honeill_visitor_city_detection_log">';
    echo '<table class="form-table" role="presentation"><tr><th scope="row"><label for="honeill-vcity-log-level">' . esc_html__('What to record', 'honeill-visitor-city-detection') . '</label></th><td><select id="honeill-vcity-log-level" name="level">';
    foreach (Honeill_Visitor_City_Detection_Logger::levels() as $value => $label) {
        echo '<option value="' . esc_attr((string) $value) . '"' . selected($level, $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
    if ($level === Honeill_Visitor_City_Detection_Logger::DEBUG && !empty($setting['until'])) {
        /* translators: %s: date and time. */
        echo '<p class="description">' . esc_html(sprintf(__('Debug logging switches itself off at %s.', 'honeill-visitor-city-detection'), wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $setting['until']))) . '</p>';
    } else {
        echo '<p class="description">' . esc_html__('Entries are kept for 30 days (at most 1,000). IP addresses are never recorded. Database downloads are in the log above.', 'honeill-visitor-city-detection') . '</p>';
    }
    echo '</td></tr></table>';
    submit_button(__('Save', 'honeill-visitor-city-detection'), 'primary', 'submit', false, array('id' => 'honeill-vcity-log-save'));
    echo '</form>';

    $entries = Honeill_Visitor_City_Detection_Logger::entries(Honeill_Visitor_City_Detection_Logger::DEBUG, 200);
    echo '<h3>' . esc_html__('Recent city entries', 'honeill-visitor-city-detection') . '</h3>';
    if (!$entries) {
        echo '<p>' . esc_html__('Nothing has been logged yet. Lookup problems will appear here.', 'honeill-visitor-city-detection') . '</p>';
        return;
    }
    echo '<table class="widefat striped"><caption class="screen-reader-text">' . esc_html__('Log entries, newest first', 'honeill-visitor-city-detection') . '</caption><thead><tr><th scope="col">' . esc_html__('Time', 'honeill-visitor-city-detection') . '</th><th scope="col">' . esc_html__('Level', 'honeill-visitor-city-detection') . '</th><th scope="col">' . esc_html__('Message', 'honeill-visitor-city-detection') . '</th></tr></thead><tbody>';
    foreach ($entries as $row) {
        $time = strtotime($row->logged_at . ' UTC');
        echo '<tr><td>' . esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), $time ? $time : 0)) . '</td><td>' . esc_html($names[(int) $row->level] ?? '') . '</td><td>' . esc_html($row->message) . ' <code>' . esc_html($row->code) . '</code>';
        if ($row->context !== '[]' && $row->context !== '') {
            echo '<details><summary>' . esc_html__('Details', 'honeill-visitor-city-detection') . '</summary><pre style="white-space:pre-wrap">' . esc_html((string) wp_json_encode(json_decode($row->context, true), JSON_PRETTY_PRINT)) . '</pre></details>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table>';

    echo '<h3>' . esc_html__('Copy for support', 'honeill-visitor-city-detection') . '</h3>';
    echo '<p><label for="honeill-vcity-log-export">' . esc_html__('The log as plain text, with secrets already removed.', 'honeill-visitor-city-detection') . '</label></p>';
    echo '<textarea id="honeill-vcity-log-export" class="large-text code" rows="8" readonly>' . esc_textarea('Honeill Visitor City Detection ' . HONEILL_VISITOR_CITY_DETECTION_VERSION . ', WordPress ' . get_bloginfo('version') . ', PHP ' . PHP_VERSION . "\n" . Honeill_Visitor_City_Detection_Logger::export()) . '</textarea>';
    echo '<div class="honeill-vcd-actions"><button type="button" class="button" data-copy="honeill-vcity-log-export">' . esc_html__('Copy to clipboard', 'honeill-visitor-city-detection') . '</button><span role="status" class="honeill-vcd-copied"></span>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" data-confirm="' . esc_attr__('Delete every log entry?', 'honeill-visitor-city-detection') . '">';
    wp_nonce_field('honeill_visitor_city_detection_log', '_honeill_visitor_city_detection_clear_nonce');
    echo '<input type="hidden" name="action" value="honeill_visitor_city_detection_log"><input type="hidden" name="clear" value="1">';
    submit_button(__('Clear log', 'honeill-visitor-city-detection'), 'delete', 'submit', false, array('id' => 'honeill-vcity-log-clear'));
    echo '</form></div>';
}

/* ---------------------------------------------------------------------------
 * WP-CLI: wp honeill-city lookup|status|log
 * ------------------------------------------------------------------------- */

if (defined('WP_CLI') && WP_CLI) {
    /**
     * City-level visitor detection.
     */
    final class Honeill_Visitor_City_Detection_CLI
    {
        /**
         * Look an IP address up in the City database.
         *
         * ## OPTIONS
         *
         * <ip>
         * : The IPv4 or IPv6 address.
         *
         * [--format=<format>]
         * : table or json. Default table.
         *
         * @param array<int,string>    $args
         * @param array<string,string> $assoc
         */
        public function lookup($args, $assoc): void
        {
            $ip = (string) ($args[0] ?? '');
            if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                WP_CLI::error('That isn\'t a valid IP address.');
            }
            if (!honeill_visitor_city_detection_ready() || !honeill_visitor_city_detection_db_ready()) {
                WP_CLI::error('The City database isn\'t installed. Check: wp honeill-country status');
            }
            $found = array('ip' => $ip) + honeill_visitor_city_detection_lookup($ip);
            WP_CLI\Utils\format_items($assoc['format'] ?? 'table', array($found), array_keys($found));
        }

        /**
         * Show whether city detection is ready.
         *
         * @param array<int,string>    $args
         * @param array<string,string> $assoc
         */
        public function status($args, $assoc): void
        {
            $ready = honeill_visitor_city_detection_ready();
            $rows = array(
                array('item' => 'Visitor Country Detection 1.6.1+', 'value' => $ready ? 'yes' : 'no'),
                array('item' => 'installed database', 'value' => $ready ? (honeill_visitor_country_detection_installed_edition() ?: 'none') : 'n/a'),
                array('item' => 'Cloudflare headers', 'value' => get_option('honeill_visitor_city_detection_cloudflare') === '1' ? 'on' : 'off'),
                array('item' => 'analytics events', 'value' => get_option('honeill_visitor_city_detection_track', '0') === '1' ? 'on' : 'off'),
                array('item' => 'locations', 'value' => $ready ? (string) count(honeill_visitor_city_detection_locations()) : 'n/a'),
            );
            WP_CLI\Utils\format_items('table', $rows, array('item', 'value'));
        }

        /**
         * Show recent log entries, or empty the log.
         *
         * ## OPTIONS
         *
         * [<action>]
         * : "clear" empties the log.
         *
         * [--limit=<limit>]
         * : How many entries. Default 50.
         *
         * @param array<int,string>    $args
         * @param array<string,string> $assoc
         */
        public function log($args, $assoc): void
        {
            if (($args[0] ?? '') === 'clear') {
                Honeill_Visitor_City_Detection_Logger::clear();
                WP_CLI::success('Log cleared.');
                return;
            }
            $names = array(1 => 'error', 2 => 'warning', 3 => 'info', 4 => 'debug');
            $rows = array();
            foreach (Honeill_Visitor_City_Detection_Logger::entries(Honeill_Visitor_City_Detection_Logger::DEBUG, max(1, (int) ($assoc['limit'] ?? 50))) as $row) {
                $rows[] = array('time' => $row->logged_at, 'level' => $names[(int) $row->level] ?? '', 'code' => $row->code, 'message' => $row->message, 'context' => $row->context);
            }
            WP_CLI\Utils\format_items($assoc['format'] ?? 'table', $rows, array('time', 'level', 'code', 'message', 'context'));
        }
    }

    WP_CLI::add_command('honeill-city', 'Honeill_Visitor_City_Detection_CLI');
}
