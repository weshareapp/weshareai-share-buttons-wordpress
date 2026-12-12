/* GPL-2.0-or-later. Rebuild the WordPress derivative from pinned source snapshots. */
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const read = p => fs.readFileSync(path.join(root,p),'utf8');
let src = read('runtime-src/button.js');
const old = read('runtime-src/wordpress-15.0.0.js');
function section(s,a,b){const x=s.indexOf(a),y=s.indexOf(b,x+a.length);if(x<0||y<0)throw Error('Missing source boundary: '+a);return s.slice(x,y);}
function swap(a,b,text){const value=section(src,a,b);src=src.replace(value,text);}
// Keep the WordPress jQuery bootstrap. Menu style is independently bundled below.
swap('e_mailit.go = function () {','// WeShare AI Language Translation Patch',section(old,'e_mailit.go = function () {','// WeShare AI Language Translation Patch'));
// Retain the local measurement event contract, URL minimisation and publisher GA adapter.
swap('e_mailit.gaSendEvent = function','e_mailit.config.process();',section(old,'e_mailit.gaSendEvent = function','e_mailit.config.process();'));
swap('e_mailit.willRenderPublisherAdIframe = function','e_mailit.getThanksMessageForInit = function',section(old,'e_mailit.willRenderPublisherAdIframe = function','e_mailit.getThanksMessageForInit = function'));
src=src.replace(/\bweshareTranslate\(/g,'e_mailit.translate(');
src=src.replace('.visible{display:block!important}', '#e-mailit_menu_bgr.visible,#e-mailit_mobileToolBox.visible{display:block!important}#e-mailit_menu.visible{display:flex!important;flex-direction:column}');
const copyAnchor='      emailit_jQ("#e-mailit_menu").append(\n        \'<div class="tab" id="copy-tab">';
if(!src.includes(copyAnchor))throw Error('CTA insertion anchor changed');
src=src.replace(copyAnchor,'      e_mailit.buildCta();\n'+copyAnchor);
// WordPress message/CTA modes have no publisher ad iframe or fallback promotion.
src=src.replace('var hasMedia = publisher || (!responsive && !e_mailit.config.display_ads);','var hasMedia = false;');
swap('  ensureAfterShareAd: function () {','  open: function', '  ensureAfterShareAd: function () {},\n');
const googleStart=src.indexOf('      case "Google_Plus":');
const googleEnd=src.indexOf('      case "LinkedIn":',googleStart);
if(googleStart<0||googleEnd<0)throw Error('Legacy native service boundary changed');
src=src.slice(0,googleStart)+'      case "Google_Plus":\n        button.object = emailit_jQ("<span class=\\"e_mailit_removed_service\\"></span>");\n        break;\n'+src.slice(googleEnd);
// No hosted partner, Signal Layer or SIP loaders in the bundled WordPress runtime.
const signal=src.indexOf('__WESHARE_SIGNAL_LAYER_LOADER_STARTED__');
if(signal<0)throw Error('Expected hosted loader boundary');
src=src.slice(0,src.lastIndexOf('(function (root)',signal));
src=src.slice(src.indexOf('var e_mailit ='));
src=src.replace('ad_url: "//www.weshareapp.io/def_net_ad?url="','ad_url: ""').replace('thanks_message: "Thanks for sharing!"','thanks_message: ""').replace('emailit_branding: true','emailit_branding: false');
const header=old.slice(0,old.indexOf('if (!(typeof window')).replace(/WeShareAI plugin runtime 15\.0\.0[\s\S]*?\* Changes are listed in runtime-src\/RUNTIME_PROVENANCE.json\./,'WeShareAI plugin runtime 15.1.0; derived from hosted runtime 39a0cf8628363e12d13a6a54babec7ead34d01d7.\n * Reproducible adaptation and hashes: runtime-src/RUNTIME_PROVENANCE.json.');
src=header+'if (!(typeof window !== "undefined" && window.e_mailit && typeof window.e_mailit.go === "function")) {\n'+src+'e_mailit.go();\ne_mailit.__weshareai = "15.1.0";\n} else if (typeof window !== "undefined") {\n  window.__WESHAREAI_DUPLICATE_RUNTIME__ = true;\n}\n';
for(const forbidden of ['initGA','partners.js','sip-browser-protocol','weshare-signal-layer','G-W9JDD84Q8B','UA-6640442-5','ajax.googleapis.com']){if(src.includes(forbidden))throw Error('Hosted behavior leaked: '+forbidden);}
const css=read('runtime-src/button.css');
const marker='/* Shared website design language.';
if(!css.includes(marker))throw Error('Missing scoped menu CSS');
const cta=Array.from(old.matchAll(/\.weshareai-cta[^}]*}/g),m=>m[0]).join('\n');
fs.writeFileSync(path.join(root,'assets/js/weshareai-runtime.js'),src);
fs.writeFileSync(path.join(root,'assets/css/weshareai-runtime.css'),'/* Copyright 2026 WeShareAI. GPL-2.0-or-later. Scoped menu styles from runtime 39a0cf86. */\n'+css.slice(css.indexOf(marker))+'\n'+cta+'\n#e-mailit_menu a#close_menu{text-decoration:none}#e-mailit_menu .weshareai-cta{max-width:none;margin:0;text-align:left}#e-mailit_menu .weshareai-cta-message{color:#14213b;font-size:18px}#e-mailit_menu .weshareai-cta-button{background:#365899;color:#fff!important;border-radius:8px}\n');
console.log('Rebuilt WordPress runtime 15.1.0.');
