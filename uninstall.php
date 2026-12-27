<?php
/**
 * Runs when the plugin is deleted: removes its settings, log table, Locations and scheduled task,
 * on every site of a multisite network. The database itself belongs to Visitor Country Detection,
 * which switches back to the Country edition when this plugin is deactivated.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once __DIR__ . '/includes/uninstall.php'; // the log, the usage statistics and each site of a network

// Names from before the short honeill_city_ prefix (honeill_visitor_city_detection_…) are removed too, in case the plugin is deleted before its one-time upgrade has run on a site.
honeill_city_uninstall(array('honeill_city', 'honeill_visitor_city_detection'), static function () {
    foreach (array('honeill_city', 'honeill_visitor_city_detection') as $prefix) {
        foreach (array('version', 'cloudflare', 'track', 'lookups') as $option) {
            delete_option($prefix . '_' . $option);
        }
        delete_transient($prefix . '_lookup_failed');
    }

    $ids = get_posts(array('post_type' => 'honeill_city_loc', 'post_status' => array_merge(array('trash', 'auto-draft'), array_keys(get_post_stati())), 'numberposts' => -1, 'fields' => 'ids'));
    foreach ($ids as $id) {
        wp_delete_post((int) $id, true);
    }
});
