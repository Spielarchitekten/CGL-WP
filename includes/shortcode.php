<?php
/**
 * [cgl_game] prints the ChatGameLab snippet with a fresh player and request ID
 * for every page view ("stored request IDs" pattern of the ChatGameLab guide).
 *
 * Every setting can be overridden per shortcode:
 *   [cgl_game token="…" src="…" height="40rem" mode="live|rounds" lang="de" title="Game" css="https://…/cgl.css"]
 */

defined('ABSPATH') || exit;

/** Anonymous, random visitor ID, kept in a cookie so a visitor stays the same guest. */
function cgl_wp_player_id(): string {
    $cookie = $_COOKIE[CGL_WP_COOKIE] ?? '';
    if (is_string($cookie) && preg_match('/^[a-f0-9]{32}$/', $cookie)) {
        return $cookie;
    }
    return bin2hex(random_bytes(16));
}

/** Remember the visitor ID; shortcodes usually render after headers are sent, so fall back to JS. */
function cgl_wp_remember_player(string $player): string {
    if (isset($_COOKIE[CGL_WP_COOKIE])) {
        return '';
    }
    if (!headers_sent()) {
        setcookie(CGL_WP_COOKIE, $player, array(
            'expires'  => time() + YEAR_IN_SECONDS,
            'path'     => '/',
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ));
        return '';
    }
    $cookie = CGL_WP_COOKIE . '=' . $player . ';path=/;max-age=' . YEAR_IN_SECONDS . ';samesite=lax' . (is_ssl() ? ';secure' : '');
    return sprintf('<script>document.cookie=%s;</script>', wp_json_encode($cookie));
}

function cgl_wp_shortcode($atts): string {
    $settings = cgl_wp_settings();
    $atts = shortcode_atts(array(
        'token'  => $settings['token'],
        'src'    => $settings['src'],
        'height' => $settings['height'],
        'mode'   => $settings['mode'],
        'lang'   => substr(get_locale(), 0, 2),
        'title'  => __('Game', 'cgl-wp'),
        'css'    => '',
    ), $atts, 'cgl_game');

    if ($atts['token'] === '' || $atts['src'] === '') {
        return current_user_can('manage_options')
            ? '<p><strong>[cgl_game]:</strong> ' . esc_html__('Embed token and loader script are missing. Fill them in under Settings → ChatGameLab.', 'cgl-wp') . '</p>'
            : '';
    }

    // A cached page would hand every visitor the same request ID.
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }

    $player  = cgl_wp_player_id();
    $request = wp_generate_uuid4();
    set_transient('cgl_wp_' . $request, $player, CGL_WP_REQUEST_TTL);

    $attrs = array(
        'data-token'   => $atts['token'],
        'data-player'  => $player,
        'data-request' => $request,
        'data-lang'    => $atts['lang'],
        'data-title'   => $atts['title'],
        'data-mode'    => in_array($atts['mode'], array('live', 'rounds'), true) ? $atts['mode'] : '',
        'data-css'     => $atts['css'] !== '' ? esc_url($atts['css'], array('https')) : '',
    );

    $html = '<div data-cgl-embed';
    foreach ($attrs as $name => $value) {
        if ($value !== '') {
            $html .= sprintf(' %s="%s"', $name, esc_attr($value));
        }
    }
    $html .= sprintf(' style="height: %s"></div>', esc_attr($atts['height']));

    // One loader and one style block per page, even with several games. The
    // loader hands every <style data-cgl> block on the page into each game.
    static $loader_printed = false;
    if (!$loader_printed) {
        $css = cgl_wp_clean_css((string) $settings['custom_css']);
        if ($css !== '') {
            $html = "<style data-cgl>\n" . $css . "\n</style>" . $html;
        }
        $html .= sprintf('<script src="%s" async></script>', esc_url($atts['src'], array('https')));
        $loader_printed = true;
    }

    return cgl_wp_remember_player($player) . $html;
}
add_shortcode('cgl_game', 'cgl_wp_shortcode');
