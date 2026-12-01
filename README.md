# CGL-WP

A WordPress plugin for embedding [ChatGameLab](https://chatgamelab.eu) games on your site.

ChatGameLab only starts an embedded game after asking the site's own server whether
this visitor may play. This plugin does that part for you:

- **`[cgl_game]` shortcode** prints ChatGameLab's snippet with a fresh player ID and
  request ID on every page view.
- **Callback** at `/wp-json/cgl/v1/callback` answers `{"ok": true}` only for a request ID
  this site issued less than 2 minutes ago, for the same player, with your page ID. Each
  request ID works once, so a snippet copied to another site starts nothing.
- **Settings → ChatGameLab** holds the page ID, embed token, loader script, height,
  play mode and custom CSS for the game.

Players are anonymous: the player ID is a random value kept in a cookie (`cgl_wp_player`),
never a WordPress user ID, name or email.

## Setup

1. **Install and activate** the plugin (see below).
2. **Register the page in ChatGameLab** under *My organisation → Websites*:
   - the page address, where the game is shown, such as `https://example.org/play`;
   - the callback address shown under *Settings → ChatGameLab*, exactly as shown
     (`https://example.org/wp-json/cgl/v1/callback`). A redirect, such as one added for a
     trailing slash or for `www.`, counts as a no.

   Both must be `https` and on the same host. ChatGameLab then gives the page its
   **page ID**.
3. **Wait for approval.** A ChatGameLab admin approves the page's site. Until then, no
   game starts.
4. **Turn embedding on** in the game's *Sharing* page, pick the verified page and the
   key that pays for the plays, and click *Copy snippet*.
5. **Fill in *Settings → ChatGameLab***:
   - **Page ID**: from step 2.
   - **Embed token**: the snippet's `data-token`.
   - **Loader script**: the `src` of the snippet's `<script>` tag.
6. **Put `[cgl_game]` on the page** you registered. Don't let a caching plugin or a CDN
   cache that page: a cached page hands every visitor the same IDs. The plugin sets
   `DONOTCACHEPAGE`, which most caching plugins respect.
7. **Add the notices** ChatGameLab asks for: name ChatGameLab and the AI provider in your
   privacy policy; on the game page, say that the visitor talks to an AI, state the age
   the game is meant for, and name a contact for harmful content.

### Can't find the page ID?

ChatGameLab sends it with every callback. Leave the field empty, turn on `WP_DEBUG`, and
try to start the game. The refused start is logged with the request, including `pageId`.

### Checking the callback

This should answer `HTTP 200` with `{"ok":false}`. A `301`/`302` or a `404` means the
registered address is wrong. Opening the address in a browser works too and shows the same
answer.

ChatGameLab asks with a POST and a JSON body. The callback also answers GET and HEAD,
checking a GET's query parameters the same way, so a reachability check never gets a 404.

```bash
curl -i -X POST https://example.org/wp-json/cgl/v1/callback -H 'Content-Type: application/json' -d '{"pageId":"x","playerId":"x","requestId":"x"}'
```

## Shortcode

```
[cgl_game]
```

Each setting can be overridden per page:

| Attribute | Default | Meaning |
|---|---|---|
| `token` | setting | The game's embed token. |
| `src` | setting | The loader script address. |
| `height` | setting (`32rem`) | The height of the game. |
| `mode` | setting | `live` or `rounds`, for games that play both ways. |
| `lang` | site language | The player's language, such as `de`. |
| `title` | `Game` | The frame's title for screen readers. |
| `css` | — | An `https` stylesheet address, loaded into the game. |

Several games on one page each get their own shortcode and share one loader script.

## Styling

The game plays in a frame, so your theme's CSS (and a page builder's, such as Oxygen's)
does not reach it. Three ways do:

- **Settings → ChatGameLab → Custom CSS** styles every game on the site. The shortcode
  prints it once per page as a `<style data-cgl>` block, and ChatGameLab's loader hands
  it into each game. Write only CSS rules, without a `<style>` tag; `<` is removed.

  Above the field, the **style editor** sets colours, font and corners for every part of
  the game, with a schematic preview at three frame sizes and of the start screens, and
  a dark preset. It writes its CSS into Custom CSS between two `style editor` marker
  comments and rewrites only that block, so rules written outside it stay. The preview
  shows the whole field, hand-written rules included.
- **A `<style data-cgl>` block** anywhere on one page, such as in a page builder's code
  block, adds to it for that page.
- **The `css` attribute** loads an `https` stylesheet into the game:
  `[cgl_game css="https://example.org/cgl-game.css"]`.

```css
:root {
  --cgl-accent: #b4235a;
  --cgl-font: system-ui, sans-serif;
  --cgl-radius: 1rem;
  --cgl-bg: #fff8f2;
}
[data-part="send"] { background: var(--cgl-accent); color: #fff; }
```

Style against the `--cgl-*` variables and `[data-part="…"]` names in
[ChatGameLab's embedding guide](https://github.com/flocko-motion/chatgamelab/blob/v2/development/docs/embedding.md#5-styling);
other selectors may change. Fonts and images load only from your own site, ChatGameLab
or `data:` addresses, not from Google Fonts or another CDN.

## Deciding who may play

By default, any visitor who loaded the page may start a game. To add your own rules
(signed in, a member, under a daily limit), use the `cgl_wp_allow_start` filter. It runs
only for requests that passed the plugin's own checks:

```php
add_filter('cgl_wp_allow_start', function (bool $ok, array $ask) {
    return $ok && my_visitor_may_play($ask['playerId']);
}, 10, 2);
```

## Installing

**Bedrock / Composer**, from this repository:

```json
"repositories": [
  { "type": "vcs", "url": "https://github.com/Spielarchitekten/CGL-WP" }
],
"require": {
  "spielarchitekten/cgl-wp": "dev-main"
}
```

**By hand:** copy the repository into `wp-content/plugins/cgl-wp/` and activate it.

Requires WordPress 6.3 and PHP 8.0. Uninstalling the plugin deletes its settings.
