# Pre-release checklist

- [ ] Worktree is clean and generated `assets/dist/` matches `assets/src/`.
- [ ] Run `composer install --no-interaction`, `pnpm install --frozen-lockfile`,
      `pnpm check` and `composer check`. The aggregates include generated
      assets, PHPUnit and the existing standards checks.
- [ ] Review the Release Please version, changelog, plugin header, runtime
      version constant, `package.json`, and POT project version together.
- [ ] Verify the exact successful merged-`main`
      Quality artifact/run/attempt used for promotion. A release-PR artifact or
      rebuilt historical tag is not a substitute.
- [ ] After publication, confirm exact tag/target, `draft=false`,
      `immutable=true`, and approved public asset names and SHA-256 digests
      against the merged-`main` artifact. This plugin publishes ZIP, checksum
      and its product file manifest; the Profile B promotion manifest remains
      CI evidence only. Keep `dist/` ignored.
- [ ] Confirm the archive contains generated `assets/dist/` assets and no
      source assets, tests, dependencies, repository metadata, or tooling.
- [ ] Confirm `wordpress-org/deployment.json` remains disabled until
      deliberate listing activation. Do not bypass it with manual dispatch.
- [ ] For any public directory hand-off, confirm Quality passed its clean
      installs and Plugin Check on the final ZIP, and review every entry in
      `.github/plugin-check-exceptions.json`.
- [ ] Confirm the approved artwork in `wordpress-org/assets/` is licence-cleared
      and upload it separately; it is intentionally not part of the plugin ZIP.
- [ ] Exercise the block and classic editor controls, including empty, short,
      exact-match, likely-match, current-post exclusion, and permission errors.
- [ ] Keep GitHub publication separate from optional WordPress.org deployment.
      The historical `v0.2.2` draft is explicitly reconciled/unpublished and
      must not be mutated; normal immutable progression resumed at `v0.3.0`.
      See [RELEASE.md](RELEASE.md) and #18 for the terminal evidence.
