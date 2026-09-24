# Protected WordPress.org deployment

The committed [deployment contract](deployment.json) is `enabled: false`
with no `wordpressOrgSlug`. GitHub publication is canonical; WordPress.org is
optional downstream. Its approval, secrets, or SVN availability must not block
an otherwise qualified immutable GitHub release.

The downstream observer runs only after a successful shared Profile B workflow.
It checks exact release/tag identity and immutability. Prereleases end as
successful downstream no-ops. For stable releases it verifies all three public
asset digests before reading the committed gate. With `enabled: false`, it exits
successfully without opening the credential-bearing deployment job. There is
no manual bypass or historical release rebuild path.

Activate a listing deliberately only with its actual slug, a released ZIP
validated in a clean WordPress install with Plugin Check, and credentials
scoped to the protected `wordpress-org` environment. The local adapter may
then deploy already-qualified assets. Listing artwork stays outside the ZIP;
syncing it is a separate deliberate action and cannot bypass disabled mode.
