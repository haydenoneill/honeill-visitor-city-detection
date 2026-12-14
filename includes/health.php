<?php
/**
 * Site Health: warns when the City database isn't installed or can't be read.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('site_status_tests', 'honeill_city_site_health_tests');
function honeill_city_site_health_tests($tests) {
    $tests['direct']['honeill_city'] = array(
        'label' => __('Visitor city database', 'honeill-visitor-city-detection'),
        'test' => 'honeill_city_site_health',
    );
    return $tests;
}

/** @return array<string,mixed> */
function honeill_city_site_health() {
    $result = array(
        'label' => __('City detection is working', 'honeill-visitor-city-detection'),
        'status' => 'good',
        'badge' => array('label' => __('Visitor city', 'honeill-visitor-city-detection'), 'color' => 'blue'),
        'description' => '<p>' . esc_html__('The City database is installed, so visitors\' approximate city, region and area can be detected.', 'honeill-visitor-city-detection') . '</p>',
        'actions' => '<p><a href="' . esc_url(honeill_city_settings_url()) . '">' . esc_html__('Open the city detection settings', 'honeill-visitor-city-detection') . '</a></p>',
        'test' => 'honeill_city',
    );
    if (!honeill_city_ready()) {
        $result['status'] = 'critical';
        $result['label'] = __('City detection needs Visitor Country Detection 1.10.0 or later', 'honeill-visitor-city-detection');
        $result['description'] = '<p>' . esc_html__('Update or activate Honeill Visitor Country Detection.', 'honeill-visitor-city-detection') . '</p>';
    } elseif (!honeill_city_db_ready()) {
        $result['status'] = 'recommended';
        $result['label'] = __('The City database hasn\'t been downloaded yet', 'honeill-visitor-city-detection');
        $result['description'] = '<p>' . esc_html__('Visitor Country Detection downloads it in the background once a MaxMind licence key is set. Until then only the country is known. Check its settings screen for errors.', 'honeill-visitor-city-detection') . '</p>';
    } elseif (($errors = Honeill_City_Logger::count_since(Honeill_City_Logger::ERROR, time() - DAY_IN_SECONDS)) > 0) {
        $result['status'] = 'recommended';
        /* translators: %d: number of errors. */
        $result['label'] = sprintf(_n('City detection logged %d error in the last 24 hours', 'City detection logged %d errors in the last 24 hours', $errors, 'honeill-visitor-city-detection'), $errors);
        $result['description'] = '<p>' . esc_html__('The log explains what happened and what to do.', 'honeill-visitor-city-detection') . '</p>';
        $result['actions'] = '<p><a href="' . esc_url(add_query_arg('tab', 'logs', honeill_city_settings_url())) . '">' . esc_html__('Open the log', 'honeill-visitor-city-detection') . '</a></p>';
    }
    return $result;
}
