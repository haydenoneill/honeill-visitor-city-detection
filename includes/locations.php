<?php
/**
 * Locations (branches, stores, offices) for the Nearest location block. A private post type, so
 * editors get WordPress's own list, search, bulk and edit screens. Coordinates are entered by hand:
 * no geocoding service, so no cost and no addresses sent to a third party.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', 'honeill_city_register_locations');
function honeill_city_register_locations() {
    register_post_type('honeill_city_loc', array(
        'labels' => array(
            'name' => __('Locations', 'honeill-visitor-city-detection'),
            'singular_name' => __('Location', 'honeill-visitor-city-detection'),
            'add_new_item' => __('Add location', 'honeill-visitor-city-detection'),
            'edit_item' => __('Edit location', 'honeill-visitor-city-detection'),
            'search_items' => __('Search locations', 'honeill-visitor-city-detection'),
            'not_found' => __('No locations yet. Add your branches or stores, and the Nearest location block will show visitors the closest.', 'honeill-visitor-city-detection'),
            'not_found_in_trash' => __('No locations in the bin.', 'honeill-visitor-city-detection'),
            'filter_items_list' => __('Filter locations list', 'honeill-visitor-city-detection'),
            'items_list_navigation' => __('Locations list navigation', 'honeill-visitor-city-detection'),
            'items_list' => __('Locations list', 'honeill-visitor-city-detection'),
        ),
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => !honeill_city_locations_on_tab(),
        'menu_icon' => 'dashicons-location-alt',
        'supports' => array('title', 'page-attributes'),
        'map_meta_cap' => true,
        'capability_type' => 'page',
    ));
    foreach (array('address' => 'string', 'url' => 'string', 'latitude' => 'number', 'longitude' => 'number') as $key => $type) {
        register_post_meta('honeill_city_loc', '_honeill_city_' . $key, array('type' => $type, 'single' => true, 'show_in_rest' => false));
    }
}

/** Locations are a tab on Settings → HONeill Visitor Country Detection. Whoever can't open that screen, and everyone while it's missing, gets a menu item. */
function honeill_city_locations_on_tab() {
    return honeill_city_ready() && current_user_can('manage_options');
}

/** The Locations tab on Visitor Country Detection's screen opens the list. */
add_action('admin_init', 'honeill_city_locations_tab_redirect');
function honeill_city_locations_tab_redirect() {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation
    if (isset($_GET['page'], $_GET['tab']) && $_GET['page'] === 'honeill-visitor-country-detection' && $_GET['tab'] === 'locations') {
        wp_safe_redirect(admin_url('edit.php?post_type=honeill_city_loc'));
        exit;
    }
}

/** On the Locations screens, keep Settings → HONeill Visitor Country Detection highlighted, for whoever has that menu. */
add_filter('parent_file', 'honeill_city_locations_parent');
function honeill_city_locations_parent($parent_file) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    return $screen && $screen->post_type === 'honeill_city_loc' && honeill_city_locations_on_tab() ? 'options-general.php' : $parent_file;
}
add_filter('submenu_file', 'honeill_city_locations_submenu');
function honeill_city_locations_submenu($submenu_file) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    return $screen && $screen->post_type === 'honeill_city_loc' && honeill_city_locations_on_tab() ? 'honeill-visitor-country-detection' : $submenu_file;
}

/** The same tabs as Visitor Country Detection's screen, above the list (printed once, where the list shows its views). */
add_filter('views_edit-honeill_city_loc', 'honeill_city_locations_nav');
function honeill_city_locations_nav($views) {
    if (!honeill_city_locations_on_tab()) {
        return $views; // the other tabs aren't theirs to open
    }
    $base = admin_url('options-general.php?page=honeill-visitor-country-detection');
    echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__('HONeill Visitor Country Detection sections', 'honeill-visitor-city-detection') . '">';
    foreach (honeill_vcd_settings_tabs() as $slug => $label) {
        $current = $slug === 'locations';
        $url = $current ? admin_url('edit.php?post_type=honeill_city_loc') : ($slug === 'settings' ? $base : add_query_arg('tab', $slug, $base));
        echo '<a href="' . esc_url($url) . '" class="nav-tab' . ($current ? ' nav-tab-active' : '') . '"' . ($current ? ' aria-current="page"' : '') . '>' . esc_html($label) . '</a>';
    }
    echo '</nav>';
    return $views;
}

