/**
 * The style editor on Settings → ChatGameLab. Its controls write the editor's
 * values (a hidden field, saved with the settings) and a block of CSS between
 * two marker comments in the Custom CSS field; the rest of that field is left
 * as written. The preview is a schematic of the game in an iframe, styled by
 * the whole Custom CSS field, so hand-written CSS shows in it too.
 *
 * What each control writes comes from cgl_wp_style_config() in PHP.
 */
(function () {
  "use strict";

  var cfg = window.cglStyleEditor;
  var controls = document.getElementById("cgl-se-controls");
  var toolbar = document.getElementById("cgl-se-toolbar");
  var frame = document.getElementById("cgl-preview");
  var stateInput = document.getElementById("cgl_style_state");
  var textarea = document.getElementById("cgl_css");
  if (!cfg || !controls || !frame || !stateInput || !textarea) return;

  var S = cfg.strings;
  var START = "/* --- style editor: start --- */";
  var END = "/* --- style editor: end --- */";
  var HEX = /^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/;

  var state = read(stateInput.value);

  function read(json) {
    var v = {};
    try { v = JSON.parse(json || "{}") || {}; } catch (e) { v = {}; }
    return {
      important: v.important !== false,
      vars: v.vars && typeof v.vars === "object" ? v.vars : {},
      parts: v.parts && typeof v.parts === "object" ? v.parts : {},
    };
  }

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text) node.textContent = text;
    return node;
  }

  // ── The CSS ─────────────────────────────────────────────────────────

  function css() {
    var imp = state.important ? " !important" : "";
    var blocks = [];
    var vars = [];
    cfg.vars.forEach(function (v) {
      if (state.vars[v.key]) vars.push("  --cgl-" + v.key + ": " + state.vars[v.key] + ";");
    });
    if (vars.length) blocks.push(":root {\n" + vars.join("\n") + "\n}");

    // Rules of one selector are gathered into one block, in the order met.
    var order = [];
    var rules = {};
    cfg.parts.forEach(function (part) {
      var values = state.parts[part.key] || {};
      Object.keys(part.props).forEach(function (prop) {
        var value = values[prop];
        if (!value) return;
        part.props[prop][1].forEach(function (rule) {
          var selector = rule[0];
          var declared = rule[2] ? rule[2].replace("%s", value) : value;
          if (!rules[selector]) { rules[selector] = []; order.push(selector); }
          rules[selector].push("  " + rule[1] + ": " + declared + imp + ";");
        });
      });
    });
    order.forEach(function (selector) {
      blocks.push(selector.split(", ").join(",\n") + " {\n" + rules[selector].join("\n") + "\n}");
    });
    return blocks.join("\n\n");
  }

  /** Puts the editor's CSS at the top of Custom CSS, replacing its last block. */
  function write() {
    var rest = textarea.value;
    var a = rest.indexOf(START);
    var b = rest.indexOf(END);
    if (a !== -1 && b > a) rest = (rest.slice(0, a) + rest.slice(b + END.length)).trim();
    var made = css();
    textarea.value = made ? START + "\n" + made + "\n" + END + (rest ? "\n\n" + rest : "") : rest;
    stateInput.value = JSON.stringify(state);
    preview();
    mark();
  }

  function set(group, key, prop, value) {
    if (group === "vars") {
      if (value) state.vars[key] = value; else delete state.vars[key];
    } else {
      var values = state.parts[key] || (state.parts[key] = {});
      if (value) values[prop] = value; else delete values[prop];
      if (!Object.keys(values).length) delete state.parts[key];
    }
    write();
  }

  // ── Controls ────────────────────────────────────────────────────────

  var uid = 0;

  function row(label, help, field, reset, isSet) {
    var line = el("div", "cgl-se-row" + (isSet ? "" : " is-unset"));
    var id = "cgl-se-" + (++uid);
    var name = el("label", "", label);
    name.htmlFor = id;
    if (help) name.title = help;
    field.querySelector("input, select").id = id;
    var clear = el("button", "button-link cgl-se-reset", "×");
    clear.type = "button";
    clear.title = S.reset;
    clear.setAttribute("aria-label", S.reset + ": " + label);
    clear.addEventListener("click", reset);
    line.append(name, field, clear);
    return line;
  }

  function colorField(label, help, value, onChange) {
    var field = el("span", "cgl-se-field");
    var pick = el("input");
    pick.type = "color";
    pick.value = /^#[0-9a-fA-F]{6}$/.test(value || "") ? value : "#808080";
    var text = el("input", "cgl-se-hex");
    text.type = "text";
    text.value = value || "";
    text.placeholder = S.unset;
    text.spellcheck = false;
    text.setAttribute("aria-label", label);
    pick.setAttribute("aria-label", label);
    field.append(pick, text);
    var line;
    function changed(v) {
      line.classList.toggle("is-unset", !v);
      onChange(v);
    }
    pick.addEventListener("input", function () { text.value = pick.value; changed(pick.value); });
    text.addEventListener("input", function () {
      var v = text.value.trim();
      if (v === "" || HEX.test(v)) {
        text.classList.remove("is-bad");
        if (v.length === 7) pick.value = v;
        changed(v);
      } else {
        text.classList.add("is-bad");
      }
    });
    line = row(label, help, field, function () { text.value = ""; text.classList.remove("is-bad"); changed(""); }, !!value);
    // The text field is the one a label names: it holds "unset", the picker cannot.
    line.querySelector("label").htmlFor = text.id = pick.id + "-hex";
    return line;
  }

  function lengthField(label, help, value, onChange) {
    var field = el("span", "cgl-se-field");
    var range = el("input");
    range.type = "range";
    range.min = "0";
    range.max = "32";
    range.value = value ? parseInt(value, 10) : "12";
    var out = el("output", "cgl-se-out", value || S.unset);
    field.append(range, out);
    var line;
    range.addEventListener("input", function () {
      out.textContent = range.value + "px";
      line.classList.remove("is-unset");
      onChange(range.value + "px");
    });
    line = row(label, help, field, function () { out.textContent = S.unset; line.classList.add("is-unset"); onChange(""); }, !!value);
    return line;
  }

  function fontField(label, help, value, onChange) {
    var field = el("span", "cgl-se-field");
    var input = el("input", "cgl-se-font");
    input.type = "text";
    input.value = value || "";
    input.placeholder = S.unset;
    input.spellcheck = false;
    var list = el("datalist");
    list.id = "cgl-se-fonts";
    cfg.fonts.forEach(function (font) { var o = el("option"); o.value = font; list.append(o); });
    input.setAttribute("list", list.id);
    field.append(input, list);
    var line;
    input.addEventListener("input", function () {
      var v = input.value.trim();
      // The same characters the settings keep; anything else is not saved.
      var ok = v === "" || /^[A-Za-z0-9 ,"'_-]{1,200}$/.test(v);
      input.classList.toggle("is-bad", !ok);
      if (!ok) return;
      line.classList.toggle("is-unset", !v);
      onChange(v);
    });
    line = row(label, help, field, function () { input.value = ""; input.classList.remove("is-bad"); line.classList.add("is-unset"); onChange(""); }, !!value);
    return line;
  }

  function group(title, help, open) {
    var box = el("details", "cgl-se-group");
    box.open = !!open;
    var summary = el("summary", "", title);
    if (help) summary.append(el("span", "cgl-se-help", help));
    box.append(summary);
    return box;
  }

  function render() {
    controls.textContent = "";

    var top = el("div", "cgl-se-actions");
    var important = el("label", "cgl-se-important");
    var box = el("input");
    box.type = "checkbox";
    box.checked = state.important;
    box.addEventListener("change", function () { state.important = box.checked; write(); });
    important.append(box, document.createTextNode(" " + S.important));
    top.append(important);
    Object.keys(cfg.presets).forEach(function (name) {
      var b = el("button", "button", name === "dark" ? S.presetDark : name);
      b.type = "button";
      b.addEventListener("click", function () {
        if (hasValues() && !window.confirm(S.confirmAll)) return;
        state = read(JSON.stringify(cfg.presets[name]));
        render();
        write();
      });
      top.append(b);
    });
    var clear = el("button", "button", S.clearAll);
    clear.type = "button";
    clear.addEventListener("click", function () {
      if (hasValues() && !window.confirm(S.confirmAll)) return;
      state = read(JSON.stringify({ important: state.important }));
      render();
      write();
    });
    top.append(clear);
    controls.append(top);

    var basics = group(S.basics, "", true);
    basics.dataset.key = "vars";
    cfg.vars.forEach(function (v) {
      var value = state.vars[v.key] || "";
      var change = function (x) { set("vars", v.key, null, x); };
      var make = v.type === "color" ? colorField : v.type === "length" ? lengthField : fontField;
      basics.append(make(v.label, v.help, value, change));
    });
    controls.append(basics);

    cfg.parts.forEach(function (part) {
      var box = group(part.label, part.help || "", false);
      box.dataset.key = part.key;
      var values = state.parts[part.key] || {};
      Object.keys(part.props).forEach(function (prop) {
        box.append(colorField(part.props[prop][0], "", values[prop] || "", function (x) { set("parts", part.key, prop, x); }));
      });
      controls.append(box);
    });
    mark();
  }

  function hasValues() {
    return Object.keys(state.vars).length > 0 || Object.keys(state.parts).length > 0;
  }

  /** A dot on each group that sets something. */
  function mark() {
    controls.querySelectorAll(".cgl-se-group").forEach(function (box) {
      var key = box.dataset.key;
      var on = key === "vars" ? Object.keys(state.vars).length > 0 : !!state.parts[key];
      box.classList.toggle("has-values", on);
    });
  }

  // ── Preview ─────────────────────────────────────────────────────────

  // The game's own looks, roughly: the light defaults a game without a
  // theme has, and the same --cgl-* variables ChatGameLab reads.
  var BASE = [
    "*{box-sizing:border-box}",
    "html,body{margin:0;height:100%}",
    "body{font:14px/1.45 var(--cgl-font,system-ui,sans-serif);color:#1a1a2e;background:#e8e8ec}",
    "main{display:flex;flex-direction:column;height:100%;background:#e8e8ec}",
    ".statusbar{flex-shrink:0;display:flex;justify-content:center;gap:.5rem;padding:.5rem;background:#e2e2e8;border-bottom:1px solid rgba(0,0,0,.06)}",
    ".field{padding:.2rem .65rem;font-size:12px;border-radius:999px;background:rgba(255,255,255,.7);border:1px solid rgba(0,0,0,.1)}",
    ".scene-area{position:relative;flex:1;min-height:0;display:flex;flex-direction:column;background-color:var(--cgl-bg,transparent)}",
    ".scene-scroll{flex:1;min-height:0;overflow:auto;padding:.9rem}",
    ".feed{display:flex;flex-direction:column;gap:1rem;max-width:640px;margin:0 auto}",
    ".game-scene{display:flex;gap:.9rem;padding:1rem;background:#fff;border:1px solid #e2e8f0;border-radius:var(--cgl-radius,12px);box-shadow:0 4px 20px rgba(0,0,0,.08)}",
    ".scene-image{flex-shrink:0;width:92px;height:92px;padding:0;border:0;border-radius:8px;background:linear-gradient(135deg,#64748b,#cbd5e1)}",
    ".narrative{margin:0;color:var(--cgl-fg,#1a1a2e);font-family:var(--cgl-font,Georgia,serif)}",
    ".player-action{display:flex;justify-content:flex-end}",
    ".bubble{display:inline-flex;gap:.5rem;max-width:80%;padding:.6rem .9rem;font:500 13px var(--cgl-font,'Courier New',monospace);background:rgba(34,211,238,.1);color:#1a1a2e;border:1px solid var(--cgl-accent,rgba(0,0,0,.2));border-radius:var(--cgl-radius,8px);box-shadow:0 2px 8px rgba(0,0,0,.1)}",
    ".bubble::before{content:'>';font-weight:700;color:var(--cgl-accent,#22d3ee)}",
    ".divider{display:flex;align-items:center;gap:.75rem;font-size:11px;color:#475569}",
    ".divider::before,.divider::after{content:'';flex:1;height:1px;background:rgba(0,0,0,.1)}",
    ".system-message{padding:.5rem .75rem;font-size:12px;font-style:italic;text-align:center;background:#eef2f7;border:1px dashed #cbd5e1;border-radius:8px;color:#64748b}",
    ".dock{flex-shrink:0;display:flex;flex-direction:column;gap:.5rem;padding:0 .9rem .9rem;max-width:calc(640px + 1.8rem);width:100%;margin:0 auto}",
    ".typing{align-self:flex-start;margin:0;padding:.4rem .75rem;list-style:none;font-size:12px;background:rgba(255,255,255,.95);color:#1a1a2e;border:1px solid #475569;border-radius:8px}",
    ".inline-input{display:flex;align-items:center;gap:.6rem;height:3.6rem;padding:0 .9rem;background:rgba(255,255,255,.9);color:#1a1a2e;border:2px solid #475569;border-radius:var(--cgl-radius,12px);box-shadow:0 4px 16px rgba(0,0,0,.1)}",
    ".audio-button,.hold-button{flex-shrink:0;display:grid;place-items:center;padding:0;border-radius:50%;border:2px solid var(--cgl-accent,transparent);background:rgba(127,127,127,.16);color:inherit}",
    ".audio-button{width:2.5rem;height:2.5rem}.hold-button{width:2.1rem;height:2.1rem}",
    ".audio-button svg,.hold-button svg{width:55%;height:55%;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}",
    ".input-wrap{position:relative;flex:1;display:flex}",
    ".input-wrap input{flex:1;min-width:0;height:2.3rem;padding:0 2.5rem 0 .9rem;font:inherit;background:transparent;color:inherit;border:1px solid #94a3b8;border-radius:var(--cgl-radius,2rem);outline:none}",
    ".input-wrap input::placeholder{color:inherit;opacity:.6}",
    ".send{position:absolute;right:.35rem;top:50%;transform:translateY(-50%);display:grid;place-items:center;width:1.65rem;height:1.65rem;padding:0;border-radius:50%;background:#fff;color:#1a1a2e;border:1px solid var(--cgl-accent,#475569)}",
    ".send svg{width:12px;height:12px;fill:currentColor}",
    ".notice{flex:1;margin:0;text-align:center;font-size:13px}",
    ".launch-panel,.options-dialog{flex:1;display:flex;flex-direction:column;justify-content:center;gap:.8rem;max-width:30rem;width:100%;margin:0 auto;padding:1.25rem}",
    ".options-dialog h2{margin:0;font-size:1.1rem}",
    ".offer-card{margin:0;padding:.65rem .9rem;border:1px solid rgba(0,0,0,.15);border-radius:8px;background:#fff}",
    ".launch-action,.options-start{align-self:flex-start;font:inherit;font-weight:600;padding:.45rem 1.1rem;border-radius:999px;cursor:pointer;color:inherit;background:transparent;border:1px solid #475569}",
    ".options-start,.launch-action.primary{color:#fff;background:#475569;border:0}",
    // Which screen shows.
    "body:not(.start) .launch-panel,body:not(.start) .options-dialog,body:not(.start) .preparing,body:not(.start) .notice{display:none}",
    "body.start .statusbar,body.start .scene-scroll,body.start #thinking,body.start .input-wrap,body.start .audio-button,body.start .hold-button{display:none}",
    "body.start .scene-area{flex:0 0 auto}",
    "body.start main{overflow:auto}",
    // ChatGameLab's sizes: medium drops what a small frame has no room for, small keeps the controls.
    "@media (max-width:39.99rem),(max-height:29.99rem){.statusbar,.scene-image,.divider{display:none!important}}",
    "@media (max-width:15rem),(max-height:10rem){.scene-scroll,#thinking,.preparing{display:none!important}.dock{position:absolute;inset:0;padding:0;max-width:none}.inline-input{height:100%;margin:0}.input-wrap,.hold-button{display:none}main,.scene-area{background:transparent}}",
  ].join("\n");

  function esc(text) {
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  }

  var MIC = '<svg viewBox="0 0 24 24"><path d="M9 5a3 3 0 0 1 6 0v5a3 3 0 0 1-6 0z"/><path d="M5 10a7 7 0 0 0 14 0M8 21h8M12 17v4"/></svg>';

  var MOCK =
    "<main>" +
    '<div class="statusbar" data-part="status"><div class="field" data-part="status-field">' + esc(S.sampleField1) + '</div><div class="field" data-part="status-field">' + esc(S.sampleField2) + "</div></div>" +
    '<section class="launch-panel" data-part="launch"><p class="launch-text">' + esc(S.sampleLaunch) + '</p><div class="launch-actions"><button class="launch-action primary" type="button">' + esc(S.sampleRetry) + "</button></div></section>" +
    '<form class="options-dialog" data-part="options"><h2>' + esc(S.sampleOptions) + '</h2><div class="offer-card selected"><label><input type="radio" name="m" checked> ' + esc(S.sampleLive) + '</label></div><div class="offer-card"><label><input type="radio" name="m"> ' + esc(S.sampleRounds) + '</label></div><button class="options-start" type="button">' + esc(S.sampleStart) + "</button></form>" +
    '<div class="scene-area" data-part="scene"><div class="scene-scroll"><div class="feed" data-part="feed">' +
    '<article class="scene-card" data-part="message"><div class="game-scene"><button class="scene-image" data-part="picture" type="button" tabindex="-1"></button><p class="narrative">' + esc(S.sampleStory) + "</p></div></article>" +
    '<div class="player-action"><div class="bubble" data-part="player-message"><span>' + esc(S.samplePlayer) + "</span></div></div>" +
    '<div class="divider" data-part="divider">•</div>' +
    '<article class="scene-card" data-part="message"><div class="game-scene"><p class="narrative">' + esc(S.sampleStory) + "</p></div></article>" +
    '<div class="system-message" data-part="system-message">' + esc(S.sampleSystem) + "</div>" +
    "</div></div>" +
    '<div class="dock">' +
    '<ul class="typing preparing" data-part="preparing"><li>' + esc(S.samplePrepare) + "</li></ul>" +
    '<div id="thinking" class="typing">' + esc(S.sampleThink) + "</div>" +
    '<form class="inline-input" data-part="compose">' +
    '<p class="notice" data-part="notice">' + esc(S.sampleConnect) + "</p>" +
    '<button class="audio-button" data-part="talk" type="button" tabindex="-1">' + MIC + "</button>" +
    '<button class="hold-button" data-part="hold" type="button" tabindex="-1">' + MIC + "</button>" +
    '<div class="input-wrap"><input data-part="input" type="text" tabindex="-1" placeholder="' + esc(S.sampleInput) + '"><button class="send" data-part="send" type="button" tabindex="-1"><svg viewBox="0 0 24 24"><path d="M7 4v16l13-8z"/></svg></button></div>' +
    "</form></div></div></main>";

  var ready = false;

  function host() {
    return ready && frame.contentDocument ? frame.contentDocument.getElementById("host") : null;
  }

  /** The whole Custom CSS field, as the game gets it: without "<", as the settings keep it. */
  function preview() {
    var node = host();
    if (node) node.textContent = textarea.value.replace(/</g, "");
  }

  frame.addEventListener("load", function () {
    ready = true;
    preview();
    show(screen);
  });
  frame.srcdoc =
    '<!doctype html><html><head><meta charset="utf-8"><style>' + BASE + '</style><style id="host"></style></head>' +
    "<body data-embedded>" + MOCK + "</body></html>";

  // ── Toolbar ─────────────────────────────────────────────────────────

  var SIZES = { large: ["100%", "560px"], medium: ["360px", "460px"], small: ["220px", "80px"] };
  var screen = "game";

  function show(name) {
    screen = name;
    if (ready && frame.contentDocument) frame.contentDocument.body.classList.toggle("start", name === "start");
  }

  function buttons(items, active, onPick) {
    var bar = el("span", "cgl-se-switch");
    bar.setAttribute("role", "group");
    items.forEach(function (item) {
      var b = el("button", "button button-small", item[1]);
      b.type = "button";
      b.setAttribute("aria-pressed", String(item[0] === active));
      b.addEventListener("click", function () {
        bar.querySelectorAll("button").forEach(function (x) { x.setAttribute("aria-pressed", "false"); });
        b.setAttribute("aria-pressed", "true");
        onPick(item[0]);
      });
      bar.append(b);
    });
    return bar;
  }

  function size(name) {
    frame.style.width = SIZES[name][0];
    frame.style.height = SIZES[name][1];
  }

  toolbar.append(
    buttons([["game", S.game], ["start", S.startScreen]], "game", show),
    buttons([["large", S.large], ["medium", S.medium], ["small", S.small]], "large", size)
  );
  size("large");
  document.getElementById("cgl-se-note").textContent = S.previewNote;

  // Hand-written CSS shows in the preview as it is typed.
  textarea.addEventListener("input", preview);

  render();
})();
