=== WeShareAI Share Buttons ===
Contributors: e-mailit
Tags: share buttons, social sharing, AI sharing, ChatGPT, statistics
Requires at least: 5.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 15.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Social and AI share buttons (ChatGPT, Claude, Perplexity, Gemini, and Grok) with built-in local click statistics and CTAs. Self-hosted and fast.

== Description ==

**Give your content more ways to travel — across social networks, messaging apps, and AI assistants.**

Modern readers don't just share links on social feeds; they send them to **ChatGPT, Claude, Perplexity, Gemini, and Grok** to summarize, explore, and discuss. WeShareAI brings classic social sharing and next-generation AI share buttons together in one lightweight, self-hosted WordPress plugin.

* **100% Self-Hosted & Fast:** All sharing code runs directly from your WordPress site — no heavy external scripts or third-party account required.
* **AI + Social in One Bar:** Combine Facebook, X, LinkedIn, WhatsApp, Telegram, and Email with one-click AI assistant buttons.
* **Built-In Local Click Statistics:** See which articles, platforms, and placements get the most clicks right inside WordPress — stored in your own database, with no external analytics account needed.
* **Turn Shares Into Action:** Display a custom thank-you message or Call-to-Action (CTA) button right after a reader clicks share to drive newsletter signups or related reads.

Formerly E-MAILiT, WeShareAI builds on sharing tools trusted by publishers since 2008, re-engineered from the ground up for speed, privacy, and total publisher control.

= Fast, Self-Hosted & Reliable =

Unlike cloud-dependent share tools, WeShareAI’s core runtime is bundled directly inside the plugin and served from your own WordPress installation. Your buttons, local click reports, and after-share messages stay fast and resilient without relying on external builder accounts. Standard social and AI buttons, local statistics and after-share messages keep working even if WeShareAI’s servers are unavailable. Individual sharing destinations still depend on their respective services; a few use pages hosted by WeShareAI.

= Social Sharing Meets AI Discovery =

Let visitors share your content wherever conversations happen:

* **AI Assistants:** ChatGPT, Claude, Perplexity, Gemini, and Grok.
* **Social & Messaging:** Facebook, X, LinkedIn, Pinterest, WhatsApp, Messenger, Telegram, Viber, SMS, Email, and dozens more.

Pick, reorder, and customize your exact mix of services directly from your WordPress dashboard. AI buttons pass your page URL directly to the visitor's chosen assistant.

= Customizable Layouts That Match Your Brand =

* **Flexible Placements:** Display buttons above or below content, as a sticky floating sidebar, a mobile-optimized bottom bar, via sidebar widget, or anywhere using the `{e-mailit}` shortcode token.
* **Tailored Design:** Choose between Circle, Square, or Wide styles, adjust icon sizes, toggle rounded corners, or exclude specific posts with one click.
* **Seamless Upgrades:** Upgrading from an earlier E-MAILiT or WeShareAI version preserves all your existing settings automatically (with built-in backup and one-click rollback). Saved services no longer supported by this version are flagged so you can review them; they are not silently deleted.

= Built-In Local Click Statistics =

Want to know what resonates with your audience without setting up complex analytics? Enable **Local sharing statistics** with one click to unlock clean, read-only reports inside WordPress:

* **7-day & 30-day trends** with automatic period-over-period comparisons when enough history exists.
* **AI vs. Social breakdown** to see how readers share your content.
* **Top-performing posts, destinations, and button placements.**

*(Local counting is off by default on new installs and upgrades unless previously enabled in an earlier 15.x build, and records aggregate button-click counts in UTC days in your WordPress database. No historical traffic is reconstructed. See the full data and privacy disclosure below.)*

= Convert Readers With Post-Share Calls to Action =

Don't let a share be the end of the visit. Show a customizable thank-you note or a targeted **Call to Action** (custom message, button label, and HTTPS link) immediately after a share click — ideal for promoting your newsletter, top guides, or special offers.

= Optional Google Analytics 4 Integration =

Already running Google Analytics 4 on your site? Connect WeShareAI to your own GA4 Measurement ID to send share-click events straight to your existing `gtag()` setup. This integration is **off by default**, completely separate from local statistics, and never grants WeShareAI access to your GA4 account. The plugin does not load Google Analytics for your own property.

The sharing runtime is bundled with the plugin and no longer loads the legacy remote E-MAILiT runtime. Clear old page caches after upgrading so visitors receive the new version.

= Service Analytics (Google Analytics 4) =

WeShareAI uses Google Analytics 4 to measure aggregated button usage and improve the plugin experience. We do not collect personally identifiable visitor data on your site, and we never sell data to third-party vendors. Google signals and ad personalization signals are disabled (`allow_google_signals: false`, `allow_ad_personalization_signals: false`), and events are isolated in a dedicated `weshareai_only` destination group so they do not interfere with your site's own Google Analytics setup.

