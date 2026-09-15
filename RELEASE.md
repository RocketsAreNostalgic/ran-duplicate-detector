# Release guidance

RAN Duplicate Detector uses Release Please on `main` to create the versioned
GitHub release. That release remains the canonical hand-off for the protected
WordPress.org deployment flow described in [wordpress-org/DEPLOYMENT.md](wordpress-org/DEPLOYMENT.md).

## Version contract

The plugin header and `RAN_DUPLICATE_DETECTOR_VERSION` constant,
`readme.txt` Stable tag, `package.json`,
`languages/ran-duplicate-detector.pot`, and the Release Please manifest must
use the same version. Release Please updates the tracked version sources and
generates `CHANGELOG.md`; review the generated release pull request before
merging it.

The initial `0.1.0` commit is the Release Please bootstrap boundary. It is not
retroactively released; the first release is derived from later Conventional
Commits.

## Release archive

Build the canonical release assets from the final release tag (or its checked-out
commit):

```sh
bash scripts/create-release-assets.sh v0.1.0
```

The common release wrapper invokes the plugin's deterministic builder and
verifier, then writes the ZIP, SHA-256, and JSON file manifest under `dist/`.
Those generated files are ignored locally and attached to the GitHub Release;
they are not committed to the repository. The ZIP is rooted at
`ran-duplicate-detector/` and includes only the directory-compatible plugin
metadata, GPL license, entry points, PHP runtime, generated `assets/dist/`
assets, and translation template. It excludes source assets, tests,
dependencies, repository metadata, release tooling, and
`wordpress-org/assets/`.

Current release tags run the aggregate `composer check` source-quality contract.
The manual `workflow_dispatch` path can also rebuild an existing historical tag.
Because older tags such as `v0.2.0` and `v0.2.1` predate the `check` Composer
script, that compatibility path detects the checked-out tag's manifest and falls
back to its tracked `composer run standards -- --report=summary` command. The
fallback exists only to keep immutable historical releases rebuildable; it must
not replace `composer check` for current tags.

Use this non-persistent quality check during development and CI:

```sh
php scripts/build-release.php --check
```

When regenerating translations, run the normal WordPress POT command and then
restore the deterministic Release Please metadata block:

```sh
wp i18n make-pot . languages/ran-duplicate-detector.pot --exclude=vendor,node_modules,assets/dist,wordpress-org
pnpm pot:prepare
```

## WordPress.org hand-off

Approved directory artwork lives outside the ZIP in `wordpress-org/assets/` and
is uploaded separately to the WordPress.org `/assets` directory. The protected
deployment flow keeps GitHub Releases as the canonical source, requires the
`wordpress-org` GitHub Environment for SVN credentials, and distinguishes the
one-time manual first deploy from routine deploys. Plugin Check remains an
operator gate rather than CI: install the final ZIP in a clean WordPress site,
activate it, install the official Plugin Check plugin, and run it against
`ran-duplicate-detector` before any public upload.
