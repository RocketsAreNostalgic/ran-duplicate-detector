# Pre-release checklist

- [ ] Worktree is clean and generated `assets/dist/` matches `assets/src/`.
- [ ] Run `composer install --no-interaction`, `pnpm install --frozen-lockfile`,
      `pnpm check`, `pnpm check:generated`, `composer test`, and
      `composer run standards -- --report=summary`.
- [ ] Review the Release Please version, changelog, plugin header, runtime
      version constant, and `package.json` version together.
- [ ] Exercise the block and classic editor controls, including empty, short,
      exact-match, likely-match, current-post exclusion, and permission errors.
- [ ] For WordPress.org, complete the additional product archive, Plugin Check,
      and clean-install requirements in [RELEASE.md](RELEASE.md).
