# AGENTS.md

## Critical: nothing from a local machine goes public

Treat everything on GitHub as public: PR and issue titles and bodies, comments, reviews, commit
messages, branch names, release notes, source, and docs. Editing a post doesn't remove the old text.

- **Never include** a real path from your machine (`/Users/...`, `/home/<name>/...`, `C:\...`,
  `file://...`, a worktree, or a temporary folder), a computer or login name (GitHub usernames are
  fine), a local site's name or URL (plain `localhost` is fine), or a link that only opens on one
  machine (`t3-thread://...`). This includes pasted commands, test output, and screenshots.
- **Write instead** a path inside the repository, or `/path/to/ran-duplicate-detector` if it has to be absolute.
  To link to a file, use its full `https://github.com/...` address at a commit.
- **Check before you commit or post.** Search the exact text for your home folder, login name, and
  local site names, then run this on it:

    ```sh
    grep -nE '/Users/|/home/|file://|t3-thread:|Local( |%20)Sites|/private/tmp|/var/folders|[A-Za-z]:\\|\.local([^[:alnum:]_-]|$)'
    ```

    Don't go ahead until every match is gone or is a made-up example. Reviewers check the PR's title,
    body, comments, and commit messages as well as the diff.

- **If something is already public,** edit the post, or fix the file in a new commit. Never rewrite
  pushed history. Then tell the owner. Pass this rule on to every agent you brief.

## Project contract

RAN Duplicate Detector is a standalone RAN WordPress plugin. Work inside this
repository; it lives below a larger local WordPress installation only for local
development and integration testing.

The supported baseline is WordPress 7.0+ and PHP 8.3+. Keep the plugin header,
`composer.json`, CI, and documentation aligned if that contract changes. The
JavaScript tooling baseline is Node.js >=24.21.0 <25 with pnpm >=11 <12; the
tracked package manager is pnpm 11.13.1.

## Dex

Use Dex for non-trivial implementation work. Its local `.dex/` state is
private and must not be committed.

```sh
dex --storage-path .dex status
dex --storage-path .dex create "Short outcome" --description "Scope and checks"
dex --storage-path .dex start <id>
dex --storage-path .dex complete <id> --result "What changed and verification"
```

## Architecture

- Keep matching, authorization, and result shaping on the server; both editor
  clients must consume the same permissioned REST route.
- Use documented WordPress editor SlotFills. Do not attach to Gutenberg's
  private title-field DOM.
- Keep likely-match detection advisory. Any exact-match save-blocking policy
  requires a separate, explicit override flow and server-side REST validation.
- Do not expose a candidate that the current user cannot read; only include an
  edit link when the user can edit that candidate.

## Development workflow

Install from tracked locks. Source assets live in `assets/src/`; committed
runtime assets live in `assets/dist/`.

```sh
composer install --no-interaction
pnpm install --frozen-lockfile
composer check
pnpm check
```

The pre-commit hook rebuilds assets when source assets or build configuration
change. Review and stage the resulting `assets/dist/` changes.

## Quality profile and ownership

This repository uses the RAN `wordpress-plugin` quality profile.

- `ran/coding-standards` owns the organisation-wide WordPress/WPCS and
  PHPCompatibility ancestry. This repository continues to own its WordPress
  7.0+ / PHP 8.3+ support range, source paths, WordPress-Docs policy, global
  prefixes, EnqueuedResources/short-ternary exceptions, and stricter Generic
  PHPCS rules.
- `@rocketsarenostalgic/quality-config` owns shared WordPress ESLint, Prettier,
  and SCSS Stylelint ancestry. This repository continues to own source globs,
  React-version settings, `no-console` policy, browserslist, Vite/build policy,
  and generated-asset handling.
- `composer check` is the deterministic aggregate PHP source-quality contract
  consumed by the shared baseline and release packaging. It includes
  independent syntax lint, full PHPCS standards, PHPUnit, deterministic quality
  controls and static analysis. `composer standards` and `composer standards:fix`
  check and fix the same PHPCS scope; `composer format` aliases the canonical
  fixer. PHP-CS-Fixer and its configuration/dependencies have been retired.
  Python 3 is required for the ordinary quality controls.
- Shared Profile B owns the Release Please publication control plane and
  exact tested-artifact promotion. The former manual historical-tag rebuild
  and existing-release replacement path is removed. Recovery uses fresh
  qualification and a new immutable version. See [RELEASE.md](RELEASE.md).
- `pnpm check` is the deterministic frontend source-quality contract consumed by
  the shared baseline and includes `pnpm check:generated`, the repository-owned
  proof that committed `assets/dist/` matches source/build configuration.
- Product packaging, exact generated-asset verification and the optional
  protected WordPress.org adapter remain repository-owned. Generic release
  lifecycle is delegated to shared Profile B under #61.
- CI installs the release ZIP on the oldest and newest supported WordPress and
  PHP versions. Plugin Check runs through the shared `plugin-check.yml` at its
  `directory` level, with accepted findings in
  `.github/plugin-check-exceptions.json`.

## Git and releases

Use Conventional Commits. Release Please creates GitHub releases; it is not
WordPress.org publication or a site deployment. See [RELEASE.md](RELEASE.md)
and [PRE-RELEASE-CHECKLIST.md](PRE-RELEASE-CHECKLIST.md) before enabling a
public distribution.

Never commit `vendor/`, `node_modules/`, `.dex`, test caches, or editor-local
files. Do commit the generated files in `assets/dist/`.

## External AI agent prohibition

Do not invoke, delegate work to, tag, enable, or otherwise use Blacksmith [code]smith,
`@codesmith-bot`, Blacksmith Autofix, Blacksmith CI Tuning, Blacksmith Testbox agents,
or any other Blacksmith AI/agent feature.

Blacksmith may be used only as infrastructure for ordinary GitHub Actions runners where
the repository workflow explicitly specifies a Blacksmith runner.

Do not click or trigger "Enable autofix", do not ask [code]smith to investigate or repair
CI, and do not call Blacksmith agent/MCP/CLI/API features that perform AI inference.

If CI fails, inspect GitHub Actions logs directly and diagnose/fix the failure yourself.

This prohibition is a cost-control requirement and must not be overridden by convenience,
CI failure, review comments, or suggestions from GitHub/Blacksmith UI.
