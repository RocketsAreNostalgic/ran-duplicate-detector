# RAN - Duplicate Detector

RAN Duplicate Detector checks a title against existing published WordPress
content before an editor creates an accidental duplicate.

## Features

- Gutenberg Document settings, summary, and pre-publish integrations.
- A first-class classic-editor control below the title field.
- Exact-title checks ahead of bounded likely-title matching.
- Configurable public post types and optional per-type search isolation.
- Optional exact-match confirmation for deliberate saves, with a one-time editor override.
- Optional readable-draft checks to help avoid parallel editorial work.
- Permissioned REST responses that do not reveal inaccessible posts.

## Requirements

- WordPress 7.0+
- PHP 8.3+

## Installation

Install the plugin directory, activate it, then choose eligible post types in
**Settings → Duplicate Detector**.

If a site has settings from the older Duplicate Detector plugin, its post type
choices are imported once and the older settings are left in place.

### Multisite

The plugin works on a multisite network, activated on one site or on all of them.
Each site has its own settings, and titles are only compared within one site.
After network activation, each site imports its older settings the first time
someone opens its dashboard.

### Removal

Deleting the plugin removes its saved settings, on every site if you use a
network. Settings from the older Duplicate Detector plugin stay in place.

## Directory artwork

The original Archive Sentinel directory artwork and its WordPress.org-sized
derivatives live in [wordpress-org/assets](wordpress-org/assets/README.md).
They are presentation assets for a future directory listing and are never
loaded by the plugin or included in its runtime release ZIP.

## Usage

Use **Check title** before publishing. Exact matches are shown before possible
matches, and likely-match results are capped at 20. Possible matches are always
advisory. By default, exact matches are advisory too; enable **Publishing
safeguard** in Settings to require an explicit **Save anyway** or **Publish
anyway** decision for an exact match. The optional draft setting checks only
drafts the current editor can read.

## Development

Development tooling requires Node.js >=24.21.0 <25 and pnpm >=11 <12; the
repository pins pnpm 11.13.1.

```sh
composer install --no-interaction
pnpm install --frozen-lockfile
pnpm check
pnpm check:generated
composer test
composer check
```

Source assets live in `assets/src/`; committed browser assets are rebuilt into
`assets/dist/` with Vite.

## Extensibility and compatibility

The server-side matcher is the sole source of duplicate results for both
editors. The optional safeguard applies only to exact matches and validates its
short-lived, single-use override during Gutenberg REST saves. Classic Editor
uses the same pre-save check and explicit confirmation flow without altering a
post's status or discarding content.

## Roadmap

For very large editorial catalogues, a later scale milestone will add a
plugin-owned canonical-title lookup table. That internal index will make
normalised exact matching deterministic without adding a site-wide title index
or relying on post meta as an index.

## Accessibility and security

Results use live regions and native controls. The endpoint validates the post
type and current editor capability, filters inaccessible candidates, prepares
query values, and returns structured data rather than HTML.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

## Support and contributing

Use Conventional Commits and follow [AGENTS.md](AGENTS.md). Release and public
distribution are separate processes; see [RELEASE.md](RELEASE.md).

## WordPress frontend baseline

Frontend tooling pins shared candidate `c7ca14dfadb6584ff3baa1884579f59b2b85c757`
with WordPress Stylelint config 26.1.0, Stylelint 17.14.1 and Stylelint-SCSS 7.2.0.
The owner-approved upstream CSS/SCSS baseline accepts its selector-check limitations
and omits extra RAN custom-property validators. Unused rational-order, logical-property,
browser-warning and animation plugins are removed. Source globs, browser build
targets and generated-asset checks remain unchanged. UI and release holds remain.
