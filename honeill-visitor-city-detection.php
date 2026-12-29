<?php
/**
 * Plugin Name: HONeill Visitor City Detection
 * Description: Adds city, region, postcode, approximate coordinates and time zone to HONeill Visitor Country Detection, with a Show for location block and a Nearest location block that both work with page caching.
 * Version: 0.2.3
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
 * HONeill Visitor City Detection is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by the Free
 * Software Foundation, either version 2 of the License, or (at your option) any
 * later version. It is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR
 * A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

if (!defined('ABSPATH')) {
    exit;
}

const HONEILL_CITY_VERSION = '0.2.3';
const HONEILL_CITY_FILE = __FILE__;

require_once __DIR__ . '/includes/upgrade.php';
honeill_city_upgrade();

require_once __DIR__ . '/includes/logger.php';
Honeill_City_Logger::boot();
require_once __DIR__ . '/includes/telemetry.php';
Honeill_City_Telemetry::boot(__FILE__, HONEILL_CITY_VERSION, array('settings_page_honeill-visitor-country-detection'), static function () {
    return __('how many locations the site has, which of the plugin\'s blocks and its shortcode are used, whether the City database is installed and Cloudflare\'s location is used, and roughly how many visitors were located in the past week (a sampled count, never who or where)', 'honeill-visitor-city-detection');
});

/** Visitor Country Detection 1.10.0 or later is active (it owns the database this plugin reads, and the settings screen). */
function honeill_city_ready() {
    return function_exists('honeill_vcd_settings_tabs') && function_exists('honeill_vcd_reader');
}

add_action('plugins_loaded', 'honeill_city_boot');
function honeill_city_boot() {
    // Without Visitor Country Detection nobody's place is known, which is what blocks and the shortcode then show.
    require_once __DIR__ . '/includes/locations.php';
    require_once __DIR__ . '/includes/blocks.php';
    if (!honeill_city_ready()) {
        add_action('admin_notices', 'honeill_city_requires_notice');
        add_action('network_admin_notices', 'honeill_city_requires_notice');
        return;
    }
    add_filter('honeill_vcd_edition', 'honeill_city_edition');
    require_once __DIR__ . '/includes/lookup.php';
    require_once __DIR__ . '/includes/help.php';
    add_action('honeill_vcd_licence_check', array('Honeill_City_Logger', 'prune'));
    add_action('wp_privacy_delete_old_export_files', array('Honeill_City_Logger', 'prune')); // hourly, and WordPress books it on every site: on a network only the main site has the licence check, and every site has a log
    add_filter('honeill_vcd_settings_tabs', 'honeill_city_tab');
    add_action('honeill_vcd_settings_tab_city', 'honeill_city_settings_page');
    add_action('honeill_vcd_logs_tab_after', 'honeill_city_logs_tab');
}

/** The City tab on Visitor Country Detection's settings screen: one place for everything about visitor location. */
function honeill_city_tab($tabs) {
    $tabs['city'] = __('City', 'honeill-visitor-city-detection');
    $tabs['locations'] = __('Locations', 'honeill-visitor-city-detection');
    return $tabs;
}

/** Shown only where it can be acted on (Plugins, Updates and the settings screen the City tab belongs on), not on every admin page. */
function honeill_city_requires_notice() {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    $screens = array('plugins', 'plugins-network', 'update-core', 'update-core-network', 'settings_page_honeill-visitor-country-detection');
    if (!$screen || !in_array($screen->id, $screens, true) || !current_user_can('activate_plugins')) {
        return;
    }
    echo '<div class="notice notice-error"><p>' . esc_html__('HONeill Visitor City Detection needs HONeill Visitor Country Detection 1.10.0 or later. Update or activate it under Plugins, then city detection starts automatically.', 'honeill-visitor-city-detection') . '</p></div>';
}

/** Ask Visitor Country Detection for MaxMind's City database (it has the same country data, plus city fields). */
function honeill_city_edition() {
    return 'GeoLite2-City';
}

/**
 * Switch the database straight away on activation and deactivation, instead of at the next
 * weekly update. Clearing the retry guard means an earlier failed attempt doesn't delay a switch
 * someone has just asked for.
 */
register_activation_hook(__FILE__, 'honeill_city_activate');
function honeill_city_activate() {
    Honeill_City_Logger::maybe_install();
    if (honeill_city_ready()) {
        add_filter('honeill_vcd_edition', 'honeill_city_edition');
        delete_transient('honeill_vcd_switch_tried');
        honeill_vcd_check_edition();
    }
}

register_deactivation_hook(__FILE__, 'honeill_city_deactivate');
function honeill_city_deactivate() {
    remove_filter('honeill_vcd_edition', 'honeill_city_edition');
    Honeill_City_Telemetry::unschedule();
    if (honeill_city_ready()) {
        delete_transient('honeill_vcd_switch_tried');
        honeill_vcd_check_edition();
    }
}

/* ---------------------------------------------------------------------------
 * REST: GET /wp-json/honeill-visitor-city-detection/v1/location
 * ------------------------------------------------------------------------- */

/** Whether the City database is really on disk (not just recorded as installed: the licence rules can delete it). */
function honeill_city_db_ready() {
    return honeill_city_ready()
        && honeill_vcd_installed_edition() === 'GeoLite2-City'
        && is_readable(honeill_vcd_db_path())
        && honeill_vcd_reader(); // also false for a database past MaxMind's 30 days
}

require_once __DIR__ . '/includes/rest.php';
require_once __DIR__ . '/includes/health.php';
require_once __DIR__ . '/includes/admin.php';
if (defined('WP_CLI') && WP_CLI) {
    require_once __DIR__ . '/includes/cli.php';
}