/** Address and coordinates in the list, so a location the block can't use (no coordinates) stands out. */
add_filter('manage_honeill_city_loc_posts_columns', 'honeill_city_location_columns');
function honeill_city_location_columns($columns) {
    $out = array();
    foreach ($columns as $key => $label) {
        $out[$key] = $label;
        if ($key === 'title') {
            $out['honeill_city_address'] = __('Address', 'honeill-visitor-city-detection');
            $out['honeill_city_coordinates'] = __('Coordinates', 'honeill-visitor-city-detection');
        }
    }
    return $out;
}

add_action('manage_honeill_city_loc_posts_custom_column', 'honeill_city_location_column', 10, 2);
function honeill_city_location_column($column, $post_id) {
    if ($column === 'honeill_city_address') {
        echo nl2br(esc_html((string) get_post_meta($post_id, '_honeill_city_address', true)));
    } elseif ($column === 'honeill_city_coordinates') {
        $lat = get_post_meta($post_id, '_honeill_city_latitude', true);
        $lng = get_post_meta($post_id, '_honeill_city_longitude', true);
        echo is_numeric($lat) && is_numeric($lng)
            ? esc_html(sprintf('%.4f, %.4f', (float) $lat, (float) $lng))
            : '<strong>' . esc_html__('Missing: not shown to visitors', 'honeill-visitor-city-detection') . '</strong>';
    }
}

add_filter('post_updated_messages', 'honeill_city_updated_messages');
function honeill_city_updated_messages($messages) {
    $messages['honeill_city_loc'] = array(
        0 => '',
        1 => __('Location updated.', 'honeill-visitor-city-detection'),
        4 => __('Location updated.', 'honeill-visitor-city-detection'),
        6 => __('Location published.', 'honeill-visitor-city-detection'),
        7 => __('Location saved.', 'honeill-visitor-city-detection'),
        8 => __('Location submitted for review.', 'honeill-visitor-city-detection'),
        9 => __('Location scheduled.', 'honeill-visitor-city-detection'),
        10 => __('Location draft updated.', 'honeill-visitor-city-detection'),
    );
    return $messages;
}

add_filter('bulk_post_updated_messages', 'honeill_city_bulk_messages', 10, 2);
function honeill_city_bulk_messages($messages, $counts) {
    $messages['honeill_city_loc'] = array(
        /* translators: %s: number of locations. */
        'updated' => _n('%s location updated.', '%s locations updated.', $counts['updated'], 'honeill-visitor-city-detection'),
        /* translators: %s: number of locations. */
        'locked' => _n('%s location not updated, somebody is editing it.', '%s locations not updated, somebody is editing them.', $counts['locked'], 'honeill-visitor-city-detection'),
        /* translators: %s: number of locations. */
        'deleted' => _n('%s location permanently deleted.', '%s locations permanently deleted.', $counts['deleted'], 'honeill-visitor-city-detection'),
        /* translators: %s: number of locations. */
        'trashed' => _n('%s location moved to the bin.', '%s locations moved to the bin.', $counts['trashed'], 'honeill-visitor-city-detection'),
        /* translators: %s: number of locations. */
        'untrashed' => _n('%s location restored from the bin.', '%s locations restored from the bin.', $counts['untrashed'], 'honeill-visitor-city-detection'),
    );
    return $messages;
}

add_action('add_meta_boxes_honeill_city_loc', 'honeill_city_location_box');
function honeill_city_location_box() {
    add_meta_box('honeill_city_loc_details', __('Where it is', 'honeill-visitor-city-detection'), 'honeill_city_location_fields', 'honeill_city_loc', 'normal', 'high');
}

