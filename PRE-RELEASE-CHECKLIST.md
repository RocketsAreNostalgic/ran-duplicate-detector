# Pre-release checklist

**RAN Duplicate Detector technical documentation** · Rockets Are Nostalgic

---

Work through this before you merge a release pull request.

## Before merging

- [ ] `Quality` passed on the release pull request, including the clean installs and Plugin Check.
- [ ] The version and changelog are right, and the version matches in the plugin header, `readme.txt`, `package.json` and the translation template.
- [ ] The `readme.txt` changelog entry for this version makes sense to people who use the plugin. Release Please doesn't write it, and `composer check` fails if it's missing.
- [ ] Every entry in `.github/plugin-check-exceptions.json` still applies.
- [ ] In the block editor and the Classic Editor, try an empty title, a short one, an exact match and a similar one. Check that the post you're editing isn't listed as its own duplicate.
- [ ] With the publishing safeguard on, an exact match asks for confirmation before saving in both editors.
- [ ] A user who can't read or edit a post can't see it, or a link to edit it, in the results.
- [ ] `wordpress-org/deployment.json` still has `enabled` set to `false`, unless you're turning on WordPress.org publishing on purpose.

## After publishing

- [ ] The GitHub release has a ZIP, a `.sha256` file and a `.manifest.json` file, and its tag points to the merged commit.
- [ ] The release is marked immutable.

## Before sending a version to WordPress.org

- [ ] The artwork in `wordpress-org/assets/` is licensed for this use. It isn't part of the plugin ZIP, so upload it separately.
- [ ] The screenshots there still look like the plugin.

## Where next

- [Releases](RELEASE.md): how a version is built and published.
- [Quality checks](QUALITY.md): how to run the checks on your own computer.
- [WordPress.org deployment](wordpress-org/DEPLOYMENT.md): what turns on publishing there.
