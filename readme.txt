=== Digital Malayali Header & Footer ===
Contributors: bestinjacob
Tags: header, footer, mega menu, mobile menu, sticky header
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fast, mobile-first header and footer builder: 6 header designs, 5 footers, mega menu, mobile menu, quick-action bar and click tracking.

== Description ==

Digital Malayali Header & Footer replaces your theme or page-builder header and footer with a fast, polished, mobile-first one. Pick a design, add your logo, menu and contact details, and you are done. No page builder needed, no jQuery, one small CSS file and one small JS file.

It works with any theme, including Elementor's Hello theme, Astra, GeneratePress, OceanWP and block themes.

= Header designs =

* Classic – logo left, menu and button right
* Centered – logo in the middle, menu row below
* Split – menu, logo, menu (splits your menu automatically)
* Transparent – sits over your hero image, turns solid on scroll
* Top Bar + Header – announcement, phone, email and social strip on top
* Floating Glass – rounded floating card with a frosted background

= Footer designs =

* Columns – brand, links, contact and working hours
* CTA + Columns – large call-to-action band on top
* Centered
* Simple Row
* Minimal

= Mobile first =

* Slide-in menu from left or right, or full-screen menu
* Tap-to-open submenus, built-in search, contact details and button inside the menu
* App-like bottom bar with Home, Call, WhatsApp, Location and Menu
* Separate mobile logo, call icon in the header
* Sticky header with shrink, or hide on scroll down / show on scroll up
* Collapsible footer columns on phones and a back-to-top button
* You choose the screen width where the mobile menu starts

= Mega menu =

Turn any top-level menu item into a 2–6 column mega menu from Appearance → Menus. Second-level items become column headings, third-level items become links, and item descriptions show under links.

= Different header per page =

* Choose a different header design for blog posts, archives, search, 404 and WooCommerce pages
* In the page editor: pick a header design, header menu and footer design for that page, make the header transparent, or hide the header or footer

= Click tracking for leads =

Sends Google Analytics 4 events (`click_call`, `click_whatsapp`, `click_email`, `click_directions`, `click_cta`) and a Google Tag Manager `dmhf_click` dataLayer event when visitors tap Call, WhatsApp, Email, Directions or your button. It uses the GA4 or Tag Manager code you already have.

= Header & footer code =

Add Google Analytics, Tag Manager, Meta Pixel, site verification tags, chat widgets or any custom code inside `<head>`, right after `<body>`, or before `</body>`.

= More =

* WooCommerce cart icon with live count and optional product-only search
* Colour presets plus full colour control, system or theme font
* Hides the old theme / Elementor header and footer automatically
* Accessible: skip link, keyboard navigation, focus trap in menus, Escape to close, reduced-motion support
* Footer widget areas, legal menu, copyright with {year} and {site}
* Export, import and reset settings
* Translation ready

== Installation ==

1. Install from Plugins → Add New, or upload the zip and activate it.
2. Go to Appearance → Menus → Manage Locations and assign "DM Header: Primary Menu", "DM Header: Footer Menu" and optionally "DM Header: Footer Legal Menu".
3. Open **DM Header & Footer** in the admin menu. Pick a header and footer design, upload your logo and enter your contact details.
4. Elementor Pro users: in Templates → Theme Builder, remove the display conditions of your old header and footer templates.

== Frequently Asked Questions ==

= My old header still shows. =

Most themes are hidden automatically. If yours is not, go to DM Header & Footer → General and add your theme's header CSS selector (for example `.my-theme-header`) to "Header selectors".

= Can I use a different header on one page? =

Yes. Edit the page and use the "Digital Malayali Header & Footer" box in the sidebar to choose a header design, menu and footer for that page, or hide them.

= How do I make a mega menu? =

Appearance → Menus → open a top-level menu item → "DM mega menu" → choose 2–6 columns. Add child items as column headings and their children as links.

= Does click tracking need Google Analytics? =

Yes. Add your GA4 or Google Tag Manager code (for example in DM Header & Footer → Code & Tracking → Header code). The plugin only sends events to tools already on your page.

= Who can add header and footer code? =

Only users who can post unfiltered HTML (normally administrators). On multisite, only super admins.

= Does it slow down my site? =

No. It loads one small CSS file and one small deferred JavaScript file, uses no jQuery and no icon fonts, and only loads on pages where the header or footer is shown.

= Privacy =

The plugin does not collect, store or send any visitor data and makes no external requests. Click tracking only passes events to Google Analytics or Tag Manager code that you add yourself.

== Screenshots ==

1. Classic header on desktop.
2. Mega menu with columns and link descriptions.
3. Transparent header over a hero section.
4. Mobile header with bottom quick-action bar, and the slide-in mobile menu.
5. CTA + Columns footer.
6. Header design picker in the settings screen.
7. Mobile settings: menu type, quick actions and bottom bar.
8. Code & Tracking: head, body and footer code plus GA4 click tracking.
9. Per-page header design, menu and footer options in the editor.

== Changelog ==

= 2.0.0 =
* First release.

== Upgrade Notice ==

= 2.0.0 =
First release.