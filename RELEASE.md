# Release guidance

RAN Duplicate Detector uses Release Please on `main` to maintain version proposals.
A separate exact-qualified publisher creates the versioned GitHub release. That
release remains the canonical hand-off for the protected WordPress.org deployment
flow described in [wordpress-org/DEPLOYMENT.md](wordpress-org/DEPLOYMENT.md).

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
ZIP/checksum/manifest triplet for that exact revision. Every third-party Action
that can affect those release-authoritative bytes is pinned to a reviewed commit
SHA. The workflow artifact is named from the Quality run ID and attempt so the
downstream publisher can retrieve only the evidence produced by the triggering
run.

The write-capable Release Please workflow is routed by `workflow_run`, but the
workflow name is not treated as authentication. Before any write-capable job can
run it requires a successful `push` from this repository, the canonical
`.github/workflows/quality.yml` path, `main`, and the GitHub-authored triggering
SHA.

Release Please itself is **proposal-only** in this workflow: it runs with
`skip-github-release: true` and may create or update release pull requests, but it
does not create a Git tag or GitHub Release. For a qualified commit whose Release
Please manifest changed, the workflow proves that the exact qualified SHA is the
merge commit of exactly one merged Release Please PR from the canonical release
branch, authored by `github-actions[bot]`, with the exact release title and a
Release Please pending/tagged state.

Only after that exact candidate proof does a fresh publisher become eligible.
The publisher does not check out or execute repository source. It downloads the
exact Quality artifact, binds the manifest to the triggering SHA and proven
Release Please tag/version, verifies the archive/checksum/deployment contract,
and performs one final `main == qualified SHA` check immediately before release
mutation. From that point onward every mutation is addressed by the explicit
qualified commit or the numeric release ID, so a later `main` advance cannot
rebind publication.

For a new release, the publisher creates a **draft** GitHub Release explicitly
with `--target <qualified SHA>`, verifies the resulting tag/release identity,
attaches the exact qualified ZIP/checksum/manifest by numeric release ID, then
publishes the same numeric release. A rerun may resume an exact draft. If an
already-published release exists, it is accepted only when the target, tag,
asset set, and GitHub SHA-256 digests already exactly match the qualified
evidence; otherwise the normal path fails and the explicit recovery path must be
used. Final readback requires the exact ZIP/checksum/manifest set, exact digests,
and unchanged tag/release target before the Release Please PR is reconciled to
`autorelease: tagged`.

This repository-specific exact Release Please candidate proof is required to keep
release/tag mutation commit-bound. It is part of the release-classification
reconciliation tracked under `RocketsAreNostalgic/.github#20`; it does not imply
that every repository must use the same classification topology.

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

Because this repository is private, draft releases are visible only to an
actor with push access. A small resolver job therefore has `contents: write`
permission solely to read the requested release metadata; it does not check out
or execute repository source. It validates exactly one mutable release for the
requested tag intent and passes only its exact 40-character target commit to a
separate historical build job. That build job has only `contents: read`
permission, checks out that exact commit without persisting credentials, and
runs all historical dependency installation, quality checks, generated-file
checks, tests, and release construction. Only the rebuilt
ZIP/checksum/manifest and deployment contract cross into the fresh publisher
job with release-write authority.

Before replacement, the recovery path resolves exactly one mutable GitHub Release for the requested tag intent from the releases collection and requires its exact target commit to match the rebuilt manifest. A published release must also resolve through the live Git tag (including annotated tag indirection); an exact draft may legitimately have no Git tag yet. The publisher rejects unexpected or duplicate asset names and re-verifies manifest, checksum-file, archive, tag, version, and source identity. Asset deletion and upload are bound to the prevalidated numeric release ID; if recovery began from a draft, that same numeric release is published only after the exact assets are replaced successfully.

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
