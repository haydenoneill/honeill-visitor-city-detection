<?php
/**
 * The City tab and log section on HONeill Visitor Country Detection's settings screen, their forms,
 * and the suggested privacy policy text.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_init', 'honeill_city_privacy_policy');
function honeill_city_privacy_policy() {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }
    $content = '<p class="privacy-policy-tutorial">' . esc_html__('HONeill Visitor City Detection works out a visitor\'s approximate city, region, partial postcode, area and time zone from their IP address, on your own server (or from Cloudflare\'s location headers, if you turned that on). The result is accurate to an area, sometimes a few kilometres across and sometimes hundreds, never to a street or household. Nothing is stored about visitors; with a persistent object cache the result is kept for up to 10 minutes under a scrambled key. The visitor\'s browser also keeps it for the rest of their visit (session storage) so blocks don\'t ask again on every page; your cookie notice or consent tool may need to cover that. If you turned on Cloudflare\'s location headers, change the last sentence below to say that Cloudflare works the location out. If you turned on analytics events, the label of the location-based content shown is sent to your tag manager, subject to your cookie consent setup.', 'honeill-visitor-city-detection') . '</p>'
        . '<p><strong class="privacy-policy-tutorial">' . esc_html__('Suggested text:', 'honeill-visitor-city-detection') . ' </strong>'
        . esc_html__('When you visit a page that shows content for your area, we use your IP address to work out your approximate location (for example your town or region), so we can show you relevant content such as your nearest branch. We don\'t keep your IP address for this or pass it to anyone. Your browser keeps the approximate location until you close the tab (session storage), so that it isn\'t worked out again on every page. The lookup happens on our own server and uses GeoLite2 data created by MaxMind, available from https://www.maxmind.com.', 'honeill-visitor-city-detection') . '</p>';
    wp_add_privacy_policy_content(__('HONeill Visitor City Detection', 'honeill-visitor-city-detection'), wp_kses_post($content));
}

function honeill_city_settings_url() {
    return admin_url('options-general.php?page=honeill-visitor-country-detection&tab=city');
}

add_filter('plugin_action_links_' . plugin_basename(HONEILL_CITY_FILE), 'honeill_city_action_links');
function honeill_city_action_links($links) {
    if (!honeill_city_ready()) {
        return $links; // its settings live on Visitor Country Detection's screen
    }
    array_unshift($links, '<a href="' . esc_url(honeill_city_settings_url()) . '">' . esc_html__('Settings', 'honeill-visitor-city-detection') . '</a>');
    return $links;
}

/** A form's nonce without the id wp_nonce_field() gives it: a screen holds several forms, and an id must be unique. */
function honeill_city_nonce_field($action) {
    echo '<input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce($action)) . '">';
}

/** One-shot admin notice for the current user. */
function honeill_city_set_notice($type, $message) {
    set_transient('honeill_city_notice_' . get_current_user_id(), array('type' => $type, 'msg' => $message), MINUTE_IN_SECONDS);
}

add_action('admin_post_honeill_city_save', 'honeill_city_handle_save');
function honeill_city_handle_save() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to do this.', 'honeill-visitor-city-detection'), '', array('response' => 403));
    }
    check_admin_referer('honeill_city_save');
    update_option('honeill_city_cloudflare', empty($_POST['cloudflare']) ? '0' : '1', true);
    update_option('honeill_city_track', empty($_POST['track']) ? '0' : '1');
    honeill_city_set_notice('success', __('Settings saved.', 'honeill-visitor-city-detection'));
    wp_safe_redirect(honeill_city_settings_url());
    exit;
}

add_action('admin_post_honeill_city_lookup', 'honeill_city_handle_lookup');
function honeill_city_handle_lookup() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to do this.', 'honeill-visitor-city-detection'), '', array('response' => 403));
    }
    check_admin_referer('honeill_city_lookup');
    $ip = isset($_POST['ip']) ? trim(sanitize_text_field(wp_unslash($_POST['ip']))) : '';
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        honeill_city_set_notice('error', __('That isn\'t a valid IPv4 or IPv6 address.', 'honeill-visitor-city-detection'));
    } elseif (!honeill_city_ready() || !honeill_city_db_ready()) {
        honeill_city_set_notice('warning', __('The City database isn\'t installed yet, so nothing can be looked up.', 'honeill-visitor-city-detection'));
    } else {
        set_transient('honeill_city_lookup_' . get_current_user_id(), array('ip' => $ip) + honeill_city_lookup($ip), MINUTE_IN_SECONDS);
    }
    wp_safe_redirect(honeill_city_settings_url());
    exit;
}

add_action('admin_post_honeill_city_log', 'honeill_city_handle_log');
function honeill_city_handle_log() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to do this.', 'honeill-visitor-city-detection'), '', array('response' => 403));
    }
    check_admin_referer('honeill_city_log');
    honeill_city_set_notice('success', Honeill_City_Logger::save());
    wp_safe_redirect(admin_url('options-general.php?page=honeill-visitor-country-detection&tab=logs#honeill-city-log'));
    exit;
}

