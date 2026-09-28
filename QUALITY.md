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

The level-4 tool probe reports the retained empty-path defensive guard after
output defaulting. The initial level-3 tool floor preserves that check and is not
represented as level-5 tooling acceptance. Any ratchet is a separate reviewed
slice with archive/error-path proof. Formatter configuration and unit-test doubles
are not production analysis roots; they retain syntax, PHPCS and test execution.

`composer check` retains syntax, PHP-CS-Fixer dry run, PHPCS and PHPUnit, then
adds both analysis passes. PHPCS/PHPCBF use the same `.phpcs.xml` source scope.
The second formatter remains explicit migration debt under #25; its removal must
prove equivalent fixable rules and repeatable fixes in a separate change.
Frontend/generated assets, exact archive and release evidence remain required.
No test-double environment is represented as installed WordPress acceptance.