function honeill_city_location_fields($post) {
    wp_nonce_field('honeill_city_loc_save', 'honeill_city_loc_nonce');
    $value = static function ($key) use ($post) {
        return (string) get_post_meta($post->ID, '_honeill_city_' . $key, true);
    };
    echo '<table class="form-table" role="presentation">';
    echo '<tr><th scope="row"><label for="honeill-city-address">' . esc_html__('Address', 'honeill-visitor-city-detection') . '</label></th><td><textarea id="honeill-city-address" name="honeill_city_address" rows="3" class="large-text">' . esc_textarea($value('address')) . '</textarea></td></tr>';
    echo '<tr><th scope="row"><label for="honeill-city-url">' . esc_html__('Link (optional)', 'honeill-visitor-city-detection') . '</label></th><td><input id="honeill-city-url" name="honeill_city_url" type="url" class="large-text" aria-describedby="honeill-city-url-help" value="' . esc_attr($value('url')) . '"><p class="description" id="honeill-city-url-help">' . esc_html__('A page about this location, starting with https://', 'honeill-visitor-city-detection') . '</p></td></tr>';
    echo '<tr><th scope="row"><label for="honeill-city-lat">' . esc_html__('Latitude', 'honeill-visitor-city-detection') . '</label></th><td><input id="honeill-city-lat" name="honeill_city_latitude" type="number" class="regular-text" step="any" min="-90" max="90" required aria-describedby="honeill-city-coordinates-help" value="' . esc_attr($value('latitude')) . '"></td></tr>';
    echo '<tr><th scope="row"><label for="honeill-city-lng">' . esc_html__('Longitude', 'honeill-visitor-city-detection') . '</label></th><td><input id="honeill-city-lng" name="honeill_city_longitude" type="number" class="regular-text" step="any" min="-180" max="180" required aria-describedby="honeill-city-coordinates-help" value="' . esc_attr($value('longitude')) . '">';
    echo '<p class="description" id="honeill-city-coordinates-help">' . wp_kses_post(sprintf(
        /* translators: %s: link to OpenStreetMap. */
        __('To find them, search for the address on %s, right-click the spot and choose "Show address"; the coordinates are the two numbers shown.', 'honeill-visitor-city-detection'),
        '<a href="https://www.openstreetmap.org/" target="_blank" rel="noopener">OpenStreetMap<span class="screen-reader-text"> ' . esc_html__('(opens in a new tab)', 'honeill-visitor-city-detection') . '</span></a>'
    )) . '</p></td></tr></table>';
}

add_action('save_post_honeill_city_loc', 'honeill_city_save_location');
function honeill_city_save_location($post_id) {
    if (!isset($_POST['honeill_city_loc_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['honeill_city_loc_nonce'])), 'honeill_city_loc_save') || !current_user_can('edit_post', $post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    $address = isset($_POST['honeill_city_address']) ? sanitize_textarea_field(wp_unslash($_POST['honeill_city_address'])) : '';
    $url = isset($_POST['honeill_city_url']) ? esc_url_raw(wp_unslash($_POST['honeill_city_url'])) : '';
    $lat = isset($_POST['honeill_city_latitude']) ? sanitize_text_field(wp_unslash($_POST['honeill_city_latitude'])) : '';
    $lng = isset($_POST['honeill_city_longitude']) ? sanitize_text_field(wp_unslash($_POST['honeill_city_longitude'])) : '';
    update_post_meta($post_id, '_honeill_city_address', $address);
    update_post_meta($post_id, '_honeill_city_url', $url);
    if (is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180) {
        update_post_meta($post_id, '_honeill_city_latitude', (float) $lat);
        update_post_meta($post_id, '_honeill_city_longitude', (float) $lng);
    } else {
        delete_post_meta($post_id, '_honeill_city_latitude');
        delete_post_meta($post_id, '_honeill_city_longitude');
    }
}

/**
 * Published locations that have coordinates, in menu order.
 *
 * @return array<int,array<string,mixed>>
 */
function honeill_city_locations() {
    $posts = get_posts(array(
        'post_type' => 'honeill_city_loc',
        'post_status' => 'publish',
        'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- every location, capped; a site has tens, not thousands.
        'orderby' => array('menu_order' => 'ASC', 'title' => 'ASC'),
        'no_found_rows' => true,
    ));
    $out = array();
    foreach ($posts as $post) {
        $lat = get_post_meta($post->ID, '_honeill_city_latitude', true);
        $lng = get_post_meta($post->ID, '_honeill_city_longitude', true);
        if (!is_numeric($lat) || !is_numeric($lng)) {
            continue;
        }
        $out[] = array(
            'name' => get_the_title($post),
            'address' => (string) get_post_meta($post->ID, '_honeill_city_address', true),
            'url' => (string) get_post_meta($post->ID, '_honeill_city_url', true),
            'latitude' => (float) $lat,
            'longitude' => (float) $lng,
        );
    }
    return $out;
}
