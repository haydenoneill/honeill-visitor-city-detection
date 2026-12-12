<?php
/**
 * Runs when the plugin is deleted: removes its settings, log table, Locations and scheduled task,
 * on every site of a multisite network. The database itself belongs to Visitor Country Detection,
 * which switches back to the Country edition when this plugin is deactivated.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

function honeill_visitor_city_detection_uninstall_site()
{
    global $wpdb;

    $install_id = (string) get_option('honeill_visitor_city_detection_install_id', '');
    if ($install_id !== '' && get_option('honeill_visitor_city_detection_telemetry') === 'yes') {
        wp_safe_remote_post('https://plugin-telemetry.haydenoneill.co.uk/api/v1/forget', array(
            'timeout' => 5,
            'headers' => array('Content-Type' => 'application/json'),
            'body'    => wp_json_encode(array('install_id' => $install_id, 'plugin' => 'honeill-visitor-city-detection')),
        ));
    }
    // An erase request that hadn't been confirmed yet is sent once more.
    $honeill_pending = get_option('honeill_visitor_city_detection_telemetry_forget', array());
    if (is_array($honeill_pending) && !empty($honeill_pending['id']) && $honeill_pending['id'] !== $install_id) {
        wp_safe_remote_post('https://plugin-telemetry.haydenoneill.co.uk/api/v1/forget', array(
            'timeout' => 5,
            'headers' => array('Content-Type' => 'application/json'),
            'body'    => wp_json_encode(array('install_id' => (string) $honeill_pending['id'], 'plugin' => 'honeill-visitor-city-detection')),
        ));
    }
    delete_option('honeill_visitor_city_detection_telemetry_forget');
    wp_clear_scheduled_hook('honeill_visitor_city_detection_telemetry_forget');

    foreach (array('cloudflare', 'track', 'log_level', 'log_db', 'telemetry', 'install_id') as $option) {
        delete_option('honeill_visitor_city_detection_' . $option);
    }
    wp_clear_scheduled_hook('honeill_visitor_city_detection_telemetry_send');
    delete_metadata('user', 0, 'honeill_visitor_city_detection_telemetry_later', '', true);
    delete_option('honeill_visitor_city_detection_telemetry_counts');
    // The shared "don't ask" choice belongs to every Honeill plugin: only the last one removes it.
    if (count((array) glob(WP_PLUGIN_DIR . '/honeill-*', GLOB_ONLYDIR)) <= 1) {
        delete_option('honeill_plugins_telemetry_declined');
        delete_metadata('user', 0, 'honeill_plugins_telemetry_later', '', true);
    }

    $ids = get_posts(array('post_type' => 'honeill_city_loc', 'post_status' => array_merge(array('trash', 'auto-draft'), array_keys(get_post_stati())), 'numberposts' => -1, 'fields' => 'ids'));
    foreach ($ids as $id) {
        wp_delete_post((int) $id, true);
    }

    $wpdb->query('DROP TABLE IF EXISTS ' . $wpdb->prefix . 'honeill_visitor_city_detection_log'); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- dropping the plugin's own table on uninstall
}

if (is_multisite()) {
    foreach (get_sites(array('fields' => 'ids', 'number' => 0)) as $honeill_visitor_city_detection_site_id) {
        switch_to_blog((int) $honeill_visitor_city_detection_site_id);
        honeill_visitor_city_detection_uninstall_site();
        restore_current_blog();
    }
} else {
    honeill_visitor_city_detection_uninstall_site();
}
