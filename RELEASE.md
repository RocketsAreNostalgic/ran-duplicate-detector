# Release and publication guidance

Release Please turns Conventional Commits on `main` into a versioned GitHub
release. It does not publish this plugin to WordPress.org or deploy it to a
site.

Before a public WordPress.org submission, add a product-specific `readme.txt`,
translation template, allowlisted archive builder and verifier, clean-install
smoke test, and Plugin Check gate. The release ZIP must contain only runtime
files, including generated `assets/dist/`, and must be verified from the final
Git tag. WordPress.org SVN is a separate, manual publication hand-off after
directory approval.

The plugin header, `package.json`, release manifest, generated archive, and
any future `readme.txt` stable tag must agree on the same version.
