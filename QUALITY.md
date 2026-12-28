# Quality checks

**RAN Duplicate Detector technical documentation** · Rockets Are Nostalgic

---

Run these checks before you open a pull request. CI runs the same ones.

## What you need

- Node.js 24.21.0 and pnpm 11.13.1.
- PHP 8.3 with the `zip` extension, and Composer 2.
- Python 3 and `jq`.

```sh
composer install --no-interaction
pnpm install --frozen-lockfile
```

## Run the checks

```sh
composer check
pnpm check
php scripts/build-release.php --check
```

- `composer check` covers the shared page header, PHP syntax, the `readme.txt` changelog entry, coding standards, unit tests, and PHPStan at level 5.
- `pnpm check` covers JavaScript, styles and formatting, and tests the text of the Classic Editor's confirm button. It also rebuilds `assets/dist/` and fails if the result differs from the committed files, and it checks the release workflows.
- `php scripts/build-release.php --check` builds the plugin ZIP, checks its contents and version, then discards it.

`composer standards:fix` and `pnpm format` fix most formatting problems for you.

Every function needs a docblock with types. The checks catch a missing JavaScript one, but not a missing PHP `@return`, so look for that in review.

After you change a file in `assets/src/`, run `pnpm build` and commit `assets/dist/` with it.

## Checks that run only in CI

- CI installs the ZIP on the oldest and newest supported WordPress and PHP versions, on a single site and then on a network. It checks that settings are saved, and removed with the plugin. To run this yourself, use `scripts/check-multisite-install.sh` with a WordPress install you can throw away, because the script turns it into a network.
- [Plugin Check](https://github.com/RocketsAreNostalgic/.github/blob/main/docs/quality/QUALITY_WORKFLOWS.md#plugin-check) runs on the ZIP, and fails on errors and warnings. `.github/plugin-check-exceptions.json` lists each accepted finding and why it's accepted.

There are no automated browser tests, so try editor changes in both editors.

## Where next

- [Overview](README.md): what the plugin does, and how to install and use it.
- [Releases](RELEASE.md): how a version is built and published.
- [Pre-release checklist](PRE-RELEASE-CHECKLIST.md): what to check by hand before a release.
