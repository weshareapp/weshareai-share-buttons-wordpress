# WeShareAI Share Buttons for WordPress

[![WordPress Plugin Version](https://img.shields.io/wordpress/plugin/v/e-mailit?label=WordPress.org&color=2271b1)](https://wordpress.org/plugins/e-mailit/)
[![WordPress Tested Up To](https://img.shields.io/wordpress/plugin/tested/e-mailit?label=Tested%20Up%20To)](https://wordpress.org/plugins/e-mailit/)
[![License: GPL v2 or later](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Self-Hosted](https://img.shields.io/badge/Architecture-100%25%20Self--Hosted-success.svg)](https://www.weshareapp.io)

**Social and AI share buttons (ChatGPT, Claude, Perplexity, Gemini, and Grok) with built-in local click statistics and post-share Calls to Action. 100% self-hosted and fast.**

Formerly **E-MAILiT**, **WeShareAI** builds on sharing tools trusted by publishers since 2008—re-engineered from the ground up for speed, privacy, and total publisher control.

- **Official Plugin Page:** [wordpress.org/plugins/e-mailit](https://wordpress.org/plugins/e-mailit/)
- **Interactive Live Preview:** [Test in WordPress Playground](https://wordpress.org/plugins/e-mailit/?preview=1)
- **Official Website:** [weshareapp.io](https://www.weshareapp.io)

---

## Why WeShareAI?

Modern readers don't just share links on social feeds—they send articles to **ChatGPT, Claude, Perplexity, Gemini, and Grok** to summarize, analyze, and discuss. WeShareAI combines classic social sharing with one-click AI assistant buttons in a lightweight, self-hosted WordPress plugin.

| Feature | WeShareAI v15.1.0 | Legacy Cloud Share Tools |
| :--- | :--- | :--- |
| **Runtime Architecture** | **100% Self-Hosted** (bundled in plugin) | External third-party scripts |
| **AI Assistant Buttons** | **ChatGPT, Claude, Perplexity, Gemini, Grok** | None or paid add-ons |
| **External Account Required** | **No** — configure inside WordPress | Mandatory SaaS registration |
| **Click Statistics** | **Built-in local WP database reports** (opt-in) | Cloud-locked or paywalled |
| **Post-Share CTA** | **Custom message + HTTPS CTA button** | Ad-supported overlays |

---

## Core Features

- **AI Assistants:** One-click share buttons for **ChatGPT**, **Claude**, **Perplexity**, **Gemini**, and **Grok** that pass your page URL directly to the visitor's chosen assistant.
- **Social & Messaging:** Facebook, X, LinkedIn, Pinterest, WhatsApp, Messenger, Telegram, Viber, SMS, Email, and dozens more.
- **100% Self-Hosted & Fast:** All sharing code runs directly from your WordPress installation—no heavy external scripts or third-party account required.
- **Built-In Local Click Statistics (Opt-In):** Privacy-first, cookieless local reports inside WordPress showing 7-day & 30-day trends, AI vs. Social breakdown, top-performing posts, destinations, and placements. Stores no visitor ID, IP address, or cookies.
- **Post-Share Call to Action (CTA):** Display a customizable thank-you message or targeted CTA button immediately after a share click to drive newsletter signups or related reads.
- **Flexible Placements & Styles:** Above/below content, sticky floating sidebar, mobile-optimized bottom bar, sidebar widget, or anywhere via the `{e-mailit}` shortcode token. Available in **Circle**, **Square**, and **Wide** styles.
- **Optional Publisher GA4 Integration:** Forward share-click events directly to your site's existing `gtag()` setup (off by default).
- **Seamless Migration & Rollback:** Upgrading from E-MAILiT or an earlier WeShareAI release automatically preserves your settings with pre-upgrade backup and one-click rollback.

---

## Installation

### From WordPress.org (Recommended)
1. In your WordPress dashboard, open **Plugins > Add New Plugin**.
2. Search for **WeShareAI** (listing slug `e-mailit`).
3. Click **Install Now**, then **Activate**.
4. Open **WeShareAI** in the dashboard menu, select your buttons and placements, and click **Save settings**.

### Manual / GitHub Installation
1. Download the latest release ZIP from [Releases](https://github.com/weshareapp/weshareai-share-buttons-wordpress/releases) or [WordPress.org](https://wordpress.org/plugins/e-mailit/).
2. Ensure the plugin folder is named `e-mailit`.
3. Upload via **Plugins > Add New Plugin > Upload Plugin** and activate.

---

## Developer Hooks & Shortcode

- **Shortcode:** Place `{e-mailit}` anywhere in post/page content or templates to render your configured share bar.
- **Consent Filter (`weshareai_measurement_allowed`):** Integrate local click counting with your site's consent management tool:

```php
add_filter( 'weshareai_measurement_allowed', function( $allowed ) {
    // Return true or false based on your consent logic
    return $allowed;
} );

Requirements & Compatibility
WordPress: 5.5 or higher (verified up to WordPress 7.1.5)
PHP: 7.4 or higher (verified up to PHP 8.3)
License: GPLv2 or later


## Release 15.1.0
Updated bundled Universal Share Menu from sharing-runtime commit `39a0cf8628363e12d13a6a54babec7ead34d01d7`, with WordPress adaptations preserved. Runtime build sources, provenance and release checks are in `runtime-src/`, `tools/` and `tests/`. Runtime CSS is local and versioned.
