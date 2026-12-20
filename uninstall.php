<?php
/**
 * Runs when the plugin is deleted: removes its settings, log table, Locations and scheduled task,
 * on every site of a multisite network. The database itself belongs to Visitor Country Detection,
 * which switches back to the Country edition when this plugin is deactivated.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Names from before the short honeill_city_ prefix (honeill_visitor_city_detection_…) are removed too,
 * in case the plugin is deleted before its one-time upgrade has run on a site.
 */
function honeill_city_uninstall_site() {
    global $wpdb;

    foreach (array('honeill_city', 'honeill_visitor_city_detection') as $prefix) {
        // If this site opted in to usage statistics, ask for its data to be erased.
        $install_id = (string) get_option($prefix . '_install_id', '');
        $pending = get_option($prefix . '_telemetry_forget', array());
        $erase = array();
        if ($install_id !== '' && get_option($prefix . '_telemetry') === 'yes') {
            $erase[] = $install_id;
        }
        // An erase request that hadn't been confirmed yet is sent once more.
        if (is_array($pending) && !empty($pending['id']) && $pending['id'] !== $install_id) {
            $erase[] = (string) $pending['id'];
        }
        foreach ($erase as $id) {
            wp_safe_remote_post('https://plugin-telemetry.haydenoneill.co.uk/api/v1/forget', array(
                'timeout' => 5,
                'headers' => array('Content-Type' => 'application/json'),
                'body' => wp_json_encode(array('install_id' => $id, 'plugin' => 'honeill-visitor-city-detection')),
            ));
        }

        foreach (array('version', 'cloudflare', 'track', 'lookups', 'log_db', 'log_level', 'telemetry', 'telemetry_counts', 'telemetry_counts_list', 'telemetry_counts_asked', 'telemetry_forget', 'install_id') as $option) {
            delete_option($prefix . '_' . $option);
        }
        foreach (array('telemetry_send', 'telemetry_forget') as $hook) {
            wp_unschedule_hook($prefix . '_' . $hook);
        }
        delete_metadata('user', 0, $prefix . '_telemetry_later', '', true);
        $wpdb->query('DROP TABLE IF EXISTS ' . $wpdb->prefix . $prefix . '_log'); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- dropping the plugin's own table on uninstall
    }

    // The shared "don't ask" choice belongs to every Honeill plugin: only the last one removes it.
    if (count((array) glob(WP_PLUGIN_DIR . '/honeill-*', GLOB_ONLYDIR)) <= 1) {
        delete_option('honeill_plugins_telemetry_declined');
        delete_metadata('user', 0, 'honeill_plugins_telemetry_later', '', true);
    }

    $ids = get_posts(array('post_type' => 'honeill_city_loc', 'post_status' => array_merge(array('trash', 'auto-draft'), array_keys(get_post_stati())), 'numberposts' => -1, 'fields' => 'ids'));
    foreach ($ids as $id) {
        wp_delete_post((int) $id, true);
    }
}

if (is_multisite()) {
    foreach (get_sites(array('fields' => 'ids', 'number' => 0)) as $honeill_city_site_id) {
        switch_to_blog((int) $honeill_city_site_id);
        honeill_city_uninstall_site();
        restore_current_blog();
    }
} else {
    honeill_city_uninstall_site();
}
