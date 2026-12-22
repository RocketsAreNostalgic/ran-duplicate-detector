# WordPress.org deployment

**RAN Duplicate Detector technical documentation** · Rockets Are Nostalgic

---

Publishing to WordPress.org is turned off. While `enabled` is `false` in [`deployment.json`](deployment.json), releases go only to GitHub, and there's no manual way around it.

When it's on, each new GitHub release that isn't a prerelease is also sent to WordPress.org. The workflow first checks that the release files are the ones CI tested. A problem on the WordPress.org side doesn't affect the GitHub release.

## Turn it on

Do this only after WordPress.org has approved the plugin and given it a slug.

1. Add `WORDPRESS_ORG_USERNAME` and `WORDPRESS_ORG_PASSWORD` to the protected `wordpress-org` environment on GitHub, and nowhere else.
2. In `deployment.json`, set `wordpressOrgSlug` to the approved slug and `enabled` to `true`.
3. Set `syncListingAssets` to `true` only if the artwork should be sent too.
4. Merge the change through a reviewed pull request. It applies from the next release.

## Where next

- [Releases](../RELEASE.md): how a version is built and published.
- [Directory artwork](assets/README.md): the images for the plugin's directory page.
