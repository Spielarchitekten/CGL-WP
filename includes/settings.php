<?php
/**
 * Settings → ChatGameLab: page ID, embed token, loader script, height, play
 * mode, and the game's style (the style editor and custom CSS).
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/style-editor.php';

add_action('admin_init', function () {
    register_setting('cgl_wp', CGL_WP_OPTION, array(
        'type'              => 'array',
        'sanitize_callback' => 'cgl_wp_sanitize_settings',
        'default'           => array(),
    ));
});

add_action('admin_menu', function () {
    add_options_page('ChatGameLab', 'ChatGameLab', 'manage_options', 'cgl-wp', 'cgl_wp_settings_page');
});

add_filter('plugin_action_links_' . plugin_basename(dirname(__DIR__) . '/cgl-wp.php'), function ($links) {
    array_unshift($links, sprintf('<a href="%s">%s</a>', esc_url(admin_url('options-general.php?page=cgl-wp')), esc_html__('Settings', 'cgl-wp')));
    return $links;
});

/** Invalid values keep the previous value and show an error. */
function cgl_wp_sanitize_settings($input): array {
    $clean = cgl_wp_settings();
    $input = is_array($input) ? $input : array();
    $error = function (string $field, string $message) {
        add_settings_error(CGL_WP_OPTION, $field, $message);
    };

    $page_id = strtolower(trim((string) ($input['page_id'] ?? '')));
    if ($page_id === '' || preg_match('/^[a-f0-9]{16}$/', $page_id)) {
        $clean['page_id'] = $page_id;
    } else {
        $error('page_id', __('The page ID must be 16 hex characters (0–9, a–f). The previous value was kept.', 'cgl-wp'));
    }

    $token = trim((string) ($input['token'] ?? ''));
    if ($token === '' || preg_match('/^[A-Za-z0-9._~-]+$/', $token)) {
        $clean['token'] = $token;
    } else {
        $error('token', __('The embed token contains invalid characters. The previous value was kept.', 'cgl-wp'));
    }

    $src = trim((string) ($input['src'] ?? ''));
    if ($src === '' || (wp_http_validate_url($src) && str_starts_with($src, 'https://'))) {
        $clean['src'] = $src;
    } else {
        $error('src', __('The loader script must be an https address. The previous value was kept.', 'cgl-wp'));
    }

    $height = trim((string) ($input['height'] ?? ''));
    if (preg_match('/^\d+(\.\d+)?(rem|em|px|vh|%)$/', $height)) {
        $clean['height'] = $height;
    } else {
        $error('height', __('The height needs a unit, such as 32rem or 600px. The previous value was kept.', 'cgl-wp'));
    }

    $mode = (string) ($input['mode'] ?? '');
    $clean['mode'] = in_array($mode, array('live', 'rounds'), true) ? $mode : '';

    $css = (string) ($input['custom_css'] ?? '');
    $clean['custom_css'] = cgl_wp_clean_css($css);
    if (str_contains($css, '<')) {
        $error('css', esc_html__('The CSS may not contain "<"; it was removed. Put only CSS rules here, without a <style> tag.', 'cgl-wp'));
    }

    $clean['style'] = cgl_wp_sanitize_style($input['style'] ?? '');

    return $clean;
}

