=== FoA Cleaner Extended ===
Contributors: ivans3m
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Optional GitHub companion plugin for the FoA Cleaner block theme adding Markdown (.md) media upload support, the CV / Resume template, and the cv-md/1.1 CV Page Builder.

== Description ==

FoA Cleaner Extended moves optional workflow and content-generation features out of the core FoA Cleaner WordPress.org theme into a clean GitHub-only companion plugin with strictly one-way dependencies (the plugin may depend on the theme; the theme never mentions or depends on the plugin).

**Theme-Independent Features (Active on Any Theme):**

* **Native Markdown Upload MIME Support**: Permits `.md` and `.markdown` (`text/markdown`) uploads in the WordPress Media Library with plain-text UTF-8 safety checks.

**Theme-Dependent Features (Active Only with FoA Cleaner or a Child Theme of FoA Cleaner):**

* **CV / Resume Block Template & Styles**: Registers the `page-cv` (`CV / Resume`) template, the `CV Header & Contact Strip` pattern, the `CV Document` (`is-style-cv`) block style, print-ready A4/Letter CSS, automatic frontend hiding of trailing `## Facts` sections, and `download="cv.md"` attributes.
* **Zero-Dependency CV Page Builder (`cv-md/1.1`)**: Upload a canonical `cv-md/1.1` Markdown file (https://github.com/ivans3m/cv-formatter) and optional companion PDF directly from **Appearance → FoA Cleaner Extended → Extended**. Generates 100% native WordPress core blocks with zero Jetpack dependency — so your CV page stays readable and editable even if the plugin or theme is later deactivated.

If FoA Cleaner (or a child theme of FoA Cleaner) is not installed or active, theme-dependent features are automatically paused without errors while Markdown Media Uploads remains available.

== Installation ==

1. Download `foa-cleaner-extended.zip` from the GitHub Releases page.
2. In WordPress Admin, go to Plugins → Add New → Upload Plugin, install, and activate.
3. Open **Appearance → FoA Cleaner Extended** and switch to the **Extended** tab.

== Frequently Asked Questions ==

= Does FoA Cleaner Extended require Jetpack or any other plugin? =

No. Uploaded `cv-md/1.1` Markdown files are parsed in pure PHP and serialized directly into native WordPress core blocks (`core/group`, `core/heading`, `core/paragraph`, `core/list`, `core/separator`). Existing pages that already use `jetpack/markdown` also remain styled seamlessly.

= Does FoA Cleaner Extended work with child themes of FoA Cleaner? =

Yes. Theme detection checks WordPress's parent template (`get_template()`), `WP_Theme::parent()`, and the parent theme's text domain / version constant, so all theme-dependent features activate automatically for both FoA Cleaner and any child theme of FoA Cleaner.

= What happens if FoA Cleaner is not installed or another theme is active? =

All theme-dependent features (the `page-cv` block template, `CV Document` block style, `CV Header & Contact Strip` pattern, `cv.css`, and the CV Page Builder) are automatically turned off without errors so they never conflict with another theme's design system. Theme-independent **Markdown Media Uploads** (`.md` / `.markdown`) continues working on any theme.

= What happens if I deactivate FoA Cleaner Extended? =

FoA Cleaner continues working completely standalone with zero errors. The admin menu reverts to **Appearance → FoA Cleaner**, and any CV pages you generated remain readable, editable native WordPress core blocks.

= How does Markdown media upload work? =

When active, the plugin permits `.md` and `.markdown` (`text/markdown`) uploads for users with the `upload_files` capability after verifying plain-text UTF-8 content without binary NUL bytes.

== Changelog ==

= 1.1.2 =
* Verified and updated `Tested up to` compatibility for WordPress 7.2.

= 1.1.1 =
* Hardened CV Markdown HTML sanitization to strip executable `<script>`/`<style>` blocks with contents and all raw HTML tags (including `<img onerror>`, `<details ontoggle>`, etc.) while preserving fenced/inline code spans, CommonMark autolinks, and `<` comparisons.
* Rewrote HTML-to-Markdown export using `DOMDocument` for accurate inline multi-backtick code spans, language-tagged fenced code blocks, multi-paragraph blockquotes with `<cite>`, nested lists, GFM tables, and `<figure>/<figcaption>`.
* Improved `/llms.txt` HTTP caching (cleared 404 `no-cache` headers and set `Cache-Control: public, max-age=3600`), honored `foa_cleaner_ext_markdown_post_types`, avoided running `the_content` per listed post, flushed cache on `transition_post_status`/`untrashed_post`, deferred Copy MD inline payload to `wp_footer` with cross-theme fallback, and invalidated cached CV Markdown source on manual Block Editor edits.
* Fixed CV in-place update modal capability check for editors (`edit_post`), validated/recovered legacy v1.0.0 PDF attachments, and aligned `option_page_capability` to `edit_theme_options`.

= 1.1.0 =
* Added **Update from Markdown** in-place CV re-sync preserving the existing CV page ID, slug, publish status, and menu links (with option to keep or replace the companion PDF and automatic cleanup of replaced attachments).
* Added opt-in **Markdown Export & AI Discovery** panel in Appearance > FoA Cleaner Extended: `?format=md` CommonMark endpoint with YAML frontmatter & `<link rel="alternate">`, cached `/llms.txt` discovery index, and optional single-post "Copy MD" button.
* Hardened AJAX capability checks, fixed double-escaped CV summary titles, added CommonMark autolinks, nested lists, blockquotes, and fenced code blocks to the CV Markdown parser, and cleaned up orphaned uploads on error.
* Added `load_plugin_textdomain()` on `init` and generated `languages/foa-cleaner-extended.pot`.
* Updated `Tested up to` to WordPress 7.1.

= 1.0.0 =
* Initial release extracted from FoA Cleaner.
* Added native `.md` / `.markdown` (`text/markdown`) Media Library upload support with UTF-8 plain-text verification.
* Converted CV Page Builder to emit pure WordPress core blocks (headings, paragraphs, unordered & ordered lists, separators) with zero Jetpack Markdown dependency and sanitized source storage.
* Registered `page-cv` block template via WordPress 6.7+ `register_block_template()` with full WordPress 6.6 lookup fallback.
* Integrated cleanly as the **Extended** tab inside **Appearance → FoA Cleaner** (renaming the menu to **FoA Cleaner Extended** while active).
