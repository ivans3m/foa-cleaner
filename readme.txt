=== FoA Cleaner ===
Contributors: ivans3m
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A universal, minimalistic WordPress block theme built on Clean Design principles: self-hosted Geist and DM Sans typography, signature FoA Blue accents, built-in light and dark modes, editorial reading polish, and seamless optional Vibetiles compatibility.

== Description ==

FoA Cleaner is a restraint-first WordPress block theme crafted for SaaS product pages, long-form personal writing, and studio portfolios.

* **100% Native Core Blocks**: Every layout pattern and template uses standard WordPress blocks with zero proprietary shortcodes or theme-locked custom blocks.
* **Self-Hosted Variable Typography**: Bundles SIL OFL 1.1 variable .woff2 fonts — Geist (display & headings), DM Sans (body & overlines), and Geist Mono (metadata & code) — with zero third-party font CDN requests.
* **Built-In FOUC-Free Light & Dark Mode**: Includes a minimal Lucide Sun/Moon switcher in the sticky top header, respects visitor OS preferences, and yields automatically when Vibetiles is active.
* **28 Clean Design Block Patterns (Including 4 Full-Page Starters)**: Built with generous whitespace, 1px hairline grids, and zero floating shadow clutter — Bold Display Hero, Centered SaaS Hero, Spec Strip, Big Stats Grid (monumental borderless numerals), Dark Principles Band (hairline-divided columns), Feature Cards Grid (unified 3×2 hairline matrix), Portfolio Grid, Dynamic Portfolio Query Grid, Portfolio Index List, Portfolio Editorial Gallery, Portfolio Full-Bleed Showcase Strip, Portfolio Image Series (Photo Essay), Portfolio Video Case Study, Portfolio Motion Reel & Video Grid, Case Study Layout, Side-by-Side Comparison Table, Editorial Pull Quote, Testimonials (hairline-divided editorial quotes), Three-Tier Pricing (unified hairline matrix), Native FAQ Accordion, Latest Posts Grid (borderless hairline-anchored cards), Chronological Yearly Archive, Changelog / Release Notes Timeline, Dark Closing CTA, plus 4 full-page starter compositions for the Page Creation modal (SaaS Product Launch, Studio Portfolio Index, Changelog & Releases, About & Editorial Manifesto).
* **4 Curated Global Style Variations**: Default Clean Light (with FoA Blue `#2463EB`), Swiss Ink, Warm Paper, Midnight Slate (native dark-first), and Forest Studio.
* **Editorial & Reading Polish**: Conditional copy-to-clipboard buttons on code blocks, single-post Focus Mode with a 1px reading progress bar, Auto-Generated Table of Contents (`Long posts only` / `Always on` / `Off` in Appearance > FoA Cleaner with sticky 1520px+ margin rail and collapsible mobile card), chronological Yearly Archive and Wide Page (`1200px`) custom page templates, and Post Format cards (Aside, Quote, Link, Status).
* **Portfolio & Optional Companion Integrations**: Includes native Case Study, Portfolio: Image Series, and Portfolio: Video / Motion page/project templates plus base, gallery, photo-essay, and video/motion portfolio patterns with zero plugins required, plus a read-only Recommended Companion Plugins panel (Vibetiles, Jetpack, and WooCommerce) under Appearance > FoA Cleaner with a read-only Jetpack Portfolio status indicator linking directly to Jetpack Settings → Writing.
* **Optional WooCommerce Support**: Zero hard dependency — when WooCommerce is active, FoA Cleaner automatically declares WooCommerce + product gallery support, enqueues conditional Clean Design assets (`assets/css/woocommerce.css` and `assets/js/woocommerce-cart.js`), adds a live-updating header cart icon (automatically yielding if WooCommerce's Mini-Cart block is placed in the header, and filterable via `foa_cleaner_show_header_cart`), preserves the full site header and footer on Checkout, and styles both modern WooCommerce Blocks and classic/shortcode templates across product grids, single product pages, cart & mini-cart, checkout & order confirmation, and My Account, with full Light/Dark mode, Global Style Variation, Vibetiles, and RTL support.
* **Progressive Micro-Animations**: Subtle IntersectionObserver scroll-reveal transitions enabled by default, with an easy opt-out under Appearance > FoA Cleaner (or via the `foa_cleaner_enable_motion` filter) and automatic `prefers-reduced-motion` support.
* **Vibetiles Ready (Optional)**: Zero hard dependency, full Guest Mode palette and dark-mode coexistence out of the box using Vibetiles' built-in styles, plus a read-only Vibetiles status indicator under Appearance > FoA Cleaner linking directly to the Live Customizer.

== Installation ==

1. In your WordPress admin panel, go to Appearance > Themes and click "Add New".
2. Search for "FoA Cleaner" in the WordPress.org Theme Directory (https://wordpress.org/themes/foa-cleaner/), or upload the `foa-cleaner.zip` archive via "Upload Theme".
3. Click "Install" and then "Activate".
4. Customize navigation, header CTA, footer, templates, and Global Style Variations under Appearance > Editor.
5. Configure the default color mode (Auto / Light / System / Dark) and micro-animations toggle under Appearance > FoA Cleaner.

== Frequently Asked Questions ==

= Does FoA Cleaner require any plugins? =

No. Every template, pattern, light/dark switcher, Focus Mode control, copy-code button, and Yearly Archive works completely standalone on WordPress 6.6+. Optional integration with the free Vibetiles plugin activates automatically if installed.

= How do I create a Yearly Archive page? =

Create a new Page, assign the "Yearly Archive" template in the Page sidebar (or insert the "Chronological Yearly Archive" pattern), and publish.

= How do I turn off scroll-reveal animations? =

Go to Appearance > FoA Cleaner and uncheck "Enable subtle scroll-reveal and interaction micro-animations", or return `false` from the `foa_cleaner_enable_motion` PHP filter. Visitors with reduced motion enabled in their operating system always receive static rendering automatically.

= How do I enable Jetpack Portfolio Projects in this block theme? =

Install and activate Jetpack from WordPress Plugins, then enable Portfolios under Jetpack Settings → Writing (Custom content types → Portfolios). Appearance > FoA Cleaner displays its live status without modifying Jetpack's options. Without Jetpack, you can build portfolios natively using Pages, the "Case Study" page template, and FoA Cleaner's portfolio patterns.

= Does FoA Cleaner support WooCommerce? =

Yes. WooCommerce is strictly optional and listed in the Recommended Companion Plugins panel under Appearance > FoA Cleaner. When WooCommerce is inactive, zero WooCommerce styles, scripts, or hooks are loaded. When activated, FoA Cleaner automatically enables WooCommerce and product gallery support, adds a live-updating cart icon to the site header (filterable via `foa_cleaner_show_header_cart` and automatically hidden if you add WooCommerce's native Mini-Cart block), keeps the full site header and footer on Checkout, and loads Clean Design styling covering both WooCommerce Blocks and classic/shortcode templates for product grids, single product pages, cart and mini-cart, checkout, order confirmation, and My Account — with full Light/Dark mode, Global Style Variation, Vibetiles, and RTL support.

= Does FoA Cleaner load fonts from Google Fonts? =

No. Geist, DM Sans, and Geist Mono are self-hosted directly inside `assets/fonts/webfonts/` under the SIL Open Font License 1.1.

= Is FoA Cleaner translation-ready and RTL-ready? =

Yes. All user-facing strings use the `foa-cleaner` text domain, are cataloged in `languages/foa-cleaner.pot` (436 strings), and ship with 12 complete precompiled `.po`/`.mo`/`.l10n.php` translations (`ar`, `de_DE`, `es_ES`, `fr_FR`, `it_IT`, `ja`, `nl_NL`, `pl_PL`, `pt_BR`, `ru_RU`, `sv_SE`, `tr_TR`). All directional layout rules use CSS Logical Properties alongside a dedicated `rtl.css` stylesheet loaded automatically on both frontend and editor for right-to-left locales.

== Changelog ==

= 1.1.2 =
* Verified and updated compatibility for WordPress 7.2, WooCommerce 11.4, Vibetiles 0.60, and Jetpack 16.5.
* Improved Quick Search (`Cmd/Ctrl+K` and `/`) coexistence with Vibetiles 0.59+ / 0.60 by yielding automatically when Vibetiles' customizer or reader panel is open.
* Preserved FoA Cleaner's sticky frosted-glass `.foa-site-header` and hairline `.foa-site-footer` classes across WooCommerce's block templates (Shop, Product, Cart, Checkout).

= 1.1.1 =
* Removed redundant base declarations in `style.css` and `editor-style.css` (plus added concrete CSS fallbacks in `styles/blocks/*.json`) so Site Editor Global Styles edits to JSON block style variations take full effect with accurate sidebar color swatches.
* Updated `templates/page.html` and `templates/page-changelog.html` so `alignfull` and `alignwide` blocks span cleanly without being trapped in narrow containers, refined starter pattern `Template Types` metadata, and prevented duplicate `<h1>` headings in `page-about-manifesto.php`.
* Improved accessibility & keyboard ergonomics: natural Tab order in Focus Mode reading preferences, consistent `rem`-based narrow measure aligned across all text sizes, `Cmd/Ctrl+Shift+K` / typing-target / open-modal guards and `:focus-within` ring on Quick Search, and strict `prefers-reduced-motion` respect for pure-CSS `<details>` accordions.
* Improved desktop TOC wide-block collision detection (including `alignwide` featured images and nested wide blocks) and preserved Unicode combining marks (`\p{M}`) in non-Latin TOC anchor IDs.
* Gated `<meta name="theme-color">` output when Vibetiles is active so mobile browser chrome never freezes to a static light color.
* Hardened WooCommerce split CSS (editor parity for `woocommerce-header.css`, Mini-Cart drawer dark-mode rules on non-shop pages, broader classic shortcode detection, and cart count diff tracking in `woocommerce-cart.js`) and aligned `option_page_capability` to `edit_theme_options`.
* Tightened GitHub Actions CI permissions (`contents: read` at workflow level, `contents: write` scoped strictly to the release job).

= 1.1.0 =
* Modernized for WordPress 6.8–7.1 (while keeping `Requires at least: 6.6`): pinned `theme.json` schema to 7.1, added native form element (`textInput`, `select`) and `:focus-visible` styles, and added progressive Clean Design styling for `core/accordion`, `core/post-time-to-read`, `core/footnotes`, and `core/icon`.
* Migrated 10 core block styles to native `theme.json` v3 JSON Block Style Variations (`styles/blocks/*.json`) for Site Editor Global Styles & Style Book parity.
* Split block-specific CSS into granular `assets/css/blocks/*.css` stylesheets loaded on demand via `wp_enqueue_block_style()`, and split WooCommerce CSS so non-shop pages only load the lightweight header-cart stylesheet.
* Added progressive Cross-Document View Transitions (`@view-transition`), Speculative Loading (`document.prerendering`) reveal coordination, pure-CSS smooth `<details>` (`interpolate-size`), and compositor scroll-driven reading progress bar.
* Added dynamic `<meta name="theme-color">` browser chrome syncing across light, dark, and Global Style Variations.
* Added Focus Mode Reading Preferences micro-popover (`Aa`: line width, text size, Sans/Serif typeface), Command-style Quick Search overlay (`/` or `Cmd/Ctrl+K`, toggleable in Appearance > FoA Cleaner), native Lightbox EXIF-style caption polish, Changelog / Releases template & timeline pattern, and 4 Full-Page Starter patterns for the Page Creation modal.
* Fixed non-Latin (Arabic, Russian, Japanese) TOC anchor IDs, fixed desktop TOC rail overlap with wide/full blocks, preserved Global Style Variation brand accents in Dark Mode (including Swiss Ink dark-band button contrast), fixed Hero H1 LCP visibility and print reveal safeguards, enabled Page excerpts for portfolio templates, fixed CJK reading time and nested query loops, fixed double-escaped titles in Yearly Archive & Blog Header, fixed undefined `--sans` mobile submenu font variable and RTL padding, fixed Multisite-safe icons in `features-grid.php`, scoped `data-foa-motion="off"` so third-party spinners continue working, deduplicated WooCommerce cart REST sync, and added Vibetiles dark-first opposite-side sync.
* Refreshed all 12 translation packs (436/436 strings) and bundled WordPress 6.5+ `.l10n.php` Performant Translations.

= 1.0.0 =
* Initial public release.
* Full Site Editing (`theme.json` v3) design system with Clean Design Light palette and signature `foa-blue` (`#2463EB`) accent.
* Self-hosted Geist, DM Sans, and Geist Mono variable fonts (SIL OFL 1.1).
* Standalone FOUC-free Light/Dark mode switcher with Appearance > FoA Cleaner defaults (Auto / Light / System / Dark) and automatic Vibetiles coexistence.
* 17 block templates including Front Page, Home, Single, Page, Page (No Title / Full Canvas), Wide Page, Yearly Archive, Case Study, Portfolio Image Series, Portfolio Video / Motion, Archive, Search, Index, 404, and optional Jetpack Portfolio templates.
* 23 insertable Clean Design core-block patterns and 14 core block styles.
* 4 curated Global Style Variations: Swiss Ink, Warm Paper, Midnight Slate, and Forest Studio.
* Conditional copy-code button, single-post Focus Mode, 1px reading progress bar, on-demand Auto-Generated Table of Contents (`1520px+` sticky margin rail & collapsible mobile card), Post Format cards, and progressive micro-animations.
* Optional zero-dependency WooCommerce styling (Blocks + Classic) with live Store API header cart badge and full RTL support across 12 bundled translations.

== Copyright ==

FoA Cleaner WordPress Theme, Copyright 2026 Ivan Diuldia (https://ivan.diuldia.com).
FoA Cleaner is distributed under the terms of the GNU General Public License v2 or later.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

FoA Cleaner bundles the following third-party resources:

Geist & Geist Mono
Copyright 2024 The Geist Project Authors (https://github.com/vercel/geist-font)
License: SIL Open Font License, Version 1.1 (assets/fonts/GEIST-OFL.txt, assets/fonts/GEISTMONO-OFL.txt)
Source: https://github.com/vercel/geist-font

DM Sans
Copyright 2014 The DM Sans Project Authors (https://github.com/googlefonts/dm-fonts)
License: SIL Open Font License, Version 1.1 (assets/fonts/DMSANS-OFL.txt)
Source: https://github.com/googlefonts/dm-fonts

Lucide Icons (inline SVG paths)
Copyright (c) for portions of Lucide are held by Cole Bemis 2013-2022 as part of Feather (MIT). All other copyright (c) for Lucide are held by Lucide Contributors 2022.
License: ISC License (https://lucide.dev/license)
Source: https://lucide.dev
