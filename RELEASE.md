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

## Release qualification and publication

A normal GitHub release is admitted only after the canonical `Quality` workflow
has completed successfully for the exact `main` push revision. Quality runs with
read-only repository permission, executes the repository's source, generated
asset, PHP, and deterministic release checks, then builds the canonical
ZIP/checksum/manifest triplet for that exact revision. The workflow artifact is
named from the Quality run ID and attempt so the downstream publisher can
retrieve only the evidence produced by the triggering run.

The write-capable Release Please workflow is routed by `workflow_run`, but the
workflow name is not treated as authentication. Before the first write-capable
job starts it requires a successful `push` from this repository, the canonical
`.github/workflows/quality.yml` path, `main`, and the GitHub-authored triggering
SHA. It also requires `main` still to point to that exact qualified SHA before
invoking Release Please.

When Release Please creates a release, the asset publisher runs in a fresh job.
It does not check out or execute repository source. It downloads the exact
Quality artifact, binds the manifest to the triggering SHA and Release Please
tag/version, proves the live tag and release target that same commit, verifies
the archive/checksum, then mutates assets by the prevalidated numeric release
ID. Final readback requires the exact ZIP/checksum/manifest asset set and exact
GitHub SHA-256 digest for every file.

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
fallback exists only to keep historical releases rebuildable; it must not replace
`composer check` for current tags.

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

## Existing-release recovery

Published GitHub releases intentionally remain mutable for bounded recovery of an
existing version. A manual recovery dispatch is intended to run from protected
`main`; the checked-in `github.ref == 'refs/heads/main'` condition is
defence-in-depth against accidental alternate-ref execution, while the
organisation-level execution-authority disposition remains tracked separately in
`RocketsAreNostalgic/.github#24`.

Because this repository is private, the historical build job has only
`contents: read` permission so it can check out the requested existing tag. The
checkout does not persist credentials. All historical dependency installation,
quality checks, generated-file checks, tests, and release construction run in
that read-only job. Only the rebuilt ZIP/checksum/manifest and deployment
contract cross into a fresh publisher job with release-write authority.

Before replacement, the publisher resolves the live Git tag (including annotated
tag indirection), requires the existing mutable GitHub release to target the exact
commit recorded in the rebuilt manifest, rejects unexpected or duplicate asset
names, and re-verifies manifest, checksum-file, archive, tag, version, and source
identity. Asset deletion and upload are bound to the prevalidated numeric release
ID.

After replacement, the publisher re-reads the same release and tag, requires the
exact ZIP/checksum/manifest asset set, and compares GitHub's SHA-256 digest for
every published asset with the rebuilt local file. A partial replacement,
identity drift, target change, asset-set mismatch, digest mismatch, or failed
mutation causes recovery to fail closed. The recovery workflow artifact name is
stable for one workflow run so a failed publisher job can reuse a successful
build; rerunning the build deliberately overwrites that same run-scoped evidence.

## WordPress.org hand-off

Approved directory artwork lives outside the ZIP in `wordpress-org/assets/` and
is uploaded separately to the WordPress.org `/assets` directory. The protected
deployment flow keeps GitHub Releases as the canonical source, requires the
`wordpress-org` GitHub Environment for SVN credentials, and distinguishes the
one-time manual first deploy from routine deploys. Plugin Check remains an
operator gate rather than CI: install the final ZIP in a clean WordPress site,
activate it, install the official Plugin Check plugin, and run it against
`ran-duplicate-detector` before any public upload.
