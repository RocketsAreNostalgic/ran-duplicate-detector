=== RAN Duplicate Detector ===
Contributors: rocketsarenostalgic
Tags: duplicate, editorial, posts, pages, gutenberg
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.0
<!-- x-release-please-start-version: -->
Stable tag: 0.3.0
<!-- x-release-please-end: -->
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An editorial safeguard that finds exact and likely duplicate titles before they become duplicate content.

== Description ==

RAN Duplicate Detector helps editors spot an existing title while creating or updating WordPress content. It works with the block editor and the Classic Editor, and checks only posts the current editor is allowed to read.

Titles are checked automatically, shortly after an editor stops typing or a save changes the title, and a warning appears only if there is a match. An icon shows how the check went: in the top toolbar of the block editor, or inside the title field in the Classic Editor. A **Check for duplicate titles** button runs the check again at any time.

Exact title matches are listed before possible matches. A possible match can have extra words or a small spelling difference, or on an English site another word ending, such as "Growing" and "Grow". But its numbers have to agree, so the same venue on another date isn't reported. Possible matches are always advisory. If enabled in Settings, an exact match asks the editor for an intentional one-time confirmation before a deliberate save; it never blocks an autosave.

Choose which public post types to check, optionally keep selected types isolated from other content types, and optionally include readable drafts to avoid parallel editorial work.

== Installation ==

1. Upload the complete plugin ZIP through **Plugins > Add New > Upload Plugin**, or install the `ran-duplicate-detector` folder in the normal WordPress plugins directory.
2. Activate **RAN Duplicate Detector** through the Plugins screen.
3. Open **Settings > RAN Duplicate Detector** and choose the public post types to check.
4. When needed, enable the publishing safeguard and readable-draft checks.

== Frequently Asked Questions ==

= Does this stop every duplicate automatically? =

No. Possible matches always warn rather than block. Exact-title confirmation is optional and an editor can deliberately continue when the duplicate is intentional.

= Which content can I see in a match? =

Only content that your WordPress account can read. A candidate links to its editor only when you can edit it.

= Can it check drafts? =

Yes. Enable **Include drafts you can access** in Settings. Published, scheduled, pending and private posts are always checked. Revisions and anything in the trash never are.

= Does it work with the Classic Editor? =

Yes. Titles are checked automatically there too, with matches below the title and a D button on the end of the title field to check again, and the optional exact-match safeguard uses the same explicit confirmation flow.

= Does it work on a multisite network? =

Yes, activated on one site or on all of them. Each site has its own settings, and titles are only compared within one site.

If a site has settings from the older Duplicate Detector plugin, its post type choices are imported once. After network activation, this happens the first time someone opens that site's dashboard.

= What happens to my settings if I delete the plugin? =

They are removed, on every site if you use a network. Settings from the older Duplicate Detector plugin stay in place.

== Changelog ==

= 0.1.0 =

* Initial RAN Duplicate Detector release with block-editor and Classic Editor support.
* Adds configurable title scope, advisory possible matches, and an optional exact-match publishing safeguard.

== Upgrade Notice ==

= 0.1.0 =

Initial release.
