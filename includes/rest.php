<?php
/**
 * The public REST route that tells a visitor's browser their own location, for the blocks.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', 'honeill_city_register_rest');
function honeill_city_register_rest() {
    if (!honeill_city_ready()) {
        return;
    }
    register_rest_route('honeill-visitor-city-detection/v1', '/location', array(
        'methods' => WP_REST_Server::READABLE,
        'callback' => 'honeill_city_rest_location',
        'permission_callback' => '__return_true', // only ever describes the person asking
    ));
}

function honeill_city_rest_location() {
    // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- reading Visitor Country Detection's documented filters, which this add-on extends.
    $response = new WP_REST_Response(array_merge(
        array(
            'country' => apply_filters('honeill_vcd_country_code', ''),
            'continent' => apply_filters('honeill_vcd_continent_code', ''),
            'in_eu' => (bool) apply_filters('honeill_vcd_in_eu', false),
        ),
        honeill_city_visitor(),
        array('city_ready' => honeill_city_db_ready() || honeill_city_from_cloudflare_now() !== null)
    ));
    // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
    foreach (wp_get_nocache_headers() as $name => $value) {
        $response->header($name, $value);
    }
    return $response;
}
