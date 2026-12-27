<?php
/**
 * WP-CLI: wp honeill-city lookup | status | log.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * City-level visitor detection.
 */
final class Honeill_City_CLI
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
        if (!honeill_city_ready() || !honeill_city_db_ready()) {
            WP_CLI::error('The City database isn\'t installed. Check: wp honeill-country status');
        }
        $found = array('ip' => $ip) + honeill_city_lookup($ip);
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
        $ready = honeill_city_ready();
        $rows = array(
            array('item' => 'Visitor Country Detection 1.10.0+', 'value' => $ready ? 'yes' : 'no'),
            array('item' => 'installed database', 'value' => $ready ? (honeill_vcd_installed_edition() ?: 'none') : 'n/a'),
            array('item' => 'Cloudflare headers', 'value' => get_option('honeill_city_cloudflare') === '1' ? 'on' : 'off'),
            array('item' => 'analytics events', 'value' => get_option('honeill_city_track', '0') === '1' ? 'on' : 'off'),
            array('item' => 'locations', 'value' => $ready ? (string) count(honeill_city_locations()) : 'n/a'),
        );
        WP_CLI\Utils\format_items('table', $rows, array('item', 'value'));
    }

    /**
     * Show the add-on's diagnostics, or empty them.
     *
     * ## OPTIONS
     *
     * [<action>]
     * : "clear" empties the diagnostics.
     *
     * [--limit=<limit>]
     * : How many entries. Default 50.
     *
     * [--format=<format>]
     * : table, json or csv. Default table.
     *
     * @alias diagnostics
     * @param array<int,string>    $args
     * @param array<string,string> $assoc
     */
    public function log($args, $assoc): void
    {
        Honeill_City_Logger::cli($args, $assoc);
    }
}

WP_CLI::add_command('honeill-city', 'Honeill_City_CLI');
