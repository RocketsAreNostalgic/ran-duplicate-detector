# RAN Duplicate Detector

**Overview** · Rockets Are Nostalgic

---

RAN Duplicate Detector tells you when a title is already in use, before you publish a second page or post with the same name. It works in the block editor and the Classic Editor.

It looks for exact matches first, then for similar titles. You only see posts that you're allowed to read.

For example, if you type the title "Summer Show", you might see:

```text
Whoa there — an exact duplicate exists.
  • Summer Show (post, publish)

Worth a look — this title is very similar.
  • Summer Show Opening Night (page, publish)
```

Each title links to its editor, if you can edit it.

## What you need

- WordPress 7.0 or newer.
- PHP 8.3 or newer.

## Install

1. Download `ran-duplicate-detector-<version>.zip` from [Releases](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/releases). Don't use GitHub's **Source code** archives.
2. In WordPress, open **Plugins → Add Plugin → Upload Plugin**, upload the ZIP, and activate **RAN Duplicate Detector**.
3. Open **Settings → RAN Duplicate Detector** and choose the post types to check.

The plugin doesn't update itself. To update, upload the ZIP from a newer release the same way, and let WordPress replace the installed version. Your settings are kept.

## Use

Write your title as usual. The plugin checks it two seconds after you stop typing, and stays quiet unless it finds a match. An unpublished post is also checked when you open it. A published post is only checked once its title changes.

Some sites build titles from other fields, such as a venue and a date. The plugin checks those after the save that changes the title.

**In the block editor,** matches appear in the post summary in the sidebar, and again on the pre-publish screen. Keep the sidebar open while you write. With it closed, you only see matches on the pre-publish screen, which doesn't appear when you update a published post or if you've turned it off.

**In the Classic Editor,** matches appear below the title.

To check again, or to confirm that a title is free, choose **Check for duplicate titles**. The button is in the post summary in the block editor, and below the title in the Classic Editor.

Out of the box, the plugin checks published posts and pages, and only gives advice. In Settings you can:

- choose other public post types.
- compare a post type only with itself. Choose this if one type uses another's titles, such as bookings named after their venue.
- include drafts that you can read.
- turn on the publishing safeguard, which asks you to confirm before you save an exact duplicate. It never stops an autosave.

If the site has settings from the older Duplicate Detector plugin, their post types are copied once, when you activate this plugin.

## Limits worth knowing first

- **Similar titles:** one title can have extra words, and longer words can have small spelling differences, as long as one word starts with the same four letters. An existing title of one word, such as "News", isn't reported when yours adds to it. Numbers have to agree, so the same venue on another date isn't similar. Very short titles, under four letters, are only checked for exact matches. You see up to 20 similar titles.
- **Dates and abbreviations:** dates can be in another order, but not another style. "May 12, 2026" matches "12 May 2026", but not "05/12/26". Because the order doesn't matter, "5/12/2026" and "12/5/2026" count as similar. Abbreviations aren't matched either, so "IL" isn't "Illinois".
- **Languages:** common words, such as "the" or "und", are ignored if WordPress has a list of them for the language you use it in. Month names in that language are never treated as misspellings of each other. Spelling differences are found in any alphabet that puts spaces between words. Chinese, Japanese and Thai don't use spaces, so there a similar title has to start the same way and contain the other one.
- **What isn't checked:** pending, scheduled and private posts, and anything in the trash.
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
