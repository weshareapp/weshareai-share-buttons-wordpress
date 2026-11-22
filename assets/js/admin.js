(function () {
  "use strict";

  document.querySelectorAll(".weshareai-picker").forEach(function (root) {
    var hidden = root.querySelector(".weshareai-picker-value");
    var list = root.querySelector(".weshareai-picker-selected");
    var boxes = root.querySelectorAll('input[type="checkbox"]');
    var meta = {};
    try { meta = JSON.parse(root.getAttribute("data-meta") || "{}"); } catch (e) {}
    var order = hidden.value ? hidden.value.split(",").filter(Boolean) : [];

    function info(id) {
      return meta[id] || { name: id.replace(/_/g, " "), status: "unsupported" };
    }

    function el(tag, cls, text) {
      var n = document.createElement(tag);
      if (cls) n.className = cls;
      if (text) n.textContent = text;
      return n;
    }

    function sync() {
      hidden.value = order.join(",");
      list.textContent = "";
      order.forEach(function (id) {
        var m = info(id);
        if (m.status === "generic_ai") return;
        var li = el("li");
        li.setAttribute("data-id", id);
        li.setAttribute("data-status", m.status);
        var icon = el("span", "weshareai-ico " + (m.status === "unsupported" ? "weshareai-ico-none" : "weshareai-ico-" + id.replace(/[^A-Za-z0-9_]/g, "")));
        icon.setAttribute("aria-hidden", "true");
        li.appendChild(icon);
        li.appendChild(document.createTextNode(" "));
        li.appendChild(el("span", "weshareai-name", m.name));
        if (m.status === "unsupported") {
          li.appendChild(document.createTextNode(" "));
          li.appendChild(el("span", "weshareai-flag", "Not supported by this version \u2014 kept until you remove it"));
        }
        li.appendChild(document.createTextNode(" "));
        [["\u2191", -1, "Move up"], ["\u2193", 1, "Move down"]].forEach(function (def) {
          var btn = el("button", "button-link weshareai-move", def[0]);
          btn.type = "button";
          btn.setAttribute("aria-label", def[2] + " " + m.name);
          btn.addEventListener("click", function () {
            var shown = order.filter(function (x) { return info(x).status !== "generic_ai"; });
            var vi = shown.indexOf(id);
            var vj = vi + def[1];
            if (vi < 0 || vj < 0 || vj >= shown.length) return;
            var at = order.indexOf(shown[vi]);
            var to = order.indexOf(shown[vj]);
            var tmp = order[to];
            order[to] = order[at];
            order[at] = tmp;
            sync();
          });
          li.appendChild(btn);
        });
        var rm = el("button", "button-link weshareai-remove", "Remove");
        rm.type = "button";
        rm.setAttribute("aria-label", "Remove " + m.name);
        rm.addEventListener("click", function () {
          var at = order.indexOf(id);
          if (at > -1) order.splice(at, 1);
          boxes.forEach(function (box) { if (box.value === id) box.checked = false; });
          sync();
        });
        li.appendChild(rm);
        list.appendChild(li);
      });
    }

    boxes.forEach(function (box) {
      box.addEventListener("change", function () {
        var at = order.indexOf(box.value);
        if (box.checked && at === -1) order.push(box.value);
        if (!box.checked && at !== -1) order.splice(at, 1);
        sync();
      });
    });
    root.addEventListener("weshareai:set-services", function (ev) {
      var ids = (ev.detail && ev.detail.ids) || [];
      order = ids.slice();
      boxes.forEach(function (box) { box.checked = order.indexOf(box.value) !== -1; });
      sync();
    });
    sync();
  });

  var form = document.getElementById("weshareai-form-buttons");
  if (form) {
    var style = form.querySelector("[data-weshareai-style]");
    var size = form.querySelector("[data-weshareai-size]");
    var bar = form.querySelector('select[name$="[floating_bar]"]');
    var notes = form.querySelectorAll("[data-weshareai-note]");
    var legacyNote = form.querySelector("[data-weshareai-legacy]");
    var refresh = function () {
      var s = style ? style.value : "";
      if (legacyNote) legacyNote.hidden = s !== legacyNote.getAttribute("data-weshareai-legacy");
      var on = bar && bar.value !== "disabled";
      notes.forEach(function (n) {
        var key = n.getAttribute("data-weshareai-note");
        if (key === "large-size") n.hidden = s !== "large";
        else if (key.indexOf("floating-diff-") === 0) n.hidden = !(on && s === key.slice(14));
        else if (key.indexOf("floating-") === 0) n.hidden = !(on && s === key.slice(9));
      });
    };
    [style, size, bar].forEach(function (c) { if (c) c.addEventListener("change", refresh); });
    refresh();
  }

  // ---- after-share dialog: one enable control, Thank-you vs Message with a button, local preview, inline validation
  var as = document.getElementById("weshareai-aftershare");
  if (form && as) {
    var modeInput = document.getElementById("weshareai-as-mode");
    var enable = document.getElementById("weshareai-as-enable");
    var options = document.getElementById("weshareai-as-options");
    var kinds = as.querySelectorAll('input[name="weshareai_as_kind"]');
    var panels = as.querySelectorAll("[data-as-panel]");
    var thanks = document.getElementById("weshareai-as-thanks");
    var summary = document.getElementById("weshareai-as-summary");
    var pvMessage = as.querySelector('[data-pv="message"]');
    var pvButton = as.querySelector('[data-pv="button"]');
    var pvNote = as.querySelector('[data-pv="note"]');
    var cta = {};
    ["message", "label", "url"].forEach(function (k) {
      cta[k] = { input: as.querySelector('[data-as-field="' + k + '"]'), error: as.querySelector('[data-error-for="' + k + '"]'), touched: false };
    });
    var MESSAGES = {
      message: "Enter the message visitors will see.",
      label: "Enter the button text.",
      urlEmpty: "Enter the page the button opens.",
      urlBad: "Use a full https:// address, for example https://example.com/offer (no username or password)."
    };
    function kind() { var c = as.querySelector('input[name="weshareai_as_kind"]:checked'); return c ? c.value : "thanks"; }
    function mode() { return enable.checked ? kind() : "disabled"; }
    function validUrl(v) {
      v = v.trim();
      if (!v || v.length > 500 || /[\s\u0000-\u001f\\]/.test(v) || !/^https:\/\//i.test(v)) return false;
      try {
        var u = new URL(v);
        return u.protocol === "https:" && !u.username && !u.password && u.hostname.indexOf(".") > -1;
      } catch (e) { return false; }
    }
    function problem(k) {
      var v = cta[k].input.value.trim();
      if (k === "url") return v === "" ? MESSAGES.urlEmpty : (validUrl(v) ? "" : MESSAGES.urlBad);
      return v === "" ? MESSAGES[k] : "";
    }
    function showErrors(all) {
      var bad = [];
      Object.keys(cta).forEach(function (k) {
        var msg = problem(k);
        var show = msg !== "" && (all || cta[k].touched);
        cta[k].error.hidden = !show;
        cta[k].error.textContent = show ? msg : "";
        cta[k].input.setAttribute("aria-invalid", show ? "true" : "false");
        if (msg !== "") bad.push(k);
      });
      return bad;
    }
    function render() {
      var m = mode();
      modeInput.value = m;
      options.hidden = m === "disabled";
      panels.forEach(function (p) { p.hidden = p.getAttribute("data-as-panel") !== kind(); });
      if (m === "cta") {
        var msg = cta.message.input.value.trim(), label = cta.label.input.value.trim();
        pvMessage.textContent = msg || "Your message appears here.";
        pvMessage.className = "weshareai-as-pv-message" + (msg ? "" : " weshareai-as-empty");
        pvButton.hidden = false;
        pvButton.textContent = label || "Button text";
        pvNote.textContent = validUrl(cta.url.input.value) ? "Preview only. The real button opens your page in a new tab; this one does nothing." : "Preview only. Add a valid https destination for the button.";
        showErrors(false);
      } else if (m === "thanks") {
        var t = thanks.value.trim();
        pvMessage.textContent = t || "Thank you for sharing!";
        pvMessage.className = "weshareai-as-pv-message";
        pvButton.hidden = true;
        pvNote.textContent = "Preview only. This is the message visitors see after clicking a share button.";
      }
    }
    enable.addEventListener("change", render);
    kinds.forEach(function (r) { r.addEventListener("change", render); });
    thanks.addEventListener("input", render);
    Object.keys(cta).forEach(function (k) {
      cta[k].input.addEventListener("input", function () { cta[k].touched = true; summary.hidden = true; render(); });
      cta[k].input.addEventListener("blur", function () { cta[k].touched = true; showErrors(false); });
    });
    form.addEventListener("submit", function (ev) {
      if (mode() !== "cta") return;
      var bad = showErrors(true);
      if (bad.length) {
        ev.preventDefault();
        summary.hidden = false;
        cta[bad[0]].input.focus();
      }
    });
    render();
  }

  // ---- Restore button defaults: stages the defaults in the form; nothing is saved until "Save settings"
  var restore = document.getElementById("weshareai-restore-defaults");
  if (form && restore) {
    var defaults = {};
    try { defaults = JSON.parse(form.getAttribute("data-defaults") || "{}"); } catch (e) {}
    var staged = document.getElementById("weshareai-staged-notice");
    function fire(node) { node.dispatchEvent(new Event("change", { bubbles: true })); node.dispatchEvent(new Event("input", { bubbles: true })); }
    function setField(key, value) {
      var nodes = form.querySelectorAll('[name="emailit_options[' + key + ']"]');
      nodes.forEach(function (n) {
        if (n.type === "hidden") return;
        if (n.type === "checkbox") n.checked = value === "true";
        else n.value = value;
        fire(n);
      });
    }
    restore.addEventListener("click", function () {
      if (!window.confirm(restore.getAttribute("data-confirm") || "Put the default button settings into this form?")) return;
      var legacy = defaults.legacy || {};
      Object.keys(legacy).forEach(function (k) {
        if (k === "default_buttons") {
          var picker = form.querySelector(".weshareai-picker");
          if (picker) picker.dispatchEvent(new CustomEvent("weshareai:set-services", { detail: { ids: legacy[k].split(",").filter(Boolean) } }));
        } else {
          setField(k, legacy[k]);
        }
      });
      var after = defaults.after_share || {};
      var cta = after.cta || {};
      ["message", "label", "url"].forEach(function (k) {
        var input = form.querySelector('[data-as-field="' + k + '"]');
        if (input) { input.value = cta[k] || ""; input.dispatchEvent(new Event("input", { bubbles: true })); }
      });
      var enableBox = document.getElementById("weshareai-as-enable");
      if (enableBox) { enableBox.checked = (after.mode || "disabled") !== "disabled"; fire(enableBox); }
      var thanksRadio = form.querySelector('input[name="weshareai_as_kind"][value="thanks"]');
      if (thanksRadio) { thanksRadio.checked = true; fire(thanksRadio); }
      if (staged) { staged.hidden = false; staged.scrollIntoView({ block: "nearest" }); }
    });
    form.addEventListener("submit", function () { if (staged) staged.hidden = true; });
  }
})();
