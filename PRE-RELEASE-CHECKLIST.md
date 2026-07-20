# Pre-release checklist

- [ ] Worktree is clean and generated `assets/dist/` matches `assets/src/`.
- [ ] Run `composer install --no-interaction`, `pnpm install --frozen-lockfile`,
      `pnpm check`, `pnpm check:generated`, `composer test`, and
      `composer run standards -- --report=summary`.
- [ ] Review the Release Please version, changelog, plugin header, runtime
      version constant, `package.json`, and POT project version together.
- [ ] Build and validate the exact release assets from the final tag:
      `bash scripts/create-release-assets.sh v0.1.0`.
- [ ] Confirm the GitHub Release contains the generated ZIP, SHA-256, and JSON
      file manifest. Do not commit the generated `dist/` files.
- [ ] Confirm the archive contains generated `assets/dist/` assets and no
      source assets, tests, dependencies, repository metadata, or tooling.
- [ ] Confirm the protected deployment flow is still disabled in
      `wordpress-org/deployment.json` until WordPress.org approval and slug
      assignment are complete.
- [ ] For any public directory hand-off, validate the final ZIP in a clean
      WordPress install, activate it, then run the official Plugin Check plugin.
- [ ] Confirm the approved artwork in `wordpress-org/assets/` is licence-cleared
      and upload it separately; it is intentionally not part of the plugin ZIP.
- [ ] Exercise the block and classic editor controls, including empty, short,
      exact-match, likely-match, current-post exclusion, and permission errors.
- [ ] Keep GitHub Release creation separate from deployment and any future
      WordPress.org publication work described in [RELEASE.md](RELEASE.md).
