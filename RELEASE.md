# Releases

Release Please prepares each version from the commits on `main`. The shared [release workflow](https://github.com/RocketsAreNostalgic/.github/blob/main/docs/release/RELEASE_PROFILE_B.md) then publishes the exact ZIP that CI tested. Don't create tags or upload files by hand.

## Publish a version

1. Merge reviewed pull requests. After `Quality` passes on `main`, Release Please opens or updates a release pull request.
2. Work through the [pre-release checklist](PRE-RELEASE-CHECKLIST.md), then merge the release pull request.
3. After `Quality` passes on `main` again, the ZIP, its checksum and its file list from that run are published on GitHub.
4. Check the published release. It can't be changed afterwards.

If a release is wrong, fix the cause and publish a new version. Never replace or rebuild an old one.

## Changelogs

Release Please writes `CHANGELOG.md` from commit titles, for developers. People who use the plugin read the changelog in `readme.txt`, and we write that by hand.

Add the `readme.txt` entry in the same pull request as the first change users will notice, under the next version number. Release Please gives a feature the next minor version and a fix the next patch version. If a later change raises that number, update the heading.

If the entry is missing, `Quality` fails on the release pull request, and the Release Please run on `main` fails with it. Merge the entry to `main`, and Release Please updates its pull request and runs the checks again.

## Version numbers

Release Please keeps the version the same in every file that holds it, including the plugin header, `readme.txt`, `package.json` and the translation template. It finds the place to change by the `x-release-please` markers.

Keep the colons in the `readme.txt` markers. Without them, WordPress stops reading the headers there and misses the stable tag and license.

## Check the ZIP locally

```sh
php scripts/build-release.php --check
```

To keep a copy in `dist/`, run `bash scripts/create-release-assets.sh v<version>` with the current version.

## Update the translation template

Run this after you change any text that users see. The text for the editor scripts is in `includes/EditorAssets.php`, because translators can't see text in the built scripts:

```sh
wp i18n make-pot . languages/ran-duplicate-detector.pot --exclude=vendor,node_modules,assets/dist,wordpress-org
pnpm pot:prepare
```

## WordPress.org

Publishing to WordPress.org is turned off. [WordPress.org deployment](wordpress-org/DEPLOYMENT.md) explains what turns it on.