/** One table row. */
function honeill_city_row($label, $value) {
    echo '<tr><th scope="row">' . esc_html($label) . '</th><td>' . esc_html($value) . '</td></tr>';
}

/** Rows describing one lookup result; coordinates always carry their accuracy radius (MaxMind's terms). */
function honeill_city_result_rows($found) {
    $dash = '—';
    honeill_city_row(__('City', 'honeill-visitor-city-detection'), $found['city'] ?? $dash);
    honeill_city_row(__('Region', 'honeill-visitor-city-detection'), $found['region'] !== null ? $found['region'] . ($found['region_code'] ? ' (' . $found['region_code'] . ')' : '') : $dash);
    honeill_city_row(__('Postcode', 'honeill-visitor-city-detection'), $found['postcode'] ?? $dash);
    if ($found['latitude'] !== null) {
        $area = $found['radius_km'] !== null
            /* translators: 1: latitude, 2: longitude, 3: radius in kilometres. */
            ? sprintf(__('Somewhere within %3$d km of %1$s, %2$s', 'honeill-visitor-city-detection'), sprintf('%.4f', $found['latitude']), sprintf('%.4f', $found['longitude']), $found['radius_km'])
            /* translators: 1: latitude, 2: longitude. */
            : sprintf(__('Around %1$s, %2$s (approximate area)', 'honeill-visitor-city-detection'), sprintf('%.4f', $found['latitude']), sprintf('%.4f', $found['longitude']));
        honeill_city_row(__('Area', 'honeill-visitor-city-detection'), $area);
    } else {
        honeill_city_row(__('Area', 'honeill-visitor-city-detection'), $dash);
    }
    honeill_city_row(__('Time zone', 'honeill-visitor-city-detection'), $found['time_zone'] ?? $dash);
}

add_action('admin_enqueue_scripts', 'honeill_city_admin_assets');
function honeill_city_admin_assets($hook) {
    if ($hook !== 'settings_page_honeill-visitor-country-detection') {
        return;
    }
    wp_enqueue_style('honeill-city-admin', plugins_url('assets/admin.css', HONEILL_CITY_FILE), array(), HONEILL_CITY_VERSION);
    wp_enqueue_script('honeill-city-admin', plugins_url('assets/admin.js', HONEILL_CITY_FILE), array(), HONEILL_CITY_VERSION, true);
}

