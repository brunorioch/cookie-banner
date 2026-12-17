=== INSPIRE Cookie Banner ===
Contributors: inspire
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPL-2.0-or-later

A cookie consent banner that loads Google Tag Manager with Consent Mode v2. Built from the banner on the YAI holding page.

== What it does ==

* Shows a banner with Accept all, Reject all and Manage choices (Essential, Analytics, and optionally Marketing).
* Sets Consent Mode v2 defaults to denied before anything else touches the dataLayer.
* Basic mode (default): Tag Manager doesn't load at all until a visitor opts in to Analytics or Marketing.
* Advanced mode: Tag Manager loads straight away and Google tags send cookieless pings until consent is given.
* Sends a consent_update event to the dataLayer with consent_analytics and consent_marketing (true/false), so GTM triggers can use it.
* Clears _ga, _gcl, _fbp and similar cookies when someone withdraws consent, then reloads the page so nothing keeps running.
* Remembers the choice in a first-party cookie named after the active theme, e.g. yai_consent, for 180 days (both configurable).
* Works with full-page caching, including Nginx FastCGI cache, because the choice is read in the browser.

== Settings ==

Settings > Cookie banner:

* Tag Manager container ID and Consent Mode (Basic or Advanced).
* Position: bottom right, bottom left, full-width bottom bar, or a centred box over a dimmed page.
* Button shape (square, rounded, pill) and style (outline or filled).
* Cookie categories: turn off Marketing for sites with no advertising or remarketing tags.
* Floating "Cookie settings" button: bottom right or bottom left, or turned off.
* Background colour and text/border/button colour. Leave either empty and the banner uses the theme's page background and text colour. Fonts follow the theme.
* Privacy link: pick a page, enter a custom URL, or leave both empty to use the page set in Settings > Privacy.
* Every piece of text on the banner, including the category names and descriptions.
* Consent version: increase it to ask every visitor again after adding a new tracking tool.

The settings page has a Preview button that shows the banner to you on the home page even if you have already chosen.

== Letting visitors change their mind ==

A small "Cookie settings" button appears in the corner after a visitor chooses. You can turn it off and use one of these in the footer instead:

* The shortcode [cookie_settings] or [cookie_settings text="Manage cookies"]
* Any link or button with a data-cc-open attribute, for example <a href="#" data-cc-open>Cookie settings</a>

== Setting up GTM ==

1. Remove any other GTM snippet from the theme, Site Kit or another plugin. This plugin must be the only thing loading the container.
2. Don't add the GTM noscript iframe. It loads without consent.
3. In GTM, turn on Consent Overview (Admin > Container settings) and set GA4 and Google Ads tags to use the built-in consent checks.
4. For non-Google tags (Meta, TikTok, LinkedIn), fire them on the consent_update custom event with a condition such as consent_marketing equals true.

== Updates ==

Sites check github.com/brunorioch/cookie-banner for new releases and show the normal "Update available" notice, so updates can be applied from Dashboard > Updates or InfiniteWP.

To release a new version:

1. Bump the Version header and ICB_VERSION in inspire-cookie-banner.php, the readme's Stable tag, and add a changelog entry.
2. Commit and push to main.
3. Run ./release.sh from the repo folder. It checks the version numbers and git state, builds the zip, and publishes the GitHub release with the zip attached. ./release.sh --dry-run does everything except publish.

The script needs the GitHub CLI, signed in once: brew install gh && gh auth login

Sites check roughly every 12 hours. "Check for updates" on the Plugins screen forces a check.

== For developers ==

window.INSPIREConsent.get() returns { analytics: bool, marketing: bool } or null if the visitor hasn't chosen.
window.INSPIREConsent.set({ analytics: true, marketing: false }) records a choice.

== Changelog ==

= 1.2.0 =
* New setting to turn off the Marketing category for sites with no advertising
  or remarketing tags. The banner then offers Essential and Analytics only, and
  Google's advertising consent stays denied.
* Turning Marketing back on asks visitors who chose while it was off again.
* Turning it off after visitors accepted marketing removes ad cookies
  (_gcl, _fbp and similar) on their next visit.
* New setting to place the floating "Cookie settings" button bottom left
  instead of bottom right.

= 1.1.1 =
* Added an Update URI header so WordPress only ever updates this plugin from GitHub, never from a wordpress.org plugin with the same folder name.

= 1.1.0 =
* Updates itself from GitHub releases (Plugin Update Checker 6.0).

= 1.0.2 =
* Settings: added a "How the two modes differ" explanation under Consent Mode.

= 1.0.1 =
* Security: only administrators who can add unfiltered HTML can change the Tag Manager container (matters on multisite and on sites with DISALLOW_UNFILTERED_HTML).
* The preview link now sends no-cache headers so a page cache can't store it.
* Uninstall removes settings from every site on a multisite network.

= 1.0.0 =
* First release.
