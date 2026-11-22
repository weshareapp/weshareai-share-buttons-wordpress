/*
 * WeShareAI local click counter. Loaded only when the publisher has switched on local counting and
 * no site policy hook denies it. It listens to the share events the bundled runtime already emits and posts small,
 * batched, de-duplicated click counts to THIS site's own REST endpoint. It sends nothing to any other host and keeps
 * no persistent identifier: each click gets a random one-time event id that only lets the server ignore a repeated delivery.
 */
(function () {
  "use strict";
  var cfg = window.weshareai_measure;
  if (!cfg || typeof cfg.endpoint !== "string" || cfg.endpoint.indexOf(location.origin) !== 0) return;

  var MAX_QUEUE = 20, MAX_BATCH = 10, FLUSH_MS = 1500, RETRY_MS = [2000, 8000], MAX_HOLD_MS = 65000;
  var queue = [], timer = null, inflight = false, stopped = false, holdUntil = 0;
  var ctx = { placement: "", post: null, at: 0 };
  var byName = null;

  function rid() {
    var a = "";
    try {
      var b = new Uint8Array(12);
      (window.crypto || window.msCrypto).getRandomValues(b);
      for (var i = 0; i < b.length; i++) a += ("0" + b[i].toString(16)).slice(-2);
      return a;
    } catch (e) {}
    for (var j = 0; j < 24; j++) a += Math.floor(Math.random() * 16).toString(16);
    return a;
  }

  function closest(el, sel) {
    while (el && el.nodeType === 1) {
      if ((el.matches || el.msMatchesSelector).call(el, sel)) return el;
      el = el.parentNode;
    }
    return null;
  }

  function postOf(el) {
    var box = closest(el, "[data-weshareai-post]");
    if (box) {
      var v = parseInt(box.getAttribute("data-weshareai-post"), 10);
      if (v >= 0) return v;
    }
    return typeof cfg.post === "number" ? cfg.post : 0;
  }

  function placementOf(el) {
    if (closest(el, "#e-mailit_menu")) return "menu";
    if (closest(el, "#e-mailit_mobileToolBox")) return "mobile";
    var box = closest(el, ".e-mailit_toolbox");
    if (box) {
      if (/(^|\s)(left|right)(\s|$)/.test(box.className)) return "floating";
      if (closest(box, ".e-mailit_top_toolbox")) return "content_top";
      if (closest(box, ".e-mailit_bottom_toolbox")) return "content_bottom";
      return "manual";
    }
    return "";
  }

  document.addEventListener("click", function (ev) {
    var p = placementOf(ev.target);
    if (!p) return;
    ctx.placement = p;
    ctx.at = Date.now();
    if (p !== "menu") ctx.post = postOf(ev.target);
  }, true);

  function destinationId(name) {
    var n = String(name || "");
    if (n === "Copy URL") return "Copy_Link";
    var links = window.e_mailit && window.e_mailit.services_links;
    if (links) {
      if (Object.prototype.hasOwnProperty.call(links, n)) return n;
      if (!byName) {
        byName = {};
        for (var k in links) {
          if (Object.prototype.hasOwnProperty.call(links, k) && links[k] && links[k].name) byName[links[k].name] = k;
        }
      }
      if (byName[n]) return byName[n];
    }
    return n.replace(/[^A-Za-z0-9_]+/g, "_").slice(0, 40);
  }

  document.addEventListener("weshareai:event", function (ev) {
    var d = ev && ev.detail;
    if (!d || d.category !== "E-MAILiT Share") return;
    if (!ctx.placement || Date.now() - ctx.at > 5000) return;
    var dest = destinationId(d.service);
    if (!dest || dest === "EMAILiT") return;
    var post = ctx.post === null ? (typeof cfg.post === "number" ? cfg.post : 0) : ctx.post;
    enqueue({ id: rid(), post: post, dest: dest, place: ctx.placement });
  });

  function enqueue(item) {
    if (stopped) return;
    queue.push({ item: item, attempts: 0 });
    if (queue.length > MAX_QUEUE) queue.shift();
    schedule(FLUSH_MS);
  }

  function schedule(ms) {
    if (timer) clearTimeout(timer);
    timer = setTimeout(flush, Math.max(ms, holdUntil - Date.now()));
  }

  function bodyOf(batch) {
    return JSON.stringify({ events: batch.map(function (b) { return b.item; }) });
  }

  // Fetch with keepalive. cb(status, retryAfterSeconds); status 0 means "no usable response" (offline, blocked, exception).
  function postFetch(batch, cb) {
    if (typeof window.fetch !== "function") {
      cb(0, 0);
      return;
    }
    var p;
    try {
      p = window.fetch(cfg.endpoint, {
        method: "POST",
        body: bodyOf(batch),
        keepalive: true,
        credentials: "omit",
        headers: { "Content-Type": "text/plain;charset=UTF-8" }
      });
    } catch (e) {
      cb(0, 0);
      return;
    }
    p.then(function (r) {
      var ra = 0;
      try { ra = parseInt(r.headers.get("Retry-After"), 10) || 0; } catch (e) {}
      cb(r.status, ra);
    }, function () { cb(0, 0); });
  }

  // Outcome of one delivery attempt. A batch is dropped only when it was delivered, when the collector says it is off or
  // refuses the data (4xx), or after RETRY_MS.length retries. Everything else goes back into the bounded in-memory queue.
  // The same event ids are re-sent, so a delivery whose response was lost is absorbed by the server's duplicate check.
  function settle(batch, status, retryAfter) {
    if (status >= 200 && status < 300) return;
    if (status === 403) {
      stopped = true;
      return;
    }
    if (status >= 400 && status < 500 && status !== 408 && status !== 429) return;
    var retry = [];
    batch.forEach(function (b) {
      b.attempts++;
      if (b.attempts <= RETRY_MS.length) retry.push(b);
    });
    if (!retry.length) return;
    queue = retry.concat(queue).slice(-MAX_QUEUE);
    var delay = RETRY_MS[Math.min(retry[0].attempts, RETRY_MS.length) - 1];
    if (status === 429) {
      delay = Math.min(Math.max(retryAfter * 1000, 1000), MAX_HOLD_MS);
      holdUntil = Date.now() + delay;
    }
    schedule(delay);
  }

  function flush() {
    timer = null;
    if (inflight || stopped || !queue.length) return;
    var batch = queue.splice(0, MAX_BATCH);
    inflight = true;
    postFetch(batch, function (status, retryAfter) {
      inflight = false;
      settle(batch, status, retryAfter);
      if (queue.length && !timer) schedule(FLUSH_MS);
    });
  }

  // Best effort when the page is hidden or being left. sendBeacon() returning true only means the browser accepted the
  // request; a false return or an exception falls back to a keepalive fetch, and if that is not possible either the batch
  // stays in the queue for the next visibility change or flush. Delivery on browser exit is not guaranteed: a batch that is
  // still queued when the page is closed, or a request the browser accepted but could not send, is lost.
  function beaconAll() {
    if (!queue.length || stopped) return;
    if (Date.now() < holdUntil) return; // the collector asked for a pause (HTTP 429): honour it even when the page is hidden
    if (timer) {
      clearTimeout(timer);
      timer = null;
    }
    var batches = [];
    while (queue.length) batches.push(queue.splice(0, MAX_BATCH));
    batches.forEach(function (batch) {
      var accepted = false;
      if (navigator.sendBeacon) {
        try {
          accepted = navigator.sendBeacon(cfg.endpoint, new Blob([bodyOf(batch)], { type: "text/plain;charset=UTF-8" })) === true;
        } catch (e) {
          accepted = false;
        }
      }
      if (accepted) return;
      postFetch(batch, function (status, retryAfter) { settle(batch, status, retryAfter); });
    });
  }

  function resume() {
    if (queue.length && !stopped && !inflight) schedule(FLUSH_MS);
  }

  document.addEventListener("visibilitychange", function () {
    if (document.visibilityState === "hidden") beaconAll();
    else resume();
  });
  window.addEventListener("pagehide", beaconAll);
  window.addEventListener("pageshow", resume);
})();
