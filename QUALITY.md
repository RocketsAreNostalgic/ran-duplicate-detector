# PHP quality acceptance

Issue #25 owns residual standards/analysis acceptance. The existing immutable
release migration is complete. UI issue #15 remains owner-held; no editor UI,
REST permission, matching or save behavior is changed by analysis adoption.

`composer analyze` runs two blocking scopes: level 5 across the plugin entrypoint,
uninstall entrypoint, directory index guards and all `includes/` PHP; level 3
across the two maintained PHP release/POT tools. Both explicitly target PHP 8.3.
Locked WordPress 7.0-generation stubs provide symbols. Runtime-derived paths are
modeled by analysis-only bootstrap constants without executing WordPress hooks.
The runtime pass needs 1 GB (the initial 512 MB probe exhausted memory); tools
retain a 512 MB ceiling. PHPDoc is not treated as a runtime guarantee in the
runtime scope, preserving defensive checks. No baseline or ignored errors exist.

The release builder checks every PHP entry in the finished plugin ZIP against the
direct runtime PHPStan roots before checksum and manifest evidence is written.
An isolated ZIP with an additional root PHP file must fail the same comparison.
Imported or excluded PHPStan paths require an explicit coverage review. The
currently shipped 11 PHP files are all covered; the separate two-tool level-3
scope remains unchanged. Python 3 is required by this release check as well as
the ordinary quality controls.

The level-4 tool probe reports the retained empty-path defensive guard after
output defaulting. The initial level-3 tool floor preserves that check and is not
represented as level-5 tooling acceptance. Any ratchet is a separate reviewed
slice with archive/error-path proof. Unit-test doubles
are not production analysis roots; they retain syntax, PHPCS and test execution.

`composer check` runs syntax, PHPCS, PHPUnit, ordinary quality controls and both
analysis passes. PHPCS/PHPCBF are now the sole PHP formatting authority using the
same `.phpcs.xml` source scope. PHP-CS-Fixer, its configuration/cache entry and
obsolete commands are removed; `format` aliases `standards:fix`. The formatter and its 35 orphaned
lock dependencies are removed; retained package records are
unchanged and no packages were added by removal.

Disposable actual-command fixtures prove each intended formatting rule remains:
LF line endings, trailing code/comment whitespace, single quotes, long arrays
and concatenation spacing. PHPCS rejects each defect; PHPCBF repairs it without
changing the evaluated fixture value, and repeated fixes are byte-stable. Runtime,
scripts and tests are all selected by the configuration. Controls remain active
under Python optimization; Python 3 is required for this ordinary suite. Real
syntax-helper fixtures retain malformed-file/discovery/process/empty-selection
and filename-safety checks. The deterministic unit tests and
both analyzers remain blocking; test doubles are not installed WordPress proof.
`scripts/check-multisite-install.sh` supplies that proof for activation, saved
settings and removal: CI runs it with the built release ZIP on a single site and
then on a three-site network, on WordPress 7.0 with PHP 8.3 and on WordPress 7.2
with PHP 8.5.
CI also runs Plugin Check on the release ZIP through the shared
[Plugin Check workflow](https://github.com/RocketsAreNostalgic/.github/blob/main/docs/quality/QUALITY_WORKFLOWS.md#plugin-check),
and fails on errors and warnings. `.github/plugin-check-exceptions.json` lists each
accepted finding with its reason. The Release Please markers in `readme.txt` need
their colons: without them, WordPress stops reading the readme headers at the
first marker.
Frontend/generated assets, exact archive and release evidence remain required.
Owner-held UI #15 and private-settings #16 remain separate.

The canonical fixer wrapper normalizes PHPCBF status 1 (successful repairs) to
success for Composer/editor callers while retaining statuses 2 and above as
failures. A missing/unreadable PHPCBF launcher is rejected before PHP runs,
so PHP's missing-file status 1 cannot become a false success. The regression suite exercises actual `composer standards:fix` repairs
and both Composer aliases with controlled underlying statuses 0/1/2/3.

The exception audit removes the unused global EnqueuedResources waiver. The
global short-ternary waiver is narrowed to three established single-evaluation
API/error-boundary fallbacks (charset, preg_split and create_posts capability).
Their exact falsey/null behavior is retained, with comments scoped to those lines;
no executable tokens change. A new short ternary elsewhere fails actual PHPCS.
