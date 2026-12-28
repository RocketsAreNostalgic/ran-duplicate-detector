=== RAN Duplicate Detector ===
Contributors: rocketsarenostalgic
Tags: duplicate title, duplicate posts, editorial, events, custom post types
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.0
<!-- x-release-please-start-version: -->
Stable tag: 0.4.0
<!-- x-release-please-end: -->
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Checks each title as you type, and shows you any content on your site with the same title or a very similar one. Works with custom post types.

== Description ==

RAN Duplicate Detector checks a title as you type it, and shows you anything on your site with the same title or one very like it.

We built it for a touring site that keeps its venues, bookings and shows as custom post types in WordPress. Titles there follow a pattern, such as a venue and its city, or a date and a venue. With hundreds of them, it was easy to add a venue twice or book the same night again, and the plugin has been invaluable. On a blog, it finds the post you forgot you wrote three years ago. In a shop, it finds the "Blue Ceramic Mug, 12 oz" you already sell when someone adds "Ceramic Mug – Blue (12 oz)".

= If your titles follow a pattern =

This suits events, venues, courses, listings and other records. Suppose you already have this show:

> May 12, 2026 – Riverside Theater | Springfield, IL

If someone adds "Riverside Theatre, 12 May 2026", they'll see the first one, even though the spelling, order and punctuation have changed. If they add the same venue for May 13, they won't get a warning, because when both titles have dates, times or other numbers, they have to match.

You can compare a post type only with itself, so a booking named after its venue isn't reported. Titles your site builds from other fields are checked after you save.

= If you write a blog =

This suits a site with years of posts or several writers. Suppose you've already published "How to Make Sourdough Bread". You'll see it again if you start a post called "Sourdough Bread: How to Make It" or "How to Make Sourdough Bread at Home". You can then open the old post and update it, link to it, or carry on.

= Settings =

To begin with, it checks posts and pages, including scheduled ones, and only gives advice. A touring site might add venues, bookings and shows, each compared only with itself. You can:

* choose which post types to check, and which are compared only with themselves.
* include drafts, in case two people write the same thing.
* ask for confirmation before a title that's in use is saved.

You only see posts you're allowed to read. It works in the block editor, where an icon in the toolbar shows the result, and in the Classic Editor, where matches appear below the title.

= Languages =

It ignores small words such as "the" or "und" if WordPress lists them for your language, and spots misspellings in any alphabet with spaces between words. Chinese, Japanese and Thai matching is more basic.

= Privacy =

Titles are compared on your own site, and no other service is contacted.

This plugin is made by [Rockets Are Nostalgic](https://rocketsarenostalgic.com/). We also make [other WordPress plugins](https://wordpress.org/plugins/author/rocketsarenostalgic/).

== Installation ==

1. In **Plugins → Add Plugin**, search for "RAN Duplicate Detector", then install and activate it.
2. Open **Settings → RAN Duplicate Detector**, or **RAN Apps → Duplicate Detector** if you have that menu. On the plugin's own **Settings** tab, choose what to check.

== Frequently Asked Questions ==

= Will it stop me from publishing? =

No. The optional publishing safeguard asks you to confirm before you save a title that's in use. Similar titles only get a warning, and autosaves aren't interrupted. With the safeguard on, other apps that save posts through the WordPress REST API get an error instead of a question, so they can't save a title that's in use.

= What counts as similar? =

Words can be in another order, one title can have extra words, and longer words can have small spelling differences. On an English site, "Growing Tomatoes" also finds "How to Grow Tomatoes". If both titles have numbers, they have to match, so "10 Tips for Better Sleep" won't find "7 Tips for Better Sleep".

It doesn't understand meaning, so "Baking Sourdough at Home" won't find "How to Make Sourdough Bread". Nor does it match different date styles ("May 12, 2026" and "05/12/26") or abbreviations ("IL" and "Illinois").

= Does it find duplicates that are already on my site? =

It doesn't list them. To check a published post, open it and choose **Check for duplicate titles**, or the D button in the Classic Editor.

= Does it check scheduled, pending or private posts? =

Yes, and drafts if you turn that on. By default, authors can't read other people's scheduled or pending posts, but editors can.

= Will it slow down a big site? =

It never runs for visitors, so your public pages aren't affected. In the editor, a check waits until you pause typing. It searches post titles, not their content, and closely compares only the nearest ones. The more posts you have, the longer a check takes, and it also depends on your hosting.

= Does it work on multisite? =

Yes, on one site or the whole network. Each site has its own settings and only checks its own titles.

= What happens to my settings if I delete the plugin? =

They're removed, on every site if you use a network.

== Source code ==

The editor scripts and styles are minified. Their [readable source](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/tree/main/assets/src) is on GitHub. To build them, run `pnpm install`, then `pnpm run build`.

== Screenshots ==

1. A new blog post in the block editor. The warning links to an older post on the same subject.
2. A show in the Classic Editor, with its duplicate below the title.
3. A new product in WooCommerce, with the one that's already in the shop below its name.
4. The settings for a site with venues, bookings and shows.

== Changelog ==

= 0.4.0 =

* Titles are checked automatically, two seconds after you stop typing. You can still use the button.
* Similar titles are found when the words are in another order, there are extra words, a word is misspelled, or a space is missing. On an English site, different word endings are found too.
* Scheduled, pending and private posts are checked, as well as published ones.
* In the block editor, an icon in the toolbar shows the result. In the Classic Editor, there's a button in the title field, and a warning below it.
* The publishing safeguard now covers custom post types, and drafts when you publish them.
* You can choose post types that only appear in the admin. Their titles are only shown to people who can open that list.
* The settings page has a new Overview, with a short video of each editor. The settings are on their own tab.
* If you have two or more of our plugins with a settings page, the pages are together under RAN Apps in the sidebar.
* All the text in the editors can be translated.
* Works with WordPress 6.7 and PHP 8.0 or newer.
* Deleting the plugin removes its settings from every site on a network.

= 0.3.0 =

* Changes to how releases are built. The plugin works the same as before.

= 0.1.0 =

* First release, for the block editor and the Classic Editor.

== Upgrade Notice ==

= 0.4.0 =

Titles are now checked as you type, and more similar titles are found.
