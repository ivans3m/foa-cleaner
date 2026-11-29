=== FoA Cleaner Extended ===
Contributors: ivans3m
Requires at least: 6.6
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Optional GitHub companion plugin for the FoA Cleaner block theme adding Markdown (.md) media upload support, the CV / Resume template, and the cv-md/1.1 CV Page Builder.

== Description ==

FoA Cleaner Extended moves optional workflow and content-generation features out of the core FoA Cleaner WordPress.org theme into a clean companion plugin:

* **Native Markdown Upload MIME Support**: Permits `.md` and `.markdown` (`text/markdown`) uploads in the WordPress Media Library with plain-text UTF-8 safety checks.
* **CV / Resume Block Template & Styles**: Registers the `page-cv` (`CV / Resume`) template, the `CV Header & Contact Strip` pattern, the `CV Document` (`is-style-cv`) block style, print-ready A4/Letter CSS, automatic frontend hiding of trailing `## Facts` sections, and `download="cv.md"` attributes.
* **Zero-Dependency CV Page Builder (`cv-md/1.1`)**: Upload a canonical `cv-md/1.1` Markdown file (https://github.com/ivans3m/cv-formatter) and optional companion PDF directly from **Appearance → FoA Cleaner Extended → Extended**. Generates 100% native WordPress core blocks with zero Jetpack dependency — so your CV page stays readable and editable even if the plugin is later deactivated.

== Installation ==

1. Download `foa-cleaner-extended.zip` from the GitHub Releases page.
2. In WordPress Admin, go to Plugins → Add New → Upload Plugin, install, and activate.
3. Open **Appearance → FoA Cleaner Extended** and switch to the **Extended** tab.

== Frequently Asked Questions ==

= Does FoA Cleaner Extended require Jetpack or any other plugin? =

No. Uploaded `cv-md/1.1` Markdown files are parsed in pure PHP and serialized directly into native WordPress core blocks (`core/group`, `core/heading`, `core/paragraph`, `core/list`, `core/separator`). Existing pages that already use `jetpack/markdown` also remain styled seamlessly.

= What happens if I deactivate FoA Cleaner Extended? =

FoA Cleaner continues working completely standalone with zero errors. The admin menu reverts to **Appearance → FoA Cleaner**, and any CV pages you generated remain readable, editable native WordPress core blocks.

= How does Markdown media upload work? =

When active, the plugin permits `.md` and `.markdown` (`text/markdown`) uploads for users with the `upload_files` capability after verifying plain-text UTF-8 content without binary NUL bytes.

== Changelog ==

= 1.0.0 =
* Initial release extracted from FoA Cleaner.
* Added native `.md` / `.markdown` (`text/markdown`) Media Library upload support with UTF-8 plain-text verification.
* Converted CV Page Builder to emit pure WordPress core blocks (headings, paragraphs, unordered & ordered lists, separators) with zero Jetpack Markdown dependency and sanitized source storage.
* Registered `page-cv` block template via WordPress 6.7+ `register_block_template()` with full WordPress 6.6 lookup fallback.
* Integrated cleanly as the **Extended** tab inside **Appearance → FoA Cleaner** (renaming the menu to **FoA Cleaner Extended** while active).
