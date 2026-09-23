# Release guidance

## Current state

The default branch still runs the repository-local `release-publisher.yml`. It
has **not** migrated to shared Profile B. Its manual historical rebuild,
existing-release replacement, mutable-production assertions, and WordPress.org
manual bypass are legacy machinery scheduled for removal. Do not use that
dispatch path as recovery. [PR #19](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/pull/19)
extends it and is superseded; do not merge it unchanged.

[Incident #18](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/18)
records the exact `v0.2.2` candidate merge
`b962586ccf9d051f07ff45997effc21f1119d55e`. The publisher created
[draft release ID 390735360](https://api.github.com/repos/RocketsAreNostalgic/ran-duplicate-detector/releases/390735360)
at that target and then queried the public release-by-tag endpoint, which
cannot find drafts. The draft is unpublished and assetless, with no `v0.2.2`
tag. The latest published release is `v0.2.1`. The chosen disposition is
**explicit unpublished supersession**, followed by a fresh, normally qualified
Profile B version. The incident remains open until replacement progression and
historical observer/ledger disposition are proved. A newer release alone does
not silently reconcile the old candidate. This guide authorizes no historical
release, tag, asset, or label mutation.

## Version and local archive contract

Release Please owns version and changelog proposals. The plugin header and
`RAN_DUPLICATE_DETECTOR_VERSION` constant, `readme.txt` Stable tag,
`package.json`, POT metadata, and Release Please manifest must agree. Review
the generated release PR before merging. The initial `0.1.0` commit is the
Release Please bootstrap boundary, not a retroactive release.

The deterministic local builder and verifier remain product adapters. For
development, run `php scripts/build-release.php --check`. The
`scripts/create-release-assets.sh` wrapper produces a ZIP, SHA-256 checksum
and JSON file manifest in ignored `dist/`. The ZIP is rooted at
`ran-duplicate-detector/` and contains plugin metadata, the GPL license, entry points,
PHP runtime, generated `assets/dist/`, and the translation template. It excludes source
assets, tests, dependencies, repository metadata, release tooling, and
`wordpress-org/assets/`. A manually rebuilt historical tag is not qualified
publication evidence.

To regenerate the POT while retaining Release Please metadata:

```sh
wp i18n make-pot . languages/ran-duplicate-detector.pot --exclude=vendor,node_modules,assets/dist,wordpress-org
pnpm pot:prepare
```

## Approved migration path (not yet on main)

[.github#61](https://github.com/RocketsAreNostalgic/.github/issues/61)
owns the one-active-consumer sequencing. After its handoff, this repository's
migration will replace the generic local publisher, RP candidate/label state
and standing recovery with a thin shared Profile B caller:

1. Required Quality qualifies the exact protected `main` revision, preserving
   source and generated checks, PHP/product tests and deterministic artifact
   evidence, plus applicable WordPress install and Plugin Check proof.
2. Release Please owns version, changelog, release PR, tag and release lifecycle.
   A PR candidate artifact qualifies that candidate only.
3. Successful Quality on the exact release-PR merged `main` revision produces
   the promotion artifact. Profile B admits its exact run/attempt, binds
   repository, SHA, tag, manifest and digests, and promotes those **same tested
   ZIP/checksum bytes**. It neither rebuilds substitutes nor uses PR bytes.
4. Final tag, target and public asset digests must match, with
   `draft=false` and `immutable=true`. An unpublished draft can be mutable;
   the production publication cannot. Missing/conflicting evidence fails closed.
5. Optional WordPress.org deployment occurs downstream only when the committed
   deployment contract enables it.

For production recovery, fix source/build, requalify on `main`, and release a
new version/tag with immutable assets. There is no standing historical rebuild
or asset replacement. The `v0.2.2` draft may remain unused, but #18 must
record its exact supersession and the replacement's real publication proof;
#29 owns independent observer/ledger validation.

## WordPress.org

Committed `wordpress-org/deployment.json` has `enabled: false` and no slug.
No normal or manual path may bypass this contract after migration. WordPress.org
credentials and SVN availability are not required to qualify or publish the
canonical immutable GitHub release. A later deliberate listing activation
keeps credentials in the protected `wordpress-org` environment and retains
only repository-specific deployment behavior. See
[wordpress-org/DEPLOYMENT.md](wordpress-org/DEPLOYMENT.md).
