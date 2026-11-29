=== FoA Cleaner ===
Contributors: ivans3m
Requires at least: 6.6
Tested up to: 6.8
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A universal, minimalistic WordPress block theme built on Clean Design principles: self-hosted Geist and DM Sans typography, signature FoA Blue accents, built-in light and dark modes, editorial reading polish, and seamless optional Vibetiles compatibility.

== Description ==

FoA Cleaner is a restraint-first WordPress block theme crafted for SaaS product pages, long-form personal writing, and studio portfolios.

* **100% Native Core Blocks**: Every layout pattern and template uses standard WordPress blocks with zero proprietary shortcodes or theme-locked custom blocks.
* **Self-Hosted Variable Typography**: Bundles SIL OFL 1.1 variable .woff2 fonts — Geist (display & headings), DM Sans (body & overlines), and Geist Mono (metadata & code) — with zero third-party font CDN requests.
* **Built-In FOUC-Free Light & Dark Mode**: Includes a minimal Lucide Sun/Moon switcher in the sticky top header, respects visitor OS preferences, and yields automatically when Vibetiles is active.
* **24 Clean Design Block Patterns**: Built with generous whitespace, 1px hairline grids, and zero floating shadow clutter — Bold Display Hero, Centered SaaS Hero, Spec Strip, Big Stats Grid (monumental borderless numerals), Dark Principles Band (hairline-divided columns), Feature Cards Grid (unified 3×2 hairline matrix), Portfolio Grid, Dynamic Portfolio Query Grid, Portfolio Index List, Portfolio Editorial Gallery, Portfolio Full-Bleed Showcase Strip, Portfolio Image Series (Photo Essay), Portfolio Video Case Study, Portfolio Motion Reel & Video Grid, Case Study Layout, Side-by-Side Comparison Table, Editorial Pull Quote, Testimonials (hairline-divided editorial quotes), Three-Tier Pricing (unified hairline matrix), Native FAQ Accordion, Latest Posts Grid (borderless hairline-anchored cards), Chronological Yearly Archive, CV Header & Contact Strip, and Dark Closing CTA.
* **4 Curated Global Style Variations**: Default Clean Light (with FoA Blue `#2463EB`), Swiss Ink, Warm Paper, Midnight Slate (native dark-first), and Forest Studio.
* **Editorial & Reading Polish**: Conditional copy-to-clipboard buttons on code blocks, single-post Focus Mode with a 1px reading progress bar, Auto-Generated Table of Contents (`Long posts only` / `Always on` / `Off` in Appearance > FoA Cleaner with sticky 1520px+ margin rail and collapsible mobile card), chronological Yearly Archive, Wide Page (`1200px`), and print-ready CV / Resume (`page-cv`, styled for `cv-md/1.1` Markdown & native blocks) custom page templates, and Post Format cards (Aside, Quote, Link, Status).
* **Portfolio & Optional Companion Integrations**: Includes native Case Study, Portfolio: Image Series, and Portfolio: Video / Motion page/project templates plus base, gallery, photo-essay, and video/motion portfolio patterns with zero plugins required, plus a non-intrusive Recommended Companion Plugins panel (Vibetiles, Jetpack, and WooCommerce) under Appearance > FoA Cleaner with read-only Jetpack Portfolio and Jetpack Markdown (for CV) status indicators linking directly to Jetpack Settings → Writing and a built-in Create/Edit CV Page Markdown importer (supporting the canonical `cv-md/1.1` format at https://github.com/ivans3m/cv-formatter, optional companion PDF with a subtle `Download CV.md` link beneath it, or a `Download CV.MD` primary button when no PDF is attached).
* **Optional WooCommerce Support**: Zero hard dependency — when WooCommerce is active, FoA Cleaner automatically declares WooCommerce + product gallery support, enqueues conditional Clean Design assets (`assets/css/woocommerce.css` and `assets/js/woocommerce-cart.js`), adds a live-updating header cart icon (automatically yielding if WooCommerce's Mini-Cart block is placed in the header, and filterable via `foa_cleaner_show_header_cart`), preserves the full site header and footer on Checkout, and styles both modern WooCommerce Blocks and classic/shortcode templates across product grids, single product pages, cart & mini-cart, checkout & order confirmation, and My Account, with full Light/Dark mode, Global Style Variation, Vibetiles, and RTL support.
* **Progressive Micro-Animations**: Subtle IntersectionObserver scroll-reveal transitions enabled by default, with an easy opt-out under Appearance > FoA Cleaner (or via the `foa_cleaner_enable_motion` filter) and automatic `prefers-reduced-motion` support.
* **Vibetiles Ready (Optional)**: Zero hard dependency, full Guest Mode palette and dark-mode coexistence out of the box using Vibetiles' built-in styles, plus a 1-click **Vibetiles Site Default & Rollback** panel in Appearance > FoA Cleaner so admins can publish any Vibetiles look site-wide and safely soft-rollback to FoA Cleaner's Clean Design Light default while keeping saved Vibetiles styles intact.

== Installation ==

1. In your WordPress admin panel, go to Appearance > Themes and click "Add New".
2. Upload the `foa-cleaner.zip` archive (or search for "FoA Cleaner" once listed in the WordPress.org directory).
3. Click "Install Now" and then "Activate".
4. Customize navigation, header CTA, footer, templates, and Global Style Variations under Appearance > Editor.
5. Configure the default color mode (Auto / Light / System / Dark) and micro-animations toggle under Appearance > FoA Cleaner.

== Frequently Asked Questions ==

= Does FoA Cleaner require any plugins? =

No. Every template, pattern, light/dark switcher, Focus Mode control, copy-code button, and Yearly Archive works completely standalone on WordPress 6.6+. Optional integration with the free Vibetiles plugin activates automatically if installed.

= How do I create a Yearly Archive page? =

Create a new Page, assign the "Yearly Archive" template in the Page sidebar (or insert the "Chronological Yearly Archive" pattern), and publish.

= How do I turn off scroll-reveal animations? =

Go to Appearance > FoA Cleaner and uncheck "Enable subtle scroll-reveal and interaction micro-animations", or return `false` from the `foa_cleaner_enable_motion` PHP filter. Visitors with reduced motion enabled in their operating system always receive static rendering automatically.

= How do I enable Jetpack Portfolio Projects and Markdown in this block theme? =

Go to Appearance > FoA Cleaner. From the Recommended Companion Plugins panel (or the inline Install/Activate Jetpack link), install and activate Jetpack, then follow the direct links to Jetpack Settings → Writing to enable Portfolios and/or Markdown (for CV and documentation pages). Appearance > FoA Cleaner displays their live status without modifying Jetpack's options. Without Jetpack, you can build portfolios natively using Pages, the "Case Study" page template, and FoA Cleaner's portfolio patterns.

= How do I create a CV page from Markdown? =

Enable Jetpack and turn on Markdown in Jetpack Settings → Writing. The inline "Create CV Page" panel under Appearance > FoA Cleaner unlocks automatically: upload a UTF-8 `cv-md/1.1` Markdown file (see the canonical format specification at https://github.com/ivans3m/cv-formatter; if `.md` uploads are disabled by server settings, upload a `.txt` file instead) and an optional companion PDF, and FoA Cleaner generates a Draft `/cv/` page with the CV / Resume template, populated CV Header, and Jetpack Markdown body. A sanitized public copy (with trailing `## Facts` notes stripped) is registered in the WordPress Media Library using `.md` when permitted or `.txt` otherwise without altering upload MIME rules, and the header link uses `download="cv.md"` so visitors always download `cv.md`. When a PDF is uploaded, the header renders a "Download PDF" button with a subtle "Download CV.md" link directly beneath it so both visitors and AI agents can download the Markdown file. If no PDF is uploaded, the button itself becomes "Download CV.MD" with no second link. Once created, the panel switches to "Edit CV Page" with Publish, Preview/View, Edit, and Delete (Move to Trash) controls.

= Does FoA Cleaner support WooCommerce? =

Yes. WooCommerce is strictly optional and listed in the Recommended Companion Plugins panel under Appearance > FoA Cleaner. When WooCommerce is inactive, zero WooCommerce styles, scripts, or hooks are loaded. When activated, FoA Cleaner automatically enables WooCommerce and product gallery support, adds a live-updating cart icon to the site header (filterable via `foa_cleaner_show_header_cart` and automatically hidden if you add WooCommerce's native Mini-Cart block), keeps the full site header and footer on Checkout, and loads Clean Design styling covering both WooCommerce Blocks and classic/shortcode templates for product grids, single product pages, cart and mini-cart, checkout, order confirmation, and My Account — with full Light/Dark mode, Global Style Variation, Vibetiles, and RTL support.

= Does FoA Cleaner load fonts from Google Fonts? =

No. Geist, DM Sans, and Geist Mono are self-hosted directly inside `assets/fonts/webfonts/` under the SIL Open Font License 1.1.

= Is FoA Cleaner translation-ready and RTL-ready? =

Yes. All user-facing strings use the `foa-cleaner` text domain, are cataloged in `languages/foa-cleaner.pot` (496 strings), and ship with 12 complete precompiled `.po`/`.mo` translations (`ar`, `de_DE`, `es_ES`, `fr_FR`, `it_IT`, `ja`, `nl_NL`, `pl_PL`, `pt_BR`, `ru_RU`, `sv_SE`, `tr_TR`). All directional layout rules use CSS Logical Properties alongside a dedicated `rtl.css` stylesheet loaded automatically on both frontend and editor for right-to-left locales.

== Changelog ==

= 1.0.0 =
* Initial public release.
* Full Site Editing (`theme.json` v3) design system with Clean Design Light palette and signature `foa-blue` (`#2463EB`) accent.
* Self-hosted Geist, DM Sans, and Geist Mono variable fonts (SIL OFL 1.1).
* Standalone FOUC-free Light/Dark mode switcher with Appearance > FoA Cleaner defaults and automatic Vibetiles coexistence.
* 18 block templates including Front Page, Home, Single, Page, Page (No Title / Full Canvas), Wide Page, Yearly Archive, CV / Resume, Case Study, Portfolio Image Series, Portfolio Video / Motion, Archive, Search, Index, 404, and optional Jetpack Portfolio templates.
* 24 insertable Clean Design core-block patterns and 15 core block styles.
* 4 curated Global Style Variations: Swiss Ink, Warm Paper, Midnight Slate, and Forest Studio.
* Conditional copy-code button, single-post Focus Mode, 1px reading progress bar, Post Format cards, and progressive micro-animations.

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
