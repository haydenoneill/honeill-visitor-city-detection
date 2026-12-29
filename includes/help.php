<?php
/**
 * Help for the City add-on, added to the Help tab of HONeill Visitor Country Detection's settings
 * screen: the two plugins share one screen, so they share one Help tab. Uses Visitor Country
 * Detection's own help helpers (honeill_vcd_help_steps(), _terms() and _code()).
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('honeill_vcd_help_sections', 'honeill_city_help_sections');
/**
 * @param array<string,array{title:string,html:string}> $sections
 * @return array<string,array{title:string,html:string}>
 */
function honeill_city_help_sections($sections) {
    $heading = '<h3>' . esc_html__('City add-on (HONeill Visitor City Detection)', 'honeill-visitor-city-detection') . '</h3>';
    $add = array();

    $add['start'] = '<p>' . esc_html__('The add-on works out the visitor\'s city, region, postcode area and time zone as well, and adds two blocks that use them. It needs nothing set up beyond the steps above.', 'honeill-visitor-city-detection') . '</p>'
        . honeill_vcd_help_steps(array(
            __('Open the City tab. "Status" says when the City database is installed: it replaces the country one automatically, using the same MaxMind key, and usually arrives within a few minutes.', 'honeill-visitor-city-detection'),
            __('To show something only to some places: edit a page, add a "Show for location" block, choose the countries, regions or cities, and put your content inside it. Everyone else doesn\'t see it. Change "Visitors who match" to "Don\'t see this content" to do the opposite.', 'honeill-visitor-city-detection'),
            __('To help people find you: add your branches on the Locations tab, each with its address and its latitude and longitude, then add a "Nearest location" block to a page. Visitors see your locations nearest first.', 'honeill-visitor-city-detection'),
            __('Check it from somewhere else, or ask a friend in another town: your own office network isn\'t always placed in the right city.', 'honeill-visitor-city-detection'),
        ));

    $add['settings'] = honeill_vcd_help_terms(array(
        __('Use Cloudflare\'s visitor location headers', 'honeill-visitor-city-detection') => __('If your site is behind Cloudflare and you have turned on its "Add visitor location headers" managed transform, the city Cloudflare reports is used, which saves a lookup. Cloudflare doesn\'t say how accurate a location is, so the Nearest location block is more cautious with it. Leave it off if you don\'t use Cloudflare.', 'honeill-visitor-city-detection'),
        __('Send a vcd_location_variant_shown event to the data layer', 'honeill-visitor-city-detection') => __('For Google Tag Manager or Google Analytics users: records that a labelled "Show for location" block was shown, so you can see which regional content gets seen. Only the label you typed is sent, never where the visitor is. When your consent plugin supports the WP Consent API, it is only sent if the visitor has already agreed to statistics.', 'honeill-visitor-city-detection'),
        __('Show for location: Visitors who match', 'honeill-visitor-city-detection') => __('"See this content" shows what\'s inside only to the places you list. "Don\'t see this content" shows it to everyone except them.', 'honeill-visitor-city-detection'),
        __('Show for location: Countries, Regions, Cities', 'honeill-visitor-city-detection') => __('The places the block applies to. A visitor has to match every box you fill in, so "GB" with region "Scotland" means Scotland only. Countries are two-letter codes such as GB, IE or FR; regions and cities are matched by name, in any letter case.', 'honeill-visitor-city-detection'),
        __('Show for location: Label for analytics (optional)', 'honeill-visitor-city-detection') => __('A name for this block in your analytics, used only if the data layer event above is on.', 'honeill-visitor-city-detection'),
        __('Nearest location: How many to show', 'honeill-visitor-city-detection') => __('How many of your locations to list, nearest first. 0 lists them all.', 'honeill-visitor-city-detection'),
        __('Locations: Latitude and Longitude', 'honeill-visitor-city-detection') => __('Where the location is, as decimal numbers such as 54.9783 and -1.6178. The location\'s edit screen says how to find them. A location without them isn\'t shown to visitors.', 'honeill-visitor-city-detection'),
    ));

    $add['troubleshooting'] = honeill_vcd_help_terms(array(
        __('"The City database isn\'t installed yet"', 'honeill-visitor-city-detection') => __('It downloads in the background once a MaxMind licence key is saved on the Settings tab. If it hasn\'t arrived after an hour, look at "Last update failed" on the Settings tab and click "Update database now".', 'honeill-visitor-city-detection'),
        __('The city is wrong, or empty', 'honeill-visitor-city-detection') => __('City detection from an IP address is approximate: mobile networks and some broadband providers place people in the nearest big city, or nowhere. Use it to tailor content, never for anything that has to be exact, and keep a sensible version for visitors who don\'t match.', 'honeill-visitor-city-detection'),
        __('A Show for location block shows to nobody', 'honeill-visitor-city-detection') => __('Check the spelling against what "Check it works" on the City tab shows for someone in that place, and remember every box you fill in has to match. Use GB, not UK, for the United Kingdom (UK is accepted and read as GB).', 'honeill-visitor-city-detection'),
        __('The Nearest location block doesn\'t mark any location as nearest', 'honeill-visitor-city-detection') => __('The visitor\'s position isn\'t known accurately enough to tell your closest locations apart, so the list is sorted by distance but none is marked. When their position isn\'t known at all, the locations stay in their usual order. This is deliberate: a wrong "nearest" is worse than none.', 'honeill-visitor-city-detection'),
        __('The blocks show nothing in the editor preview, or flash before changing', 'honeill-visitor-city-detection') => __('The visitor\'s location is fetched by their browser after the page loads, which is what makes the blocks safe on page-cached sites. Content for a place appears a moment after the rest of the page.', 'honeill-visitor-city-detection'),
    ));

    $add['privacy'] = '<p>' . esc_html__('The add-on stores nothing about visitors either. A visitor\'s location is worked out on your server when their browser asks for it, kept in that browser for the visit, and never logged. Coordinates are shown with how accurate they are, when that is known, and there is no map or history of visitors, as MaxMind\'s terms require.', 'honeill-visitor-city-detection') . '</p>';

    $add['developers'] = honeill_vcd_help_code("[honeill_location countries=\"GB\" regions=\"SCT\"]Scottish offer[/honeill_location]\n[honeill_location countries=\"GB,IE\" mode=\"hide\" label=\"eu-banner\"]Shown everywhere else[/honeill_location]")
        . '<p>' . esc_html__('In PHP, where the page isn\'t cached:', 'honeill-visitor-city-detection') . '</p>'
        . honeill_vcd_help_code("// 'Newcastle upon Tyne', 'ENG' and 'Europe/London'; '' when unknown\n\$city = apply_filters( 'honeill_city_city', '' );\n\$region = apply_filters( 'honeill_city_region_code', '' );\n\$zone = apply_filters( 'honeill_city_time_zone', '' );")
        . '<p>' . esc_html__('From JavaScript (never cached), and from the command line:', 'honeill-visitor-city-detection') . '</p>'
        . honeill_vcd_help_code('GET ' . rest_url('honeill-visitor-city-detection/v1/location') . "\n\nwp honeill-city status\nwp honeill-city lookup 81.2.69.160\nwp honeill-city log")
        . '<p>' . sprintf(
            /* translators: %s: link to the developer documentation. */
            esc_html__('Every filter, function and block attribute is listed in the %s.', 'honeill-visitor-city-detection'),
            '<a href="https://github.com/haydenoneill/honeill-visitor-city-detection#readme">' . esc_html__('add-on\'s developer documentation on GitHub', 'honeill-visitor-city-detection') . '</a>'
        ) . '</p>';

    $add['support'] = '<p>' . sprintf(
        /* translators: %s: link to the support forum. */
        esc_html__('For the City tab, the Locations tab or the two blocks, use the %s, and include the "City detection log" text from the Diagnostics tab as well.', 'honeill-visitor-city-detection'),
        '<a href="https://wordpress.org/support/plugin/honeill-visitor-city-detection/">' . esc_html__('City add-on\'s support forum on WordPress.org', 'honeill-visitor-city-detection') . '</a>'
    ) . '</p>';

    foreach ($add as $id => $html) {
        if (isset($sections[$id]['html'])) {
            $sections[$id]['html'] .= $heading . $html;
        }
    }
    return $sections;
}
