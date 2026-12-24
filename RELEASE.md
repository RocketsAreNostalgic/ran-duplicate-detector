# Releases

Release Please prepares each version from the commits on `main`. The shared [release workflow](https://github.com/RocketsAreNostalgic/.github/blob/main/docs/release/RELEASE_PROFILE_B.md) then publishes the exact ZIP that CI tested. Don't create tags or upload files by hand.

## Publish a version

1. Merge reviewed pull requests. After `Quality` passes on `main`, Release Please opens or updates a release pull request.
2. Work through the [pre-release checklist](PRE-RELEASE-CHECKLIST.md), then merge the release pull request.
3. After `Quality` passes on `main` again, the ZIP, its checksum and its file list from that run are published on GitHub.
4. Check the published release. It can't be changed afterwards.

If a release is wrong, fix the cause and publish a new version. Never replace or rebuild an old one.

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