function cgl_wp_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $s    = cgl_wp_settings();
    $name = CGL_WP_OPTION;
    ?>
    <div class="wrap">
        <h1>ChatGameLab</h1>
        <p><?php printf(
            /* translators: %s: the shortcode */
            esc_html__('Settings for embedded ChatGameLab games. Then place the game on a page with the shortcode %s.', 'cgl-wp'),
            '<code>[cgl_game]</code>'
        ); ?></p>

        <form method="post" action="options.php">
            <?php settings_fields('cgl_wp'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Callback address', 'cgl-wp'); ?></th>
                    <td>
                        <input type="text" class="large-text code" readonly onfocus="this.select()"
                               value="<?php echo esc_attr(cgl_wp_callback_url()); ?>">
                        <p class="description"><?php esc_html_e('Register exactly this address in ChatGameLab under My organisation → Websites, without a trailing slash. It must be on the same host as the game page.', 'cgl-wp'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cgl_page_id"><?php esc_html_e('Page ID', 'cgl-wp'); ?></label></th>
                    <td>
                        <input type="text" id="cgl_page_id" class="regular-text code" maxlength="16"
                               name="<?php echo esc_attr($name); ?>[page_id]" value="<?php echo esc_attr($s['page_id']); ?>"
                               placeholder="3f9a1c0b7d2e4a65">
                        <p class="description"><?php esc_html_e('16 hex characters, given by ChatGameLab when the page is registered. Without it, the callback refuses every start.', 'cgl-wp'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cgl_token"><?php esc_html_e('Embed token', 'cgl-wp'); ?></label></th>
                    <td>
                        <input type="text" id="cgl_token" class="regular-text code"
                               name="<?php echo esc_attr($name); ?>[token]" value="<?php echo esc_attr($s['token']); ?>">
                        <p class="description"><?php esc_html_e('The data-token value from the snippet (game → Sharing → “Copy snippet”).', 'cgl-wp'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cgl_src"><?php esc_html_e('Loader script', 'cgl-wp'); ?></label></th>
                    <td>
                        <input type="url" id="cgl_src" class="large-text code"
                               name="<?php echo esc_attr($name); ?>[src]" value="<?php echo esc_attr($s['src']); ?>"
                               placeholder="https://…/api/engine/playback-engine/embed.js">
                        <p class="description"><?php esc_html_e('The src address of the snippet’s script tag.', 'cgl-wp'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cgl_height"><?php esc_html_e('Height', 'cgl-wp'); ?></label></th>
                    <td>
                        <input type="text" id="cgl_height" class="small-text"
                               name="<?php echo esc_attr($name); ?>[height]" value="<?php echo esc_attr($s['height']); ?>">
                        <p class="description"><?php esc_html_e('For example 32rem, 600px or 80vh.', 'cgl-wp'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cgl_mode"><?php esc_html_e('Play mode', 'cgl-wp'); ?></label></th>
                    <td>
                        <select id="cgl_mode" name="<?php echo esc_attr($name); ?>[mode]">
                            <option value="" <?php selected($s['mode'], ''); ?>><?php esc_html_e('Player chooses', 'cgl-wp'); ?></option>
                            <option value="live" <?php selected($s['mode'], 'live'); ?>>live</option>
                            <option value="rounds" <?php selected($s['mode'], 'rounds'); ?>>rounds</option>
                        </select>
                        <p class="description"><?php esc_html_e('Only matters for games that play both ways.', 'cgl-wp'); ?></p>
                    </td>
                </tr>
            </table>

            <h2><?php esc_html_e('Style', 'cgl-wp'); ?></h2>
            <p><?php esc_html_e('The game plays in a frame, so your theme’s CSS does not reach it. Pick colours here: the editor writes the CSS into Custom CSS below, which styles every game on the site. Untouched values keep the game’s own look.', 'cgl-wp'); ?></p>
            <?php cgl_wp_style_editor_markup($s); ?>

            <h3><label for="cgl_css"><?php esc_html_e('Custom CSS', 'cgl-wp'); ?></label></h3>
            <textarea id="cgl_css" class="large-text code" rows="14" spellcheck="false"
                      name="<?php echo esc_attr($name); ?>[custom_css]"
                      placeholder=":root { --cgl-accent: #b4235a; }&#10;[data-part=&quot;send&quot;] { color: #fff; }"><?php echo esc_textarea($s['custom_css']); ?></textarea>
            <p class="description"><?php printf(
                /* translators: %1$s: the editor's marker comment, %2$s: --cgl-* variables, %3$s: [data-part] selector, %4$s: link to the ChatGameLab embedding guide */
                esc_html__('The editor rewrites only the block between its %1$s comments; write your own rules outside it. Use the %2$s variables and %3$s selectors from %4$s. No <style> tag.', 'cgl-wp'),
                '<code>style editor</code>',
                '<code>--cgl-*</code>',
                '<code>[data-part="…"]</code>',
                '<a href="https://github.com/flocko-motion/chatgamelab/blob/v2/development/docs/embedding.md#5-styling" target="_blank" rel="noopener">' . esc_html__('ChatGameLab’s embedding guide', 'cgl-wp') . '</a>'
            ); ?></p>
            <?php submit_button(); ?>
        </form>

        <h2><?php esc_html_e('Testing', 'cgl-wp'); ?></h2>
        <p><?php esc_html_e('The callback must answer with HTTP 200 and {"ok":false}, without a redirect:', 'cgl-wp'); ?></p>
        <pre style="background:#fff;padding:12px;overflow:auto;">curl -i -X POST <?php echo esc_html(cgl_wp_callback_url()); ?> -H 'Content-Type: application/json' -d '{"pageId":"x","playerId":"x","requestId":"x"}'</pre>
        <p><?php esc_html_e('With WP_DEBUG on, refused starts are written to the error log with the reason and the request, including the page ID ChatGameLab sent.', 'cgl-wp'); ?></p>
    </div>
    <?php
}