External service: https://analytics.google.com/ ; Google privacy policy: https://policies.google.com/privacy ; Google Analytics terms: https://marketingplatform.google.com/about/analytics/terms/us/ .

= Local statistics: activation, data and controls =

* Off by default. A publisher can switch them on in the WeShareAI settings after reading the disclosure there.
* **Local counting does not check visitor consent.** Switching counting on is the publisher's decision. It is not visitor consent and it is not a legal assessment, and the plugin makes no claim that counting is exempt from any consent or notice rule. If your site needs visitor consent or another legal basis for this kind of counting, arrange it yourself, for example with your own consent tool and the `weshareai_measurement_allowed` filter.
* When on, each click on a share button sends a small record (post, destination, placement and a random one-time event id) to your own site's WordPress REST endpoint. The plugin stores no visitor ID, IP address, cookie or form content. Your web server, CDN or other plugins may still log the requests.
* Retention: daily totals are kept 400 days and one-time event ids 2 days. A daily cleanup removes older rows. It runs through WordPress scheduled tasks (WP-Cron); if scheduled tasks do not run on your site, older data stays longer.
* Switching counting off stops the site from accepting and storing new click events and keeps the totals already stored. Pages that are cached or already open in a browser may keep sending requests, which the site rejects. Deactivating keeps the data; deleting the plugin from the Plugins screen removes it. This version has no reset or export button.
* After you change the counting setting, purge your page cache and CDN so visitors receive pages that match.

== Installation ==

= Install from WordPress.org =

1. In your WordPress dashboard, open **Plugins > Add New Plugin**.
2. Search for **WeShareAI** and check that the plugin is the E-MAILiT / WeShareAI listing (slug `e-mailit`).
3. Click **Install Now**, then **Activate**.
4. Open **WeShareAI** in the main dashboard menu. Choose your buttons, destinations and placements, then click **Save settings**.
5. Clear your page cache and CDN cache, if used, and check an article while logged out.

= Install a ZIP =

1. Download the plugin ZIP.
2. Open **Plugins > Add New Plugin > Upload Plugin**, select the ZIP and click **Install Now**.
3. If updating an existing E-MAILiT / WeShareAI installation, choose to replace it. Keep the plugin folder named `e-mailit`.
4. Activate the plugin if needed, then follow steps 4 and 5 above.

= Upgrade from E-MAILiT or an earlier WeShareAI =

Update the existing plugin in place; do not delete it first. Your settings are retained, with a pre-upgrade backup and a rollback control in the settings page. **Purge the page cache and CDN immediately after upgrading:** old cached pages can still load the previous remote script until cleared. Already-open tabs need to be reloaded.

Local statistics and publisher GA4 are separate optional settings. Read their disclosures before enabling them. Purge caches again after changing the counting setting. The plugin does not automatically purge caches.

== Frequently Asked Questions ==

= Do I need an account or the external builder? =
No. Configure this plugin in the WeShareAI menu inside WordPress.

= Is WeShareAI free? =
Yes. The social and AI buttons, local click statistics and basic after-share message or call to action are included without a paid unlock.

= Does this plugin send data to WeShareAI? =
WeShareAI uses Google Analytics 4 to receive aggregated, non-personal usage metrics to improve the service, and we never sell data to third parties. Local counting tables stay in your own database, and the optional publisher GA4 connection sends events to your own property. Some share destinations are pages hosted by weshareapp.io (for example the WeChat share page, the WordPress "Press This" destination and the return address of the Facebook share dialog); your visitor reaches them only after choosing that destination.

= What does the plugin load from other companies? =
Standard buttons load nothing from other companies until a visitor clicks one; the click then opens that network or assistant in a new window, and that service's own terms and privacy notice apply. The "Native" style, "Pin hover" and share counters, if an earlier version saved them, load scripts from those networks. Optional GA4 uses your own site's `gtag()` if your site already provides it; the publisher GA4 connection does not load Google Analytics. WeShareAI loads Google Analytics 4 for aggregated service metrics as described above.

= What do the local statistics store? =
Only when you switch them on: each click on a share button sends a small count (post, destination, placement and a random one-time event id) to your own site's WordPress REST endpoint. Daily totals are stored for 400 days and one-time event ids for 2 days. The cleanup runs through WordPress scheduled tasks (WP-Cron); if they do not run on your site, older data stays longer. The local counting tables store no visitor ID, IP address, selected text or form content. Local counting does not check visitor consent. Your web server or other plugins may still log requests. Switching counting off stops new events from being accepted and keeps the totals; deleting the plugin removes the data.

= Do the statistics count shares? =
No. They count clicks on share buttons. A click does not confirm that a share was completed.

= Do I need to purge my cache? =
Yes, after upgrading and after changing the counting setting. Cached pages keep the markup and scripts they were stored with: a stale page can still load the old E-MAILiT script after an upgrade, and a page cached before you switch counting on cannot count. After you switch counting off, a stale or already open page may keep sending requests, which the site rejects, until it is purged or reloaded. This was checked with one cache plugin (WP Super Cache) on a local test site; other cache plugins and CDNs were not tested, so use their purge function and check.

