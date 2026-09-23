# Protected WordPress.org deployment

The committed [deployment contract](deployment.json) is `enabled: false`
with no `wordpressOrgSlug`. GitHub publication is canonical; WordPress.org is
optional downstream. Its approval, secrets, or SVN availability must not block
an otherwise qualified immutable GitHub release.

The default branch still has a legacy `workflow_dispatch` / `deploy: true`
path capable of bypassing the disabled contract. **Do not dispatch it.**
[.github#61](https://github.com/RocketsAreNostalgic/.github/issues/61)
will remove it during shared Profile B migration. The proposed replacement
consumes exact published immutable GitHub assets, checks the committed
`enabled` gate and exits successfully without credentials or SVN mutation
when disabled. This replacement has not landed here.

Activate a listing deliberately only with its actual slug, a released ZIP
validated in a clean WordPress install with Plugin Check, and credentials
scoped to the protected `wordpress-org` environment. The local adapter may
then deploy already-qualified assets. Listing artwork stays outside the ZIP;
syncing it is a separate deliberate action and cannot bypass disabled mode.
