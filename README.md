![RAN Duplicate Detector. Checks each title as you type.](https://raw.githubusercontent.com/RocketsAreNostalgic/ran-duplicate-detector/main/wordpress-org/assets/banner-1544x500.png)

# RAN Duplicate Detector

**Overview** · Rockets Are Nostalgic

---

RAN Duplicate Detector tells you when a title is already in use, before you publish a second page or post with the same name. It works in the block editor and the Classic Editor.

It looks for exact matches first, then for similar titles. You only see posts that you're allowed to read.

For example, if you type the title "Summer Show", you might see:

```text
Whoa there!

This title is already in use:
  • Summer Show (Post, Published)

Very similar titles:
  • Summer Show Opening Night (Page, Published)
```

Each title links to its editor, if you can edit it.

## What you need

- WordPress 6.7 or newer.
- PHP 8.0 or newer.

## Install

1. Download `ran-duplicate-detector-<version>.zip` from [Releases](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/releases). Don't use GitHub's **Source code** archives.
2. In WordPress, open **Plugins → Add Plugin → Upload Plugin**, upload the ZIP, and activate **RAN Duplicate Detector**.
3. Open **Settings → RAN Duplicate Detector**, or **RAN Apps → Duplicate Detector** if you have that menu. **Overview** has a short video of each editor. On the **Settings** tab, choose the post types to check.

The plugin doesn't update itself. To update, upload the ZIP from a newer release the same way, and let WordPress replace the installed version. Your settings are kept.

## Use

Write your title as usual. The plugin checks it two seconds after you stop typing, and only interrupts you if it finds a match. An unpublished post is also checked when you open it. A published post is only checked once its title changes.

Some sites build titles from other fields, such as a venue and a date. The plugin checks those after the save that changes the title.

**In the block editor,** the plugin has an icon in the top toolbar: a D with two ditto marks. A spinner takes its place during a check. Then it shows a green tick if the title is free, and a red exclamation mark if something matches. A match also shows a warning above the title, which you can dismiss, and appears again on the pre-publish screen. Choose the icon to open a panel with the result. On a small screen, open the panel from the editor's Options menu instead, where newer WordPress versions list it under **Panels**.

**In the Classic Editor,** matches appear below the title. An icon inside the title field shows how the check went: a green tick if the title is free, a red exclamation mark if something matches, and a yellow question mark if a new or changed title hasn't been checked yet.

To check again, or to confirm that a title is free, choose **Check for duplicate titles**. In the block editor, the button is in the post summary in the sidebar, and in the plugin's panel. A light on the button is green if the title is free, red if something matches, and yellow if the title hasn't been checked yet. In the Classic Editor, it's the **D** button on the end of the title field.

Out of the box, the plugin checks posts and pages that are published, scheduled, pending or private, and only gives advice. In Settings you can:

- choose other post types, including those that only appear in the admin.
- compare a post type only with itself. Choose this if one type uses another's titles, such as bookings named after their venue.
- include drafts that you can read.
- turn on the publishing safeguard, which asks you to confirm before you save an exact duplicate. It never stops an autosave.

If the site has settings from the older Duplicate Detector plugin, their post types are copied once, when you activate this plugin.

## Leave out some matches

Developers can remove matches that aren't duplicates on their site, such as translations with the same name, or a show that was cancelled:

```php
add_filter(
	'ran_duplicate_detector_matches',
	function ( $matches, $title, $post_type, $post_id ) {
		return array_filter( $matches, fn( $match ) => ! has_term( 'cancelled', 'show_status', $match['id'] ) );
	},
	10,
	4
);
```

Each match has an `id`, `title`, `type`, `status`, `details` (such as "(Post, Scheduled)"), `match` (`exact` or `possible`), `edit_url` and `view_url`. The warning and the publishing safeguard use the same list, so a match you remove never needs confirmation. Only remove matches: ones you add skip the check that the person can read them.

## Limits worth knowing first

- **Similar titles:** one title can have extra words, and longer words can have small spelling differences, as long as one word starts with the same four letters. A missing space or hyphen usually doesn't matter, so "12oz" finds "12 oz". An existing title of one word, such as "News", isn't reported when yours adds to it. If both titles have numbers, they have to agree, so the same venue on another date isn't similar, and "2.5 oz" isn't "5 oz". Very short titles, under four letters, are only checked for exact matches. You see up to 20 similar titles.
- **Dates and abbreviations:** dates can be in another order, but not another style. "May 12, 2026" matches "12 May 2026", but not "05/12/26". Because the order doesn't matter, "5/12/2026" and "12/5/2026" count as similar. Abbreviations aren't matched either, so "IL" isn't "Illinois".
- **Languages:** common words, such as "the" or "und", are ignored if WordPress has a list of them for the language you use it in. Month names in that language are never treated as misspellings of each other. Spelling differences are found in any alphabet that puts spaces between words. Chinese, Japanese and Thai don't use spaces, so there a similar title has to start the same way and contain the other one.
- **Word endings:** if your site's language is English, "Growing Tomatoes" finds "How to Grow Tomatoes", and "Cherry Pies" finds "Cherry Pie". It knows plurals, "-ing" and "-ed", but not irregular words, such as "grew" or "children". A plural only matches its singular, so "Dog Walks" doesn't find "Dog Walking". This only finds similar titles. It never makes two titles an exact match.
- **What isn't checked:** anything in the trash, and drafts unless you turn them on. You also don't hear about a match that you can't read. By default, an author can't read someone else's scheduled or pending post, but an editor can.
- **Where the safeguard works:** both editors, and any other tool that saves posts through the WordPress REST API. Those tools get an error instead of a question. It doesn't cover Quick Edit or imports. It checks the title that the editor sends, so it can't stop a title that your site builds during the save.
- **On multisite:** you can activate the plugin on one site or the whole network. Each site has its own settings, and titles are only compared within one site. After network activation, each site copies its older settings the first time someone opens its dashboard.
- **Deleting the plugin:** this removes its settings, on every site if you use a network. Settings from the older plugin stay.
- **Privacy:** the plugin doesn't contact any other service.

## Where next

- [Quality checks](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/blob/main/QUALITY.md): how to run the checks on your own computer.
- [Releases](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/blob/main/RELEASE.md): how a version is built and published.
- [Support](https://github.com/RocketsAreNostalgic/.github/blob/main/SUPPORT.md): what to include in a question or bug report, and what to leave out.
- [Contributing](https://github.com/RocketsAreNostalgic/.github/blob/main/CONTRIBUTING.md): how to report issues and suggest changes.
- [Security](https://github.com/RocketsAreNostalgic/.github/blob/main/SECURITY.md): how to report a security problem privately.

## License

Licensed under [GPL-2.0-or-later](LICENSE). The license doesn't cover the Rockets Are Nostalgic™ name and logos, which are our trademarks. This project is independent, and isn't affiliated with or endorsed by WordPress.
