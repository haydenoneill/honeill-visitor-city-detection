<?php
/**
 * The Show for location and Nearest location blocks, and the [honeill_location] shortcode.
 * Output is the same for every visitor, so page caches can't serve one visitor's location to
 * another; assets/view.js does the per-visitor part in the browser.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', 'honeill_visitor_city_detection_register_blocks');
function honeill_visitor_city_detection_register_blocks() {
    wp_register_script('honeill-visitor-city-detection-view', plugins_url('assets/view.js', HONEILL_VISITOR_CITY_DETECTION_FILE), array(), HONEILL_VISITOR_CITY_DETECTION_VERSION, array('in_footer' => true, 'strategy' => 'defer'));
    wp_register_style('honeill-visitor-city-detection', plugins_url('assets/blocks.css', HONEILL_VISITOR_CITY_DETECTION_FILE), array(), HONEILL_VISITOR_CITY_DETECTION_VERSION);
    wp_localize_script('honeill-visitor-city-detection-view', 'honeillVisitorCity', array(
        'rest'  => rest_url('honeill-visitor-city-detection/v1/location'),
        'track' => get_option('honeill_visitor_city_detection_track', '0') === '1',
        'i18n'  => array(
            'nearest'       => __('Nearest to you', 'honeill-visitor-city-detection'),
            'sortedCertain' => __('Sorted by distance from your approximate location.', 'honeill-visitor-city-detection'),
            'sortedApprox'  => __('Sorted by distance from your approximate location. We can\'t tell exactly which is closest, so check the addresses.', 'honeill-visitor-city-detection'),
        ),
    ));

    $dir = dirname(HONEILL_VISITOR_CITY_DETECTION_FILE) . '/blocks/';
    register_block_type($dir . 'show-for-location', array('render_callback' => 'honeill_visitor_city_detection_render_show'));
    register_block_type($dir . 'nearest-location', array('render_callback' => 'honeill_visitor_city_detection_render_nearest'));
    foreach (array('honeill-city-show-for-location-editor-script', 'honeill-city-nearest-location-editor-script') as $handle) {
        wp_set_script_translations($handle, 'honeill-visitor-city-detection');
    }

    add_shortcode('honeill_location', 'honeill_visitor_city_detection_shortcode');
}

/** A comma-separated list, tidied: trimmed, de-duplicated, at most 100 entries of 80 characters. */
function honeill_visitor_city_detection_clean_list($value) {
    $items = array_filter(array_map(static function ($item) {
        return mb_substr(trim(sanitize_text_field($item)), 0, 80); // cut by character, so a long non-English name stays valid UTF-8
    }, explode(',', (string) $value)), 'strlen');
    return implode(', ', array_slice(array_values(array_unique($items)), 0, 100));
}

/** Country codes as MaxMind gives them: "UK" is the code people type, "GB" the one visitors have. */
function honeill_visitor_city_detection_clean_countries($value) {
    return honeill_visitor_city_detection_clean_list(preg_replace('/(^|,)\s*uk\s*(?=,|$)/i', '$1GB', (string) $value));
}

/**
 * The wrapper both the block and the shortcode use.
 *
 * @param array<string,mixed> $rule    mode, countries, regions, cities, label.
 * @param string              $content Already-rendered inner HTML.
 */
function honeill_visitor_city_detection_show_markup($rule, $content, $wrapper = 'class="honeill-city-show"') {
    $mode = isset($rule['mode']) && $rule['mode'] === 'hide' ? 'hide' : 'show';
    $countries = honeill_visitor_city_detection_clean_countries($rule['countries'] ?? '');
    $regions = honeill_visitor_city_detection_clean_list($rule['regions'] ?? '');
    $cities = honeill_visitor_city_detection_clean_list($rule['cities'] ?? '');

    if ($countries === '' && $regions === '' && $cities === '') {
        return $content; // no rule yet: everyone sees it
    }

    wp_enqueue_script('honeill-visitor-city-detection-view');
    wp_enqueue_style('honeill-visitor-city-detection');

    return sprintf(
        '<div %8$s data-mode="%1$s" data-countries="%2$s" data-regions="%3$s" data-cities="%4$s" data-label="%5$s"%6$s>%7$s</div>',
        esc_attr($mode),
        esc_attr($countries),
        esc_attr($regions),
        esc_attr($cities),
        esc_attr(mb_substr(sanitize_text_field($rule['label'] ?? ''), 0, 100)),
        $mode === 'show' ? ' hidden' : '',
        $content,
        $wrapper // already escaped (get_block_wrapper_attributes() or the fixed default)
    );
}

/**
 * @param array<string,mixed> $attributes
 * @param string              $content
 */
function honeill_visitor_city_detection_render_show($attributes, $content) {
    // The block's alignment, extra classes and anchor, as set in the editor.
    return honeill_visitor_city_detection_show_markup($attributes, $content, get_block_wrapper_attributes(array('class' => 'honeill-city-show')));
}

/**
 * [honeill_location countries="GB,IE" regions="SCT" cities="Glasgow" mode="show|hide" label="Scotland offer"]…[/honeill_location]
 *
 * @param array<string,string>|string $atts
 * @param string|null                 $content
 */
function honeill_visitor_city_detection_shortcode($atts, $content = null) {
    $atts = shortcode_atts(array('mode' => 'show', 'countries' => '', 'regions' => '', 'cities' => '', 'label' => ''), $atts, 'honeill_location');
    return honeill_visitor_city_detection_show_markup($atts, do_shortcode((string) $content));
}

/** @param array<string,mixed> $attributes */
function honeill_visitor_city_detection_render_nearest($attributes) {
    $locations = honeill_visitor_city_detection_locations();
    if (!$locations) {
        return '';
    }
    wp_enqueue_script('honeill-visitor-city-detection-view');
    wp_enqueue_style('honeill-visitor-city-detection');

    $items = '';
    foreach ($locations as $location) {
        $name = esc_html($location['name']);
        if ($location['url'] !== '') {
            $name = '<a href="' . esc_url($location['url']) . '">' . $name . '</a>';
        }
        $items .= sprintf(
            '<li data-lat="%1$s" data-lng="%2$s"><strong class="honeill-city-nearest__name">%3$s</strong>%4$s</li>',
            esc_attr((string) $location['latitude']),
            esc_attr((string) $location['longitude']),
            $name,
            $location['address'] !== '' ? '<span class="honeill-city-nearest__address">' . nl2br(esc_html($location['address'])) . '</span>' : ''
        );
    }

    return sprintf(
        '<div %1$s data-count="%2$d"><ul>%3$s</ul><p class="honeill-city-nearest__status" role="status"></p></div>',
        get_block_wrapper_attributes(array('class' => 'honeill-city-nearest')),
        max(0, min(20, (int) ($attributes['count'] ?? 0))),
        $items
    );
}
