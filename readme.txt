=== Sextanta App Reviews Card for the App Store ===
Contributors: kodsgn
Tags: app store, ios, reviews, rating, widget
Requires at least: 6.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

App Store reviews widget: show your iOS app's rating, latest version, What's New and recent reviews on your site.

== Description ==

Sextanta App Reviews Card puts a small card for your App Store app on any page:

* average rating and number of ratings;
* latest version and its date;
* release notes ("What's New");
* recent reviews, filtered by star rating;
* a "View on the App Store" button.

Add it with the **Sextanta App Card** block or the shortcode:

`[sextanta_app id="1234567890" country="us"]`

Set your app and how cards look once in **Settings → Sextanta App Card → Display settings**; then `[sextanta_app]` or an empty block shows your app with those settings. Any option below changes them for one card:

* `id` — the App Store ID of the app (the number after "id" in its App Store link);
* `country` — two-letter country, for example `us`, `gb`, `de` (default `us`);
* `show` — any of `rating,version,notes,reviews` (default: all);
* `reviews` — how many reviews to show, 0–10 (default 3);
* `min_rating` — lowest star rating of a shown review, 1–5 (default 4);
* `theme` — `auto`, `light` or `dark` (default `auto`, follows the visitor's system).

The card is rendered on your server and cached for 6 hours, so pages stay fast and Apple is normally asked four times a day per app and country. If Apple or the App Store reviews feed can't be reached, the card is requested again in 15 minutes rather than on every view, so your pages don't wait for it.

= About Sextanta =

The card is free and made by Sextanta, an App Store optimization app for Mac: it shows which searches find your app and which ones your competitors take, and suggests what to change in the name, subtitle and keywords. Learn more at https://sextanta.com/

Sextanta is not affiliated with or endorsed by Apple. App Store is a trademark of Apple Inc.

== External services ==

This plugin reads public data about the app you choose only from Apple's official public interfaces:

* **iTunes Lookup API** (`https://itunes.apple.com/lookup`) — app name, icon, rating, version and release notes;
* **App Store customer reviews RSS** (`https://itunes.apple.com/{country}/rss/customerreviews/…`) — recent reviews;
* **iTunes Search API** (`https://itunes.apple.com/search`) — only in the admin, when you look up your app by name in Settings or in the block; your server sends Apple the name you typed and the country, and the results are cached for an hour.

Your server sends Apple only the app ID, the country code and the storefront's language, when the cache is empty or older than 6 hours. Nothing about your visitors or your site's users is sent. The app icon is loaded by the visitor's browser from Apple's image server (`is1-ssl.mzstatic.com` and similar). Apple's terms: https://www.apple.com/legal/internet-services/itunes/ — privacy policy: https://www.apple.com/legal/privacy/

The optional "Made with Sextanta" link under the card is **off by default**. After activation the plugin asks the site administrator once whether to show it; you can change the answer any time in Settings → Sextanta App Card → Additional settings. Turning it on adds only a link to https://sextanta.com/ and sends no data.

== Installation ==

1. Install and activate the plugin.
2. In Settings → Sextanta App Card, choose the country, then find your app by name or paste its App Store ID.
3. Add the "Sextanta App Card" block to a page, or use the shortcode `[sextanta_app]`.

== Frequently Asked Questions ==

= Where do I find the App Store ID? =

You don't need it if you find your app by name in Settings or in the block: the ID is filled in for you. Otherwise, open your app in the App Store on the web. The link looks like `https://apps.apple.com/us/app/name/id1234567890`; the number after `id` is the ID.

= Why is my new rating not shown yet? =

Data is cached for 6 hours. Apple itself also updates ratings with a delay.

= Does it work for Google Play apps? =

No. Since version 1.1.0 the plugin shows App Store apps only. Cards added for Google Play apps in earlier versions show nothing to visitors; editors see a short note in their place.

== Changelog ==

= 1.2.0 =
* New card design: a larger rating, more space, softer reviews and a full-width App Store button, in light and dark.

= 1.1.1 =
* New plugin name: Sextanta App Reviews Card for the App Store. The shortcode, block and settings are the same.

= 1.1.0 =
* The plugin now uses only Apple's public iTunes Search/Lookup API and the App Store reviews RSS feed.

= 1.0.3 =
* When Apple can't be reached, pages no longer wait for the store on every view: the next try is in 15 minutes.
* If only the App Store reviews feed fails, the reviews are tried again in 15 minutes instead of 6 hours.

= 1.0.2 =
* Find your app by name in Settings and in the block: the App Store ID is filled in for you.
* Country is now a list of App Store countries instead of a two-letter code.
* Live preview of the card next to the settings, before you save them.
* A short note about Sextanta for Mac on the settings page.
* The app name and What's New come in the main language of the chosen country (for example Ukrainian for Ukraine) when the app has that language.

= 1.0.1 =
* Display settings: set the default app, country, what to show, reviews and colours once for the whole site; blocks and shortcodes can still change them for one card.
* The credit link moved to Additional settings; after activation the plugin asks once whether to show it.

= 1.0.0 =
* First release: block and shortcode, rating, version, release notes, reviews, light and dark colours.

== Upgrade Notice ==

= 1.2.0 =
The card has a new look. Settings, blocks and shortcodes work as before.

= 1.1.1 =
Only the plugin name has changed.

= 1.1.0 =
The plugin now uses only Apple's public APIs. App Store cards are unchanged.
