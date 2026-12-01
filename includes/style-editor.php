<?php
/**
 * The style editor on Settings → ChatGameLab: controls for ChatGameLab's
 * --cgl-* variables and [data-part] names, a schematic preview of the game,
 * and the CSS they make, written into the Custom CSS field.
 *
 * The editor's values are kept as JSON in the "style" setting, so the
 * controls come back as they were. The CSS it makes sits between two marker
 * comments in Custom CSS; whatever is written outside the markers stays.
 */

defined('ABSPATH') || exit;

/**
 * What the editor offers, and the CSS each control writes. A part's control
 * may write several rules: ChatGameLab draws some parts from inner elements
 * (a message's card, the divider's lines), and those are named here.
 */
function cgl_wp_style_config(): array {
    $bg     = __('Background', 'cgl-wp');
    $text   = __('Text', 'cgl-wp');
    $border = __('Border', 'cgl-wp');

    return array(
        'vars'  => array(
            array('key' => 'accent', 'type' => 'color', 'label' => __('Accent', 'cgl-wp'), 'help' => __('Send and voice button edges, the player’s lines', 'cgl-wp')),
            array('key' => 'bg', 'type' => 'color', 'label' => __('Background', 'cgl-wp'), 'help' => __('Behind the conversation', 'cgl-wp')),
            array('key' => 'fg', 'type' => 'color', 'label' => __('Text', 'cgl-wp'), 'help' => __('The game’s messages', 'cgl-wp')),
            array('key' => 'font', 'type' => 'font', 'label' => __('Font', 'cgl-wp'), 'help' => __('Only fonts on the visitor’s device or on your own site load', 'cgl-wp')),
            array('key' => 'radius', 'type' => 'length', 'label' => __('Corners', 'cgl-wp'), 'help' => __('Messages and the input', 'cgl-wp')),
        ),
        'parts' => array(
            array('key' => 'page', 'label' => __('Around the game', 'cgl-wp'), 'help' => __('Behind the start screens and the status values', 'cgl-wp'), 'props' => array(
                'bg' => array($bg, array(array('body, main', 'background'))),
            )),
            array('key' => 'scene', 'label' => __('Conversation area', 'cgl-wp'), 'props' => array(
                'bg' => array($bg, array(array('[data-part="scene"]', 'background'))),
            )),
            array('key' => 'message', 'label' => __('Game message', 'cgl-wp'), 'props' => array(
                'bg'     => array($bg, array(array('[data-part="message"] .game-scene', 'background'))),
                'text'   => array($text, array(array('[data-part="message"] .narrative', 'color'))),
                'border' => array($border, array(array('[data-part="message"] .game-scene', 'border-color'))),
            )),
            array('key' => 'player-message', 'label' => __('Player’s line', 'cgl-wp'), 'props' => array(
                'bg'     => array($bg, array(array('[data-part="player-message"]', 'background'))),
                'text'   => array($text, array(array('[data-part="player-message"]', 'color'))),
                'border' => array($border, array(array('[data-part="player-message"]', 'border-color'))),
            )),
            array('key' => 'system-message', 'label' => __('Engine line', 'cgl-wp'), 'help' => __('Such as why a game is over', 'cgl-wp'), 'props' => array(
                'bg'     => array($bg, array(array('[data-part="system-message"]', 'background'))),
                'text'   => array($text, array(array('[data-part="system-message"]', 'color'))),
                'border' => array($border, array(array('[data-part="system-message"]', 'border-color'))),
            )),
            array('key' => 'picture', 'label' => __('Picture', 'cgl-wp'), 'help' => __('Large frames only', 'cgl-wp'), 'props' => array(
                'border' => array($border, array(array('[data-part="picture"]', 'box-shadow', '0 0 0 2px %s'))),
            )),
            array('key' => 'divider', 'label' => __('Divider', 'cgl-wp'), 'help' => __('Between turns, large frames only', 'cgl-wp'), 'props' => array(
                'text'   => array(__('Symbol', 'cgl-wp'), array(array('[data-part="divider"]', 'color'))),
                'border' => array(__('Line', 'cgl-wp'), array(array('[data-part="divider"]::before, [data-part="divider"]::after', 'background'))),
            )),
            array('key' => 'status', 'label' => __('Status bar', 'cgl-wp'), 'help' => __('Large frames only', 'cgl-wp'), 'props' => array(
                'bg'     => array($bg, array(array('[data-part="status"]', 'background'))),
                'border' => array($border, array(array('[data-part="status"]', 'border-bottom-color'))),
            )),
            array('key' => 'status-field', 'label' => __('Status value', 'cgl-wp'), 'props' => array(
                'bg'     => array($bg, array(array('[data-part="status-field"]', 'background'))),
                'text'   => array($text, array(array('[data-part="status-field"]', 'color'))),
                'border' => array($border, array(array('[data-part="status-field"]', 'border-color'))),
            )),
            array('key' => 'compose', 'label' => __('Input bar', 'cgl-wp'), 'props' => array(
                'bg'     => array($bg, array(array('[data-part="compose"]', 'background'))),
                'text'   => array($text, array(array('[data-part="compose"]', 'color'))),
                'border' => array($border, array(array('[data-part="compose"]', 'border-color'))),
            )),
            array('key' => 'input', 'label' => __('Text field', 'cgl-wp'), 'props' => array(
                'bg'     => array($bg, array(array('[data-part="input"]', 'background'))),
                'text'   => array($text, array(array('[data-part="input"]', 'color'))),
                'border' => array($border, array(array('[data-part="input"]', 'border-color'))),
            )),
            array('key' => 'send', 'label' => __('Send button', 'cgl-wp'), 'props' => array(
                'bg'     => array($bg, array(array('[data-part="send"]', 'background'))),
                'text'   => array($text, array(array('[data-part="send"]', 'color'))),
                'border' => array($border, array(array('[data-part="send"]', 'border-color'))),
            )),
            array('key' => 'talk', 'label' => __('Voice buttons', 'cgl-wp'), 'help' => __('Their background shows the microphone’s state and stays', 'cgl-wp'), 'props' => array(
                'text'   => array(__('Icon', 'cgl-wp'), array(array('[data-part="talk"], [data-part="hold"]', 'color'))),
                'border' => array($border, array(array('[data-part="talk"], [data-part="hold"]', 'border-color'))),
            )),
            array('key' => 'notice', 'label' => __('Waiting line', 'cgl-wp'), 'help' => __('Such as “Connecting…” in the input bar', 'cgl-wp'), 'props' => array(
                'text' => array($text, array(array('[data-part="notice"]', 'color'))),
            )),
            array('key' => 'preparing', 'label' => __('Progress box', 'cgl-wp'), 'help' => __('While the game prepares or the story unfolds', 'cgl-wp'), 'props' => array(
                'bg'     => array($bg, array(array('[data-part="preparing"], #thinking', 'background'))),
                'text'   => array($text, array(array('[data-part="preparing"], #thinking', 'color'))),
                'border' => array($border, array(array('[data-part="preparing"], #thinking', 'border-color'))),
            )),
            array('key' => 'launch', 'label' => __('Start screens', 'cgl-wp'), 'help' => __('When a game cannot start, and the choice of how to play', 'cgl-wp'), 'props' => array(
                'text'        => array($text, array(array('[data-part="launch"], [data-part="options"]', 'color'))),
                'card'        => array(__('Choice cards', 'cgl-wp'), array(array('[data-part="options"] .offer-card', 'background'))),
                'button'      => array(__('Button', 'cgl-wp'), array(array('.options-start, .launch-action.primary', 'background'), array('.launch-action', 'border-color'))),
                'button-text' => array(__('Button text', 'cgl-wp'), array(array('.options-start, .launch-action.primary', 'color'))),
            )),
        ),
        'fonts' => array(
            'ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
            'Georgia, "Times New Roman", serif',
            'ui-rounded, "SF Pro Rounded", "Nunito", system-ui, sans-serif',
            'ui-monospace, "SF Mono", Menlo, Consolas, monospace',
        ),
        'presets' => array(
            'dark' => array(
                'important' => true,
                'vars'      => array('accent' => '#8b9cff', 'bg' => '#0e1117', 'fg' => '#e6e8ee', 'radius' => '14px', 'font' => 'ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'),
                'parts'     => array(
                    'page'           => array('bg' => '#0e1117'),
                    'scene'          => array('bg' => '#0e1117'),
                    'message'        => array('bg' => '#161a22', 'text' => '#e6e8ee', 'border' => '#262b35'),
                    'player-message' => array('bg' => '#23284a', 'text' => '#eef0ff', 'border' => '#4b538a'),
                    'system-message' => array('bg' => '#0e1117', 'text' => '#8b93a3', 'border' => '#2f3440'),
                    'divider'        => array('text' => '#4b5263', 'border' => '#23272f'),
                    'status'         => array('bg' => '#12161d', 'border' => '#1d222b'),
                    'status-field'   => array('bg' => '#1a1f29', 'text' => '#e6e8ee', 'border' => '#2a2f3a'),
                    'compose'        => array('bg' => '#161a22', 'text' => '#e6e8ee', 'border' => '#262b35'),
                    'input'          => array('bg' => '#0e1117', 'text' => '#e6e8ee', 'border' => '#2f3542'),
                    'send'           => array('bg' => '#8b9cff', 'text' => '#0e1117', 'border' => '#8b9cff'),
                    'talk'           => array('text' => '#e6e8ee'),
                    'notice'         => array('text' => '#8b93a3'),
                    'preparing'      => array('bg' => '#161a22', 'text' => '#8b93a3', 'border' => '#262b35'),
                    'launch'         => array('text' => '#e6e8ee', 'card' => '#161a22', 'button' => '#8b9cff', 'button-text' => '#0e1117'),
                ),
            ),
        ),
        'strings' => array(
            'basics'      => __('Basics', 'cgl-wp'),
            'unset'       => __('game default', 'cgl-wp'),
            'reset'       => __('Reset', 'cgl-wp'),
            'important'   => __('Win over each game’s own theme (!important)', 'cgl-wp'),
            'presetDark'  => __('Dark preset', 'cgl-wp'),
            'clearAll'    => __('Clear all', 'cgl-wp'),
            'confirmAll'  => __('Replace all editor values?', 'cgl-wp'),
            'large'       => __('Large', 'cgl-wp'),
            'medium'      => __('Medium', 'cgl-wp'),
            'small'       => __('Small', 'cgl-wp'),
            'game'        => __('Game', 'cgl-wp'),
            'startScreen' => __('Start screens', 'cgl-wp'),
            'previewNote' => __('A schematic, not the real game: each game’s own theme changes more than shown here.', 'cgl-wp'),
            // The schematic's sample texts.
            'sampleStory'   => __('The lantern flickers as the door creaks open. Somewhere below, water drips onto stone.', 'cgl-wp'),
            'samplePlayer'  => __('I step inside and listen.', 'cgl-wp'),
            'sampleSystem'  => __('The game is over: the story reached its end.', 'cgl-wp'),
            'sampleInput'   => __('What do you do?', 'cgl-wp'),
            'sampleThink'   => __('The story unfolds…', 'cgl-wp'),
            'sampleField1'  => __('Courage 7', 'cgl-wp'),
            'sampleField2'  => __('Lamp oil 3', 'cgl-wp'),
            'sampleLaunch'  => __('Your page did not let the game start.', 'cgl-wp'),
            'sampleRetry'   => __('Try again', 'cgl-wp'),
            'sampleOptions' => __('How do you want to play?', 'cgl-wp'),
            'sampleLive'    => __('Live, by voice', 'cgl-wp'),
            'sampleRounds'  => __('In rounds, by text', 'cgl-wp'),
            'sampleStart'   => __('Start the game', 'cgl-wp'),
            'samplePrepare' => __('Preparing the story…', 'cgl-wp'),
            'sampleConnect' => __('Connecting…', 'cgl-wp'),
        ),
    );
}

