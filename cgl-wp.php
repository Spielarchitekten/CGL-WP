<?php
/**
 * Plugin Name:       ChatGameLab Embed
 * Plugin URI:        https://github.com/Spielarchitekten/CGL-WP
 * Description:       Embeds ChatGameLab games with the [cgl_game] shortcode and answers ChatGameLab's start callback.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      8.0
 * Author:            Spielarchitekten
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cgl-wp
 * Domain Path:       /languages
 */

defined('ABSPATH') || exit;

const CGL_WP_OPTION      = 'cgl_wp_settings';
const CGL_WP_COOKIE      = 'cgl_wp_player';
const CGL_WP_REST_NS     = 'cgl/v1';
const CGL_WP_REST_ROUTE  = '/callback';
const CGL_WP_REQUEST_TTL = 2 * MINUTE_IN_SECONDS;

/** Saved settings merged over the defaults. */
function cgl_wp_settings(): array {
    $saved = get_option(CGL_WP_OPTION, array());
    return array_merge(array(
        'page_id'    => '',
        'token'      => '',
        'src'        => '',
        'height'     => '32rem',
        'mode'       => '',
        'custom_css' => '',
        'style'      => '',
    ), is_array($saved) ? $saved : array());
}

/** CSS for inside a <style> element: without "<" it cannot close the element or open another. */
function cgl_wp_clean_css(string $css): string {
    return trim(str_replace(array('<', "\r\n", "\r"), array('', "\n", "\n"), $css));
}

/** The address to register in ChatGameLab as the page's callback address. */
function cgl_wp_callback_url(): string {
    return rest_url(CGL_WP_REST_NS . CGL_WP_REST_ROUTE);
}

add_action('init', function () {
    load_plugin_textdomain('cgl-wp', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

require_once __DIR__ . '/includes/shortcode.php';
require_once __DIR__ . '/includes/callback.php';

if (is_admin()) {
    require_once __DIR__ . '/includes/settings.php';
}
