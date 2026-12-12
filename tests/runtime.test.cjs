const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const vm=require('node:vm');
const path=require('node:path');
const root=path.resolve(__dirname,'..');
const source=fs.readFileSync(path.join(root,'assets/js/weshareai-runtime.js'),'utf8');
function runtime(config={}){
 const events=[],ga=[];
 const c={URL,console,e_mailit_config:config,CustomEvent:class{constructor(type,o){this.type=type;this.detail=o.detail;}},document:{location:{href:'https://publisher.example/article/'},dispatchEvent:e=>events.push(e)},gtag:(...x)=>ga.push(x)};
 c.window=c;
 vm.runInNewContext(source.replace(/e_mailit\.go\(\);\s*e_mailit\.__weshareai/, 'e_mailit.__weshareai'),c);
 return {c,api:c.e_mailit,events,ga};
}
test('bundled runtime uses latest menu and keeps no hosted loaders',()=>{
 for(const s of ['ws-search-slot','bindChromeHandlers','aria-modal','ws-share-again','footer-inner'])assert.ok(source.includes(s),s);
 for(const s of ['sip-browser-protocol','weshare-signal-layer','partners.js','initGA','ajax.googleapis.com','UA-6640442-5'])assert.equal(source.includes(s),false,s);
 assert.match(source,/window\.jQuery/);
 assert.equal(runtime().api.__weshareai,'15.1.0');
});
test('share events preserve the local counter contract and minimise query/fragment',()=>{
 const {api,events,ga}=runtime();api.gaSendEvent('E-MAILiT Share','ChatGPT',encodeURIComponent('https://publisher.example/a/?token=secret&p=12#private'));
 assert.equal(events.length,1);assert.equal(events[0].type,'weshareai:event');assert.equal(events[0].detail.url,'https://publisher.example/a/?p=12');assert.equal(events[0].detail.service,'ChatGPT');assert.equal(ga.length,0);
});
test('publisher GA forwarding requires explicit valid configuration',()=>{
 const {c,api,ga}=runtime();c.weshareai_runtime_config={ga4:{enabled:true,id:'G-ABCD1234'}};api.gaSendEvent('E-MAILiT Share','Gemini',encodeURIComponent('https://publisher.example/a/'));assert.equal(ga.length,1);assert.equal(ga[0][2].send_to,'G-ABCD1234');
});
test('message and CTA modes retain suppression and HTTPS destination guards',()=>{
 const {api}=runtime({thanks_message:''});assert.equal(api.shouldSuppressAfterShareDialog(),true);
 api.config.cta={message:'Read more',label:'Next',url:'https://publisher.example/next'};assert.equal(api.hasCta(),true);assert.equal(api.shouldSuppressAfterShareDialog(),false);
 for(const url of ['javascript:alert(1)','http://publisher.example','https://user:pass@publisher.example']){api.config.cta.url=url;assert.equal(api.hasCta(),false);}
 assert.equal(api.willRenderPublisherAdIframe(),false);assert.equal(api.config.ad_url,'');
});
test('active destinations resolve and all five AI destinations remain available',()=>{
 const {api}=runtime();for(const id of api.services.split(','))assert.ok(api.services_links[id]||['Facebook_Like','Like_and_Share','Zalo'].includes(id),id);
 for(const id of ['ChatGPT','Claude','Perplexity','Gemini','Grok'])assert.ok(api.services_links[id].desktop.includes('{URL}'));
 assert.ok(api.services_links.Gemini.desktop.includes('udm=50'));
});
test('duplicate inclusion cannot replace an existing runtime',()=>{
 const c={window:{e_mailit:{go(){}}}};vm.runInNewContext(source,c);assert.equal(c.window.__WESHAREAI_DUPLICATE_RUNTIME__,true);
});
test('menu CSS is scoped and contains preserved CTA styles',()=>{
 const css=fs.readFileSync(path.join(root,'assets/css/weshareai-runtime.css'),'utf8');assert.ok(css.includes('#ws-search-slot'));assert.ok(css.includes('.weshareai-cta-button'));assert.equal(/url\(\/\//.test(css),false);
});
