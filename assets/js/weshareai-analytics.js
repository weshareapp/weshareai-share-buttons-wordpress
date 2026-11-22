/* Copyright 2026 WeShareAI. GPLv2 or later.
 * WeShareAI GA4 share-event adapter.
 * Does not modify the site's Google consent state, opt-out flags or cookie-banner behaviour.
 */
(function (w, d) {
  'use strict';
  if (w.__weshareaiAnalyticsLoaded) return;
  w.__weshareaiAnalyticsLoaded = true;
  function safeUrl(raw) {
    try {
      if (!raw) return '';
      var u = new URL(String(raw), w.location.href);
      return u.protocol === 'https:' || u.protocol === 'http:' ? u.origin + '/' : '';
    } catch (e) { return ''; }
  }
  d.addEventListener('weshareai:event', function (e) {
    var v = e.detail || {};
    if (v.category !== 'E-MAILiT Share' || v.service === 'Google+' || typeof w.gtag !== 'function') return;
    var service = String(v.service || '').toLowerCase();
    if (!/^[a-z0-9_+ -]{1,60}$/.test(service)) return;
    var common = {send_to: 'G-W9JDD84Q8B', service: service, url: safeUrl(v.url), site_host: w.location.hostname};
    w.gtag('event', 'emailit._trackSocial', Object.assign({}, common, {type: 'share'}));
    w.gtag('event', 'emailit._trackEvent', Object.assign({}, common, {category: 'E-MAILiT Share'}));
    w.gtag('event', 'weshare_share', Object.assign({}, common, {ai_activated: ['chatgpt', 'claude', 'perplexity', 'gemini', 'grok'].indexOf(service) !== -1}));
  });
})(window, document);