= Which WordPress and PHP versions are supported? =
The plugin declares WordPress 5.5 and PHP 7.4 as minimums and has been functionally verified up to WordPress 7.1.5 and PHP 8.3 (with MariaDB, SQLite, and WP Super Cache).

= What is the licence? =
GPLv2 or later; the licence text is in the file LICENSE in the plugin folder. Names and logos of third-party services identify those services and remain the property of their owners.

= Is the call to action an advertisement? =
No. It is your own message and link. Advertising is separate and not available in this build.

= Why is a style missing from the floating bar? =
The "Native" style cannot be laid out as a floating bar and is not shown there. Floating "Wide" buttons are 3 px shorter than the same buttons in your content. The mobile bar has its own fixed layout.

= Where do I report a problem? =
Support: https://www.weshareapp.io (contact details on the site).

== Screenshots ==

1. Social and AI sharing buttons below an article on a demonstration WordPress site.
2. Choose button style, size, rounded corners and the order of selected destinations.
3. Select AI assistants, social networks, messaging apps and other sharing destinations.
4. Control button placements, the mobile bar and the after-share thank-you message.
5. Configure a custom after-share message and HTTPS call-to-action button (setup form and placeholder preview).
6. Local click statistics over seven days; demonstration-site clicks, not publisher traffic or confirmed shares.
7. Top articles and AI destination breakdown; demonstration-site click counts.
8. Social and other destination breakdown; demonstration-site click counts.
9. Click counts by button placement; demonstration-site data.
10. Optional connection to the publisher's own GA4 property, shown disabled.
11. Universal Share Menu: searchable social, messaging and AI destinations, with a fixed footer.
12. Email tab with Gmail, Yahoo Mail, AOL Mail, Outlook, MailRu and Email.
13. Blog tab with WordPress, Tumblr, LiveJournal and Blogger destinations.
14. Copy link tab displaying the page URL ready to copy.
15. Example after-share thank-you message (illustrative reader preview).
16. Example after-share message with a call-to-action button (illustrative reader preview; no share is submitted and no integration settings are saved).

== Changelog ==

= 15.1.0 =
* Updated the bundled Universal Share Menu to the latest shared design, with labelled tabs, improved search, keyboard navigation and responsive scrolling.
* Updated the local menu stylesheet and destination catalogue from the reviewed hosted runtime.
* Preserved WordPress jQuery, local click statistics, publisher GA4 forwarding and the existing service analytics adapter.
* Preserved custom after-share messages and HTTPS CTA buttons, now with Share again navigation. No hosted ad, partner, Signal Layer or SIP loader is added.
* Versioned JavaScript and CSS so upgraded installations request the new assets. Clear page/CDN caches after upgrading.

= 15.0.0 =
* Confirmed compatibility with WordPress 7.2
* Configure social and AI share buttons directly in WordPress, with a service picker, inline placements, floating bar and mobile bar.
* Add optional local sharing-click statistics: 7/30-day views, article, destination and placement breakdowns; counting is off by default.
* Add an optional after-share thank-you message or publisher call to action.
* Make publisher GA4 optional and off by default.
* Streamline Google Analytics 4 integration for aggregated service metrics.
* Add WordPress.org review and FAQ links below Save settings.
* Bundle the sharing runtime and use WordPress-provided jQuery instead of the legacy remote runtime and CDN jQuery loader.
* Preserve legacy settings with migration backup and rollback; flag unsupported saved services for review.
* Explain local counting, retention, external services and manual cache purge in the settings and documentation.
* Distribute founder-authored plugin code under GPLv2 or later.

Historical entries below describe earlier releases, including features and claims that do not apply to version 15.0.0. The current Description and FAQ define this release. The historical record is retained as originally supplied.