/** The editor's values, kept to the controls it has and to values that are safe in CSS. */
function cgl_wp_sanitize_style($json): string {
    $input = json_decode((string) $json, true);
    if (!is_array($input)) {
        return '';
    }
    $config = cgl_wp_style_config();
    $color  = '/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/';
    $clean  = array('important' => !empty($input['important']), 'vars' => array(), 'parts' => array());

    foreach ($config['vars'] as $var) {
        $value = trim((string) ($input['vars'][$var['key']] ?? ''));
        $ok = match ($var['type']) {
            'color'  => (bool) preg_match($color, $value),
            'length' => (bool) preg_match('/^\d{1,2}px$/', $value),
            'font'   => (bool) preg_match('/^[A-Za-z0-9 ,"\'_-]{1,200}$/', $value),
            default  => false,
        };
        if ($ok) {
            $clean['vars'][$var['key']] = $value;
        }
    }
    foreach ($config['parts'] as $part) {
        foreach (array_keys($part['props']) as $prop) {
            $value = trim((string) ($input['parts'][$part['key']][$prop] ?? ''));
            if (preg_match($color, $value)) {
                $clean['parts'][$part['key']][$prop] = $value;
            }
        }
    }
    return $clean['vars'] || $clean['parts'] ? (string) wp_json_encode($clean) : '';
}

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'settings_page_cgl-wp') {
        return;
    }
    $dir = dirname(__DIR__);
    $url = plugins_url('assets/', $dir . '/cgl-wp.php');
    wp_enqueue_style('cgl-wp-style-editor', $url . 'style-editor.css', array(), (string) filemtime($dir . '/assets/style-editor.css'));
    wp_enqueue_script('cgl-wp-style-editor', $url . 'style-editor.js', array(), (string) filemtime($dir . '/assets/style-editor.js'), true);
    wp_add_inline_script('cgl-wp-style-editor', 'window.cglStyleEditor = ' . wp_json_encode(cgl_wp_style_config()) . ';', 'before');
});

/** The editor's place on the settings page; the script fills it. */
function cgl_wp_style_editor_markup(array $settings): void {
    ?>
    <div id="cgl-style-editor" class="cgl-se">
        <div class="cgl-se-controls" id="cgl-se-controls"></div>
        <div class="cgl-se-preview">
            <div class="cgl-se-toolbar" id="cgl-se-toolbar"></div>
            <div class="cgl-se-stage">
                <iframe id="cgl-preview" title="<?php esc_attr_e('Preview', 'cgl-wp'); ?>" sandbox="allow-same-origin"></iframe>
            </div>
            <p class="description" id="cgl-se-note"></p>
        </div>
        <input type="hidden" id="cgl_style_state" name="<?php echo esc_attr(CGL_WP_OPTION); ?>[style]"
               value="<?php echo esc_attr($settings['style']); ?>">
    </div>
    <noscript><p><?php esc_html_e('The style editor needs JavaScript. Custom CSS below works without it.', 'cgl-wp'); ?></p></noscript>
    <?php
}
