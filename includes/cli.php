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
     * Show recent log entries, or empty the log.
     *
     * ## OPTIONS
     *
     * [<action>]
     * : "clear" empties the log.
     *
     * [--limit=<limit>]
     * : How many entries. Default 50.
     *
     * @param array<int,string>    $args
     * @param array<string,string> $assoc
     */
    public function log($args, $assoc): void
    {
        if (($args[0] ?? '') === 'clear') {
            Honeill_City_Logger::clear();
            WP_CLI::success('Log cleared.');
            return;
        }
        $names = array(1 => 'error', 2 => 'warning', 3 => 'info', 4 => 'debug');
        $rows = array();
        foreach (Honeill_City_Logger::entries(Honeill_City_Logger::DEBUG, max(1, (int) ($assoc['limit'] ?? 50))) as $row) {
            $rows[] = array('time' => $row->logged_at, 'level' => $names[(int) $row->level] ?? '', 'code' => $row->code, 'message' => $row->message, 'context' => $row->context);
        }
        WP_CLI\Utils\format_items($assoc['format'] ?? 'table', $rows, array('time', 'level', 'code', 'message', 'context'));
    }
}

WP_CLI::add_command('honeill-city', 'Honeill_City_CLI');