= 14.0.1 =
* WeShare becomes WeShareAI
* Transition to AI-powered, privacy-first positioning
* UX optimizations
* Updated SVG icons
* Improved core script loading
* Post-share monetization optimizations
* Universal Bypass enhancements
* Deprecated legacy branding options
* Performance improvements
* Security improvements
= 13.0.0 =
* Rebranding: E-MAILiT becomes WeShare. New domain, new website. WeShare provides the same reliable sharing buttons with enhanced features
* [During the brand transition, we completely revamped the WeShare revenue model, prioritizing Privacy First] (https://www.weshareapp.io/get-sharing-buttons/publishers)
* UX optimization
* Update SVG icons
* Update WeShare core script loading
* Add changelog.txt to the plugin directory
* Optimize existing feature: Supercharge your existing Share Buttons and unlock new revenue opportunities with every share with Universal Bypass
* Optimize existing feature: Show after-share Ad Unit
* [Add Threads share button](https://weshareapp.io/social-buttons/threads-share-button)
* [Add Threema share button](https://weshareapp.io/social-buttons/threema-share-button)
* Deprecation of Turn ON/OFF E-MAILiT branding on sharing widget menu footer
* Deprecation of Add your logo
* Code Performance improvements
* Security improvements
* CSS Fixes
* Bug Fixes
= 12.0.3 =
* Fix compatibility with PHP 8.
= 12.0.2 =
* Fixed issues.
= 12.0.1 =
* WordPress 6.2.2 compatibility.
* Remove addthis UNIVERSAL BY-PASS support
= 12.0.0 =
* WordPress 6.1.1 compatibility.
* Massive Admin tweaks.
* New feature: UNIVERSAL BY-PASS option. We pay you, while sharing, by-passing your WordPress share buttons (currently supported: AddThis, ShareThis, AddToAny and Shareaholic), by using our universal technology, without cannibalising or remove your 3rd party share buttons from your website.
* Fix color picker in settings panel
* New features: WE DON'T SELL YOUR DATA. Do Not Track. We work hard to ensure your safety in this online world. We have built technology to protect your privacy on the browser and on your phone, by adding a custom layer of privacy.
* Add Snapchat.
* Remove bit.ly.
* Remove blurpalicious.
* Remove bonzobox.
* Remove box.net.
* Remove buddymarks.
* Remove camyoo.
* Remove chiq.
* Remove citeulike.
* Remove del.icio.us.
* Remove digg.
* Remove digo.
* Remove dzone.
* Remove embarkons.
* Remove fabulously40.
* Remove google bookmarks.
* Remove hootsuite.
* Remove kaevur.
* Remove mix.
* Remove newsvine.
* Remove odnoklassniki.
* Remove pdf online.
* Remove PDFmyURL.
* Remove plaxo.
* Remove sekoman.
* Remove startlap.
* Remove stuffpit.
* Remove svejo.
* Remove symbaloo.
* Remove thewebblend.
* Remove translate.
* Remove virb.
* Remove wanelo.
* Remove webnews.
* Remove xanga.
* Frontend WordPress admin panel: additional features.
* UX changes in E-MAILiT account control panel.
* Backend WordPress admin panel: Coding modifications.
* Code Performance improvements.
* Security improvements.
* CSS Fixes.
* Bug Fixes.
= 10.0.3 =
* Rearrange mobile services.
* Update services icons.
= 10.0.2 =
* Add AI / ML: We're inviting a limited number early adopters to be Premium Publishers. [Enroll and use our new product](https://www.e-mailit.com/vs-all)
= 10.0.1 =
* Remove COMBINE HTTP/HTTPS COUNTERS feature
* Admin tweaks.
= 10.0.0 =
* SUPER New feature: Do Not Track pre-option
* Remove Google+ because Google is [shutting down Google+](https://support.google.com/plus/answer/9195133)
* Add Mix.
* Remove StumbleUpon.
* Update Sharing Endpoint/Submission URL: WhatsApp.
= 9.0.7 =
* Add Zalo.
* New feature: COMBINE HTTP/HTTPS COUNTERS
= 9.0.5 =
* New feature: User can set his own FB Application id.
* Admin tweaks
= 9.0.4.1 =
* Admin tweaks.
* WordPress 4.7.2 compatibility.
= 9.0.4 =
* New feature: Share Button Headline Configuration: customize with 4 options available: a) TEXT, b) FONT (select through 14 font families), c) SIZE, d) COLOR <a href="http://blog.e-mailit.com/2017/02/new-feature-update-customize-headline.html" target="_blank">E-MAILIT Blog</a>
= 9.0.3 =
* New feature: SHARE Configuration: open with 2 options available: a) in a tab (new window), b) in a popup window.
* New feature: Innovative New Responsive and Adaptive Social-Sharing-Following-Button Options <a href="http://blog.e-mailit.com/2017/01/new-feature-update-innovative-new.html" target="_blank">E-MAILIT Blog</a>
* Add Following Channels: Reddit, Product Hunt, AngelList, Medium, Spotify, SoundCloud, IMDb, Blogger, Blogspot, Delicious, Digg, Messenger, Email, MySpace, Pocket, Renren, Slashdot, StumbleUpon, Telegram, Yummly <a href="http://blog.e-mailit.com/2017/01/new-following-buttons-reddit-product.html" target="_blank">E-MAILIT Blog</a>
* Remove Following Channel: Vine.
* (total following channels: 54)
* Update Sharing Endpoint/Submission URL: Delicious.
* (total sharing services: 126)
* WordPress 4.7.1 compatibility.
* CSS Fixes.
= 9.0.2 =
* MOBILE SHARING. Mobile Share Bar Configuration: position with 2 options available: a) Bottom, b) Top.
= 9.0.1 =
* Buttons can be added in search results.
= 9.0.0 =
* Large sharing buttons & Pixel-perfect at any size (MAJOR NEW FEATURE!). Make them as large as you want.
* Scalable, customizable (endless button style combinations) vector icon sizes & shapes (SVG icons). Flat, sharper, mathematically precise, minimal vector-based design (clean mobile-optimized design).
* Retina/Retina HD display and High-PPI screen ready (faster loading).
* Add WeChat.
* Add Kik.
* Add Kakao.
* Add Plaxo.
* Remove moShare.
* Remove PageSpeed.
* Remove Quora.
* Remove Tapiture.
* Remove Yardbarker.
* Remove 100zakladok.
* Remove Zakladok.net.
* Add Following Channels: GitHub, Quora, Sina Weibo, Snapchat, Stack Overflow.
* Update button code builder and admin tweaks.
* New customized options for floating bar.
* CSS Fixes.
* WordPress 4.5.2 compatibility.
= 8.0.8 =
* Buttons can be added in content using shortcode {e-mailit}.
* Update admin slug.
= 8.0.7 =
* Plugin translation Enabled.
* WordPress 4.4.2 compatibility.
= 8.0.6 =
* Add new and improved Custom Color Selector.
* Bug fixes.
= 8.0.5 =
* WordPress 4.4.1 compatibility.
* Turn ON/OFF E-MAILiT branding on sharing widget menu footer.
= 8.0.4 =
* MOBILE SHARING (Mobile Share Bar). Share Buttons & Floating Share Sidebars are fully optimized and customizable, ensuring that they automatically appear only on mobile devices. Mobile Share Bar Configuration: activate/deactivate with 3 options available: a) Default for Mobile Services, b) Same as Desktop (Standalone) Services, and c) Customize for Mobile Services, along wih custom images or colored share icons.
= 8.0.3 =
* Add your logo. Brand your share button by including your site's logo.
* WordPress 4.4 compatibility.
= 8.0.2 =
* URGENT UPDATE: read only fields in admin options panel when using firefox: Resolved.
* Mobile Share Bar. Share Buttons & Floating Share Sidebars are fully optimized, customizable, ensuring they
automatically only appear on mobile.
* Auto Show. Auto Show Share overlay will appear after a custom time duration given by you, encouraging your
visitors to share your site's content, offering them an easy way to engage effectively.
* Deprecation of the Tweet count.
* Add Skype, Telegram.
* New Following Channels: LinkedIn for companies, YouTube for users, Flickr, Yelp, Bloglovin, Dribbble, Behance,
Etsy, Disqus, Skype, Xing, VKontakte, Odnoklassniki, LiveJournal, Vine, About.me.
= 8.0.1 =
* URGENT UPDATE: crucial jquery conflict error: Resolved.
= 8.0 =
* New global mobile-optimized sharing menu button design!
* New UI/UX Admin Plugin Settings Panel Interface.
* E-MAILiT branding removed. No branding on our website tools by default. Make your share buttons entirely your own.
* Your sharing stats automatically roll into your Google Analytics Social Plugin metrics.
* HTML5 and CSS3 valid code.
* Pinterest Shareable Images.
* Update icons: Google, Google+, Google Translate, .Tuenti.
* Add Viber, Tapiture, Line, Known, Pinboard, Renren, Embedly, moShare, Facebook Messenger Send, SMS Client (includes Apple's iMessage), Copy Link in email or IM.
* Remove BlinkList, Bloggy, Kaboodle, Mashbord, Mister Wong, Transferr.
* WordPress 4.3.1 compatibility.
= 7.5.4.4 =
* Reorganize source code.
= 7.5.4.3 =
* Code performance improvements.
= 7.5.4.2 =
* New feature: Auto-show the widget Menu after a given interval.
= 7.5.4.1 =
* Remove FriendFeed.
= 7.5.4 =
* WordPress 4.2.1 compatibility. [WordPress Critical Security Release](https://wordpress.org/news/2015/04/wordpress-4-2-1)
= 7.5.3 =
* WordPress 4.2 compatibility.
= 7.5.2 =
* Bug fixes.
= 7.5.1 =
* New Following Channels: Add Instagram, YouTube, Vimeo, Foursquare, Tumblr.
* Turn on/off after share ads.
= 7.5 =
* Notice added. E-MAILiT will discontinue the account registration system on April 4th, 2015. Read our blog post http://blog.e-mailit.com/2015/02/important-announcement.html.
* New UI/UX Admin Plugin Settings Panel Interface.
* Customize Services.
* Customize Following Channels.
* Create your Advertising Campaign.
* Customize promo display.
* Code performance improvements. <a target="_blank" href="https://developers.google.com/speed/pagespeed/insights/?url=https://www.e-mailit.com/widget/button/js/button.js&amp;tab=desktop" target="_blank">Test Desktop version</a> - <a target="_blank" href="https://developers.google.com/speed/pagespeed/insights/?url=https://www.e-mailit.com/sharer.php&amp;tab=mobile" target="_blank">Test Mobile version</a>
* Backend: Coding modifications.
= 7.4.3 =
* Add Google PageSpeed Insights.
= 7.4.2 =
* Update MailRu, Taringa icons.
* Update Quantcast sharing endpoint.
* Add Hacker News, Mixi.
* Remove Arto, Favoriten, funP, PhoneFavs, GiveALink, iWiW, LockerBlogger, Logger24.
= 7.4.1 =
* Add Hootsuite.
* Add Quora.
= 7.4 =
* WordPress 4.1 compatibility.
* Add Yummly.
= 7.3.3.2 =
* Minor bug fixes.
= 7.3.3.1 =
* Backend: Coding modifications.
= 7.3.2 =
* Standalone Circular icons support in: Large Sharing Buttons and Custom (large) Sharing Buttons.
* Display buttons in excerpts (fixed).
= 7.3.1 =
* Major new features in Admin Plugin Settings Panel Interface.
* Re-order, drag and drop customization.
* Minor updates.
* Minor bug fixes.

* Standalone Buttons:
* **Sharing Buttons**
 * choose between large and small buttons
 * control how many buttons show up
 * current supported services: Facebook, Twitter, Pinterest, E-MAILiT
* **Custom Sharing Buttons**
 * set your own colors
 * choose large buttons
 * control how many buttons show up
 * current supported services: Facebook, Twitter, Pinterest, E-MAILiT
* **Improved Original Sharing Buttons**
 * share counters to encourage sharing: Included
 * get a specific sharing button or a full set
 * control how many buttons show up
 * current supported services: Facebook Like & Share or combo, Twitter, Google+, Pinterest, LinkedIn, Odnoklassniki, Vkontakte, E-MAILiT
* **E-MAILiT Button**
 * edit: text, text color, background color
 * show count checkbox (share counter to encourage sharing: Included)
 * show menu on click or on hover
= 7.2 =
* WordPress 4.0.1 compatibility.
* Code performance improvements.
* Add Flipboard.
= 7.1 =
* Code performance improvements.
= 7.0 =
* Urgent upd:
* Frontend WordPress admin panel: Notice removed.
* Frontend WordPress admin panel: New Text.
* Frontend WordPress admin panel: Settings link added.
* Frontend WordPress admin panel: Logo in search results added.
= 6.9.08 =
* Bug Fixes.
= 6.9.07 =
* WordPress 4.0 compatibility.
= 6.9.06 =
* Automatically localized in 75 languages (already included) with auto-button Share-Text translation.
* UX changes in E-MAILiT account control panel.
= 6.9.05 =
* WordPress 3.9.2 compatibility.
* UX changes in E-MAILiT Share Mobile for High-end mobile devices.
* Code performance improvements in E-MAILiT Share Mobile for High-end mobile devices.
* Add and remove services in E-MAILiT Share Mobile for High-end mobile devices.
* Prioritized sharing services in E-MAILiT Share Mobile for High-end mobile devices.
* Update Sharing Endpoint Services / Submission URL's in E-MAILiT Share Mobile for High-end mobile devices.
= 6.9.04 =
* Code performance improvements.
= 6.9.03 =
* UX changes in E-MAILiT account control panel.
= 6.9.02 =
* Backend: Coding modifications.
= 6.9.01 =
* UX changes in E-MAILiT Share Desktop Version.
= 6.9 =
* Launch of our new E-MAILiT website homepage https://www.e-mailit.com
= 6.8.4.2 =
* Backend: Coding modifications.
= 6.8.4.1 =
* Bug fixes.
= 6.8.4 =
* Remove Orkut (Read our blog post http://blog.e-mailit.com/2014/07/a-farewell-to-orkut.html ).
* Add Wanelo.
= 6.8.3.6 =
* Security improvements.
= 6.8.3.5 =
* Update content.
= 6.8.3.4 =
* Backend E-MAILiT Share Desktop Version: Coding modifications.
= 6.8.3.3 =
* 3rd party share counter buttons include the Facebook Like Button, Facebook Share Button, Facebook Like/Share Button (combo): button text has been optimized and localized with automatic detection of the browser.
= 6.8.3.2 =
* Other plugin conflicts: Resolved.
= 6.8.3.1 =
* Backend: Coding modifications.
= 6.8.3 =
* Add 100zakladok.
* Add Adfty.
* Add Arto.
* Add Bloggy.
* Add Blogmarks.
* Add Blurpalicious.
* Add Bobrdobr.
* Add BonzoBox.
* Add Bookmarky.cz
* Add Bookmerken.
* Add Box.net
* Add BuddyMarks.
* Add Camyoo.
* Add Chiq.
* Add ClassicalPlace.
* Add Cndig.
* Add COSMiQ.
* Add Diggita.
* Add Digo.
* Add Diigo.
* Add Douban.
* Add Embarkons.
* Add Fabulously40.
* Add Fai Informazione.
* Add Favoriten.de
* Add Folkd.
* Add funP.
* Add GiveALink.
* Add Good Noows.
* Add HTML Validator.
* Add iWiW.
* Add Kaboodle.
* Add Kaevur.
* Add LockerBlogger.
* Add Logger24.com
* Add Mashbord.
* Add Moemesto.ru
* Add N4G.
* Add Nasza klasa.
* Add Nujij.
* Add PDF Online.
* Add PDFmyURL.
* Add PhoneFavs.
* Add Posteezy.
* Add Pusha.
* Add Quantcast.
* Add Qzone.
* Add Rediff MyPage.
* Add Sekoman.
* Add SodaHead.
* Add Sonico.
* Add Startlap.
* Add Stuffpit.
* Add Stumpedia.
* Add Svejo.
* Add Symbaloo.
* Add Taringa.
* Add The Web Blend.
* Add ThisNext.
* Add Transferr.
* Add Viadeo.
* Add Virb.
* Add Webnews.
* Add Whois Lookup.
* Add Wykop.
* Add Yardbarker.
* Add Yoolink.
* Add Zakladok.net
= 6.8.2 =
* New third-party counter button to Share with E-MAILiT: Odnoklassniki.
= 6.8.1 =
* Update Sharing Endpoint Services / Submission URL's.
= 6.8 =
* WordPress 3.9.1 compatibility.
= 6.7.4.1 =
* Bug Fixes.
= 6.7.4 =
* Minor bug fixes in Facebook's sharing functionality.
= 6.7.3 =
* UX changes in E-MAILiT account control panel.
= 6.7.2 =
* Launch of our new E-MAILiT website homepage!
= 6.7.1 =
* Backend E-MAILiT Share Desktop Version: Coding modifications.
= 6.7 =
* WordPress 3.9 compatibility.
= 6.6.1 =
* Bug Fixes.
= 6.6 =
* WordPress 3.8.2 compatibility.
= 6.5.3 =
* Bug Fixes.
= 6.5.2 =
* UX changes in E-MAILiT account control panel.
* Minor bug fixes.
= 6.5.1 =
* E-MAILiT's innovative Advertising notice, can be hidden.
= 6.5 =
* Eliminate/remove the plugin from certain page(s) or post(s).
= 6.4.5 =
* Remove Bebo.
* Remove Netlog.
* Add Kindle It.
* Add Mendeley.
= 6.4.4 =
* Without register, E-MAILiT allow you track how visitors are sharing and what content is being shared and driving
traffic back to your site. View E-MAILiT social share data in your Google Analytics dashboard you already use.
* Update FAQ.
= 6.4.3 =
* Place your buttons in both position (top and bottom of a page/article etc.).
* Frontend WordPress admin panel: UX interface re-design.
* Backend WordPress admin panel: Coding modifications.
= 6.4.2 =
* Several small bug fixes and improvements.
= 6.4.1 =
* Minor bug fixes.
* Update FAQ (Q: Facebook Share Button seems to show an incorrect number! Why?).
= 6.4 =
* Display a Facebook Share Button next to the Facebook Like Button, showing one counter, to let people add a personal message and customize who they share with.
= 6.3.1 =
* Other plugin conflicts: Resolved.
= 6.3 =
* Add WhatsApp.
= 6.0.2.1 =
* Bug Fixes.
= 6.0.2 =
* Remove E-MAILiT pink Share Button and use only the (out of the box) third-party share counter buttons.
* Other plugin conflicts: Resolved.
= 6.0.1 =
* Update FAQ.
* Bug Fixes.
= 6.0 [2014-2-9] =
* Launch of our new E-MAILiT website!
= 5.4 =
* Remove Hyves
* Add Mail.Ru
= 5.3.8 =
* Backend admin panel modifications.
* Minor bug fixes: style/template conflicts resolved.
* WordPress 3.8.1 compatibility.
* Update FAQ.
= 5.3.7 =
* Support links via Twitter, WordPress Forum and Email, located at your E-MAILiT account control panel.
= 5.3.5 =
* UX changes in E-MAILiT account control panel.
= 5.3.2 [2014-1-19] =
* Code performance improvements.
= 5.3.1 [2014-1-16] =
* Bug fix - Several small bug fixes and improvements.
= 5.3 =
* Important: Show your trust, certainty and upgrade now! We assure you that upgrade will not change your current E-MAILiT plugin settings.
* Minor bug fixes.
* Security improvements.
* Improved CSS styling.
= 5.2 =
* UX changes in E-MAILiT Share Desktop Version.
* CSS floating bar modifications.
* Update FAQ.
* Bug Fixes.
= 5.1 =
* New third-party counter button to Share with E-MAILiT: Facebook SHARE.
= 5.0 =
* UX changes in account email alert notifications.
* UX changes in E-MAILiT Share Mobile Version.
* Add alert check validation to Your Button ID text box, at WordPress Admin panel / E-MAILiT
Settings.
* UX changes in WordPress frontend Admin panel.
= 4.8.2 =
* Minor bug fixes.
= 4.8.1 =
* CSS Fixes.
= 4.8 =
* Update FAQ.
* Bug Fixes.
= 4.7 =
* UX changes in E-MAILiT Share Mobile Version.
* WordPress 3.8 compatibility.
* Bug Fixes.
= 4.6 =
* Minor bug fixes.
* Bug fix: Style conflicts with some themes resolved.
* Fix conflict with other plugins.
* CSS Fixes.
= 4.5.9.1 =
* Update Facebook Like button.
= 4.5.9 =
* Sharing services icons (Desktop & Mobile): re-designed/replaced.
**Desktop Version**: AOL Mail, Baidu, Bebo, Blogger, Delicious, Email, Evernote, Gmail, Google, Hyves, LinkedIn, LiveJournal, Meneame, Myspace, Odnoklassniki, Orkut, Pinterest, PrintFriendly, Reddit, Sina Weibo, StumbleUpon, Tuenti, Tumblr, Twitter, VKontakte, Yahoo Bookmarks, Yahoo Mail.
**Mobile Version**: AOL Mail, Baidu, Bebo, BizSugar, Blogger, Delicious, Digg, Email, Evernote, Facebook, Favoritus, Gmail, Google+, Hyves, LinkedIn, LiveJournal, Meneame, Myspace, Odnoklassniki, Pinterest, Reddit, Sina Weibo, StumbleUpon, Translate, Tuenti, Tumblr, Twitter, VKontakte, Yahoo Bookmarks.
= 4.5.5 =
* Minor bug fixes: style/template conflicts resolved.
= 4.5 =
* UX changes in E-MAILiT account control panel.
= 4.2.1 =
* Bug Fixes.
= 4.2 =
* New third-party counter button to Share with E-MAILiT: VKontakte.
= 4.1 =
* E-MAILiT site-verification meta tag registration accepted from: WHATWG Wiki community.
* 10 Sharing services icons (Web & Mobile): re-designed/replaced.
* New Sharing Service to Share with E-MAILiT: Foursquare.
* Prioritized the Outlook email service, alphabetically, in mobile version.
* Bug Fixes.
= 4.0 =
* Code Performance improvements.
= 3.7.1 =
* Sharing services icons/submission url's (Web & Mobile): re-designed/replaced.
= 3.7 =
* Prioritized the most popular sharing services to the top, in mobile version.
= 3.6 =
* IE v10 loading bug, fixed.
= 3.5 =
* Enable automatically your own Twitter id to your tweets. You can set your own "via @Twitter Username" and simply remove "via @EMAILiT".
* You can now add, instantly, share buttons in Content and Sidebar, as well. Have them both, in a single page, without conflicts.
= 3.1 =
* Introducing Mobile Sharing. Share anywhere and anytime on your websites with E-MAILiT Mobile-ready auto-optimized share tool, with automatic detection of device-type. If you are already have installed E-MAILiT on your site, you have nothing to worry about and you ensure that your visitors will share and access your content on multiple devices (PC, tablets and smartphones). The mobile widget will automatically show the mobile sharing layout.
= 3.0 =
* Ηave the Share button appear after each post in the same page, and targeted to help people share each post.
= 2.1 =
* Conflict occured when Twitter tools already installed on page, resolved.
= 2.0 =
* Add alert check validation to Domain Verification Publisher Key text box, at WordPress Admin panel / E-MAILiT Settings.
= 1.9 =
* Show 3rd party share counter buttons in Sidebar. Done.
* WordPress frontend Admin panel, re-designed.
* Bug Fixes.
= 1.8 =
* UX changes in internal admin system.
* Bug Fixes.
= 1.7 =
* Social Services icons, re-designed.
* Follow Channel Flickr replaced with Pinterest.
* Follow Channel LinkedIn, for personal profiles, replaced with LinkedIn for companies.
= 1.6 =
* Bug Fixes.
* CSS and menu style appearance, resolved. Compatibility issues repaired in a variety of websites, with special meta charset, also containing numerous third party js tools.
* Background color replaced when share menu is opened.
= 1.5 =
* UX changes in admin settings.
= 1.4 =
* Bug Fixes.
= 1.3 =
* Backend admin panel modifications.
= 1.2 =
* Add Domain Verification Publisher Key field, in settings.
= 1.1 =
* Add Toolbox options for Facebook, Twitter, Google+, Pinterest and LinkedIn Horizontal Share Counter Buttons.
= 1.0 =
* Initial release.

== Upgrade Notice ==

= 15.1.0 =
Updated bundled Universal Share Menu and responsive layout. Existing settings, local reports and after-share CTAs are preserved. Clear page/CDN caches after updating.

= 15.0.0 =
Settings are retained. Purge page and CDN caches after upgrading to remove the old remote script. Local statistics and publisher GA4 are optional and off by default unless previously enabled explicitly. Review the measurement disclosure before enabling local statistics.
