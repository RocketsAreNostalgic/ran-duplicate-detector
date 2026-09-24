# Release guidance

## Release control

This repository delegates Release Please candidate/tag/draft identity and exact
tested-asset promotion to the pinned shared Profile B workflow. The local
`Quality` workflow builds deterministic release evidence for PRs, dispatched
Release Please candidates and `main`. After a release PR merges, shared Profile
B promotes only the successful Quality artifact from that exact merged-`main`
run and attempt. The old repository-local publisher, historical rebuild and
mutable replacement dispatch are removed. [PR #19](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/pull/19)
remains closed and is historical root-cause evidence, not an operational path.

[Incident #18](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/issues/18)
records the exact `v0.2.2` candidate merge
`b962586ccf9d051f07ff45997effc21f1119d55e`. The legacy publisher created
[draft release ID 390735360](https://api.github.com/repos/RocketsAreNostalgic/ran-duplicate-detector/releases/390735360)
at that target and then queried the public release-by-tag endpoint, which
cannot find drafts. The draft remains unpublished and assetless, with no
`v0.2.2` tag. Its owner-authorized terminal disposition is **explicit
unpublished supersession**, encoded on release PR #13 with
`release: reconciled`; the read-only liveness observer accepted that exact
candidate without publishing, deleting, retargeting, or replacing the draft.

Normal progression has since resumed through immutable
[v0.3.0](https://github.com/RocketsAreNostalgic/ran-duplicate-detector/releases/tag/v0.3.0)
at exact release merge `4d3dcc84344165979c841d982f2dbbdcd960d8e1`.
Merged-main Quality run `35987876645` produced artifact
`10802559294`, and shared Profile B run `35987968167` admitted that exact
revision/artifact before publication. Incident #18 is closed with those
historical and replacement proofs. This guide authorizes no mutation of the old
draft.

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

## Supported publication path

[.github#61](https://github.com/RocketsAreNostalgic/.github/issues/61)
owns the consumer migration and evidence handoff. The local workflow calls the
shared Profile B provider:

1. Required Quality qualifies the exact protected `main` revision, preserving
   source and generated checks, PHP/product tests and deterministic artifact
   evidence. Clean WordPress installation and Plugin Check remain explicit
   operator gates before any public WordPress.org upload; neither is claimed as
   automated Quality coverage by this migration.
2. Release Please owns version, changelog, release PR, tag and release lifecycle.
   A PR candidate artifact qualifies that candidate only.
3. Successful Quality on the exact release-PR merged `main` revision produces
   the promotion artifact. Profile B admits its exact run/attempt, binds
   repository, SHA, tag, manifest and digests, and promotes those **same tested
   ZIP/checksum/product manifest bytes**. It neither rebuilds substitutes nor
   uses PR bytes. The separate Profile B promotion manifest stays in CI evidence.
4. Final tag, target and public asset digests must match, with
   `draft=false` and `immutable=true`. An unpublished draft can be mutable;
   the production publication cannot. Missing/conflicting evidence fails closed.
5. Optional WordPress.org deployment occurs downstream only when the committed
   deployment contract enables it.

For production recovery, fix source/build, requalify on `main`, and release a
new version/tag with immutable assets. There is no standing historical rebuild
or asset replacement. The unused `v0.2.2` draft remains historical evidence:
its exact supersession is recorded on #13/#18 and independently observed under
.github#29. Current production progression is the immutable `v0.3.0` release
described above.

## WordPress.org

Committed `wordpress-org/deployment.json` has `enabled: false` and no slug.
No normal or manual path may bypass this contract. WordPress.org
credentials and SVN availability are not required to qualify or publish the
canonical immutable GitHub release. A later deliberate listing activation
keeps credentials in the protected `wordpress-org` environment and retains
only repository-specific deployment behavior. See
[wordpress-org/DEPLOYMENT.md](wordpress-org/DEPLOYMENT.md).
