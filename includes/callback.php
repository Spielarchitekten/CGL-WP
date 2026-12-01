<?php
/**
 * The callback ChatGameLab asks before each game start. Only 200 with
 * {"ok": true} lets the game start; every other answer means no.
 *
 * ChatGameLab asks with a POST and a JSON body. GET and HEAD are answered too,
 * so a reachability check gets a 200 instead of a 404; a GET is checked the
 * same way, with the IDs as query parameters.
 */

defined('ABSPATH') || exit;

add_action('rest_api_init', function () {
    register_rest_route(CGL_WP_REST_NS, CGL_WP_REST_ROUTE, array(
        'methods'             => array('POST', 'GET', 'HEAD'),
        'callback'            => 'cgl_wp_callback',
        'permission_callback' => '__return_true',
    ));
});

function cgl_wp_callback(WP_REST_Request $req): WP_REST_Response {
    $page_id = cgl_wp_settings()['page_id'];
    $ask     = array_intersect_key($req->get_params(), array_flip(array('pageId', 'playerId', 'requestId')));
    $page    = (string) ($ask['pageId'] ?? '');
    $player  = (string) ($ask['playerId'] ?? '');
    $request = (string) ($ask['requestId'] ?? '');

    $ok     = false;
    $reason = '';

    if ($page_id === '') {
        $reason = 'no page ID set in Settings → ChatGameLab';
    } elseif (!hash_equals($page_id, strtolower($page))) {
        $reason = 'pageId mismatch';
    } elseif (!preg_match('/^[a-f0-9-]{36}$/', $request)) {
        $reason = 'malformed requestId';
    } else {
        $stored = get_transient('cgl_wp_' . $request);
        delete_transient('cgl_wp_' . $request); // a request ID works once
        if ($stored === false) {
            $reason = 'unknown or expired requestId';
        } elseif (!hash_equals((string) $stored, $player)) {
            $reason = 'playerId mismatch';
        } else {
            $ok = true;
        }
    }

    if (!$ok && defined('WP_DEBUG') && WP_DEBUG) {
        error_log('[cgl-wp] callback refused: ' . $reason . ' ' . wp_json_encode($ask));
    }

    /**
     * Last say on whether this visitor may play (signed in, a member, under a daily limit…).
     * Runs only for requests that passed the checks above.
     *
     * @param bool  $ok  True so far.
     * @param array $ask The callback body: pageId, playerId, requestId.
     */
    if ($ok) {
        $ok = (bool) apply_filters('cgl_wp_allow_start', true, $ask);
    }

    return new WP_REST_Response(array('ok' => $ok), 200);
}