function honeill_city_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $user = get_current_user_id();
    $notice = get_transient('honeill_city_notice_' . $user);
    delete_transient('honeill_city_notice_' . $user);
    if (is_array($notice)) {
        printf('<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr($notice['type']), esc_html($notice['msg']));
    }

    if (!honeill_city_ready()) {
        return;
    }

    // Status.
    $edition = honeill_vcd_installed_edition();
    $country_settings = admin_url('options-general.php?page=honeill-visitor-country-detection');
    $locations = admin_url('edit.php?post_type=honeill_city_loc');
    echo '<h2>' . esc_html__('Status', 'honeill-visitor-city-detection') . '</h2>';
    if (honeill_city_db_ready()) {
        echo '<p>' . esc_html__('The City database is installed. Visitor Country Detection keeps it updated every week, using your MaxMind licence key.', 'honeill-visitor-city-detection') . '</p>';
    } else {
        echo '<div class="notice notice-warning inline"><p>' . wp_kses_post(sprintf(
            /* translators: %s: link to the Settings tab. */
            __('The City database isn\'t installed yet. Once a MaxMind licence key is saved on the <a href="%s">Settings tab</a> it downloads in the background, usually within a few minutes: open this page again to see. If it doesn\'t arrive, the Settings tab says why.', 'honeill-visitor-city-detection'),
            esc_url($country_settings)
        )) . ' <a href="' . esc_url(honeill_vcd_help_url('troubleshooting')) . '">' . esc_html__('More help with this', 'honeill-visitor-city-detection') . '</a></p></div>';
    }

    // What it sees for you.
    $visitor = honeill_city_visitor();
    echo '<h2>' . esc_html__('Check it works', 'honeill-visitor-city-detection') . '</h2>';
    echo '<table class="widefat striped honeill-city-result"><caption class="screen-reader-text">' . esc_html__('Your detected location', 'honeill-visitor-city-detection') . '</caption><tbody>';
    honeill_city_result_rows($visitor);
    echo '</tbody></table>';

    $found = get_transient('honeill_city_lookup_' . $user);
    delete_transient('honeill_city_lookup_' . $user);
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="honeill-city-inline">';
    honeill_city_nonce_field('honeill_city_lookup');
    echo '<input type="hidden" name="action" value="honeill_city_lookup">';
    echo '<label for="honeill-city-ip">' . esc_html__('Look up any IP address', 'honeill-visitor-city-detection') . '</label>';
    echo '<input id="honeill-city-ip" name="ip" type="text" class="regular-text" autocomplete="off" placeholder="81.2.69.160" value="' . esc_attr(is_array($found) ? $found['ip'] : '') . '">';
    submit_button(__('Look up', 'honeill-visitor-city-detection'), 'secondary', 'submit', false, array('id' => 'honeill-city-lookup'));
    echo '</form>';
    if (is_array($found)) {
        // The result of the lookup just made: assets/admin.js moves focus to it.
        echo '<table id="honeill-city-lookup-result" tabindex="-1" class="widefat striped honeill-city-result"><caption>' . esc_html($found['ip']) . '</caption><tbody>';
        honeill_city_result_rows($found);
        echo '</tbody></table>';
    }

    // Settings.
    echo '<h2 class="honeill-city-section">' . esc_html__('City options', 'honeill-visitor-city-detection') . '</h2>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    honeill_city_nonce_field('honeill_city_save');
    echo '<input type="hidden" name="action" value="honeill_city_save">';
    echo '<table class="form-table" role="presentation">';
    echo '<tr><th scope="row">' . esc_html__('Cloudflare', 'honeill-visitor-city-detection') . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html__('Cloudflare', 'honeill-visitor-city-detection') . '</legend><label><input type="checkbox" name="cloudflare" value="1" aria-describedby="honeill-city-cloudflare-help"' . checked(get_option('honeill_city_cloudflare'), '1', false) . '> ' . esc_html__('Use Cloudflare\'s visitor location headers when requests come through Cloudflare', 'honeill-visitor-city-detection') . '</label></fieldset>';
    echo '<p class="description" id="honeill-city-cloudflare-help">' . esc_html__('Turn on the "Add visitor location headers" managed transform in Cloudflare first. Cloudflare doesn\'t say how accurate a location is, so the Nearest location block is more cautious with it.', 'honeill-visitor-city-detection') . '</p></td></tr>';
    echo '<tr><th scope="row">' . esc_html__('Analytics', 'honeill-visitor-city-detection') . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html__('Analytics', 'honeill-visitor-city-detection') . '</legend><label><input type="checkbox" name="track" value="1" aria-describedby="honeill-city-track-help"' . checked(get_option('honeill_city_track', '0'), '1', false) . '> ' . esc_html__('Send a vcd_location_variant_shown event to the data layer when a labelled Show for location block is shown', 'honeill-visitor-city-detection') . '</label></fieldset>';
    echo '<p class="description" id="honeill-city-track-help">' . esc_html__('Off by default. Only the label you gave the block is sent, never the visitor\'s location. With a consent plugin that supports the WP Consent API, it is only sent with consent to statistics; without one, check your cookie banner covers it.', 'honeill-visitor-city-detection') . '</p></td></tr>';
    echo '</table>';
    submit_button(__('Save settings', 'honeill-visitor-city-detection'), 'primary', 'submit', true, array('id' => 'honeill-city-save'));
    echo '</form>';

    // How to use it: the shortcode and code examples are on the Help tab.
    echo '<h2 class="honeill-city-section">' . esc_html__('Use it', 'honeill-visitor-city-detection') . '</h2>';
    echo '<p>' . esc_html__('In the block editor, add a Show for location block and put content inside it, or a Nearest location block to list your Locations (on the Locations tab) nearest first. Both work with page caching.', 'honeill-visitor-city-detection') . ' <a href="' . esc_url(honeill_vcd_help_url('start')) . '">' . esc_html__('Step-by-step help', 'honeill-visitor-city-detection') . '</a></p>';
    echo '<p><a class="button" href="' . esc_url($locations) . '">' . esc_html__('Manage locations', 'honeill-visitor-city-detection') . '</a></p>';

    echo '<h2 class="honeill-city-section">' . esc_html__('Usage statistics (Visitor City Detection)', 'honeill-visitor-city-detection') . '</h2>';
    Honeill_City_Telemetry::render_setting();
}

function honeill_city_logs_tab() {
    if (!current_user_can('manage_options')) {
        return;
    }
    echo '<hr><h2 id="honeill-city-log">' . esc_html__('City detection log', 'honeill-visitor-city-detection') . '</h2>';
    $notice = get_transient('honeill_city_notice_' . get_current_user_id());
    if (is_array($notice)) {
        delete_transient('honeill_city_notice_' . get_current_user_id());
        printf('<div class="notice notice-%s inline"><p>%s</p></div>', esc_attr($notice['type']), esc_html($notice['msg']));
    }
    Honeill_City_Logger::screen(array(
        'action' => 'honeill_city_log',
        'about' => __('Visitors whose location couldn\'t be looked up in the City database, and why. Downloads of the database are in the log above.', 'honeill-visitor-city-detection'),
        'never' => __('IP addresses are never recorded.', 'honeill-visitor-city-detection'),
        'help' => honeill_vcd_help_url('troubleshooting'),
        'below' => true,
    ));
}
