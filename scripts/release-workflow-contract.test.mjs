import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import test from 'node:test';

const quality = readFileSync(
	new URL('../.github/workflows/quality.yml', import.meta.url),
	'utf8'
);
const release = readFileSync(
	new URL('../.github/workflows/release-publisher.yml', import.meta.url),
	'utf8'
);
assert.equal(
	existsSync(
		new URL('../.github/workflows/release-please.yml', import.meta.url)
	),
	false,
	'legacy dispatchable workflow path must stay absent so historical tags cannot be manually dispatched'
);

function sliceBetween(source, startMarker, endMarker) {
	const start = source.indexOf(startMarker);
	assert.ok(start >= 0, `Missing marker: ${startMarker}`);

	const end = source.indexOf(endMarker, start + startMarker.length);
	assert.ok(end > start, `Missing marker after ${startMarker}: ${endMarker}`);

	return source.slice(start, end);
}

test('Quality produces exact read-only release evidence with immutable actions', () => {
	const permissions = sliceBetween(quality, '\npermissions:\n', '\njobs:\n');
	assert.equal(permissions, '\npermissions:\n  contents: read\n');

	const qualityJob = sliceBetween(
		quality,
		'\n  quality:\n',
		'\n  quality-gate:\n'
	);

	for (const action of [
		'actions/checkout@11d5960a326750d5838078e36cf38b85af677262',
		'pnpm/action-setup@b906affcce14559ad1aafd4ab0e942779e9f58b1',
		'actions/setup-node@49933ea5288caeca8642d1e84afbd3f7d6820020',
		'shivammathur/setup-php@f3e473d116dcccaddc5834248c87452386958240',
		'actions/upload-artifact@043fb46d1a93c77aae656e7c1c64a875d1fc6a0a',
	]) {
		assert.ok(qualityJob.includes(action), `Release evidence action is not pinned: ${action}`);
	}

	for (const mutableAction of [
		'actions/checkout@v',
		'pnpm/action-setup@v',
		'actions/setup-node@v',
		'shivammathur/setup-php@v',
	]) {
		assert.ok(!qualityJob.includes(mutableAction), `Mutable action tag remains: ${mutableAction}`);
	}

	assert.match(
		qualityJob,
		/name: Build canonical release evidence[\s\S]*if: github\.event_name == 'push'/
	);
	assert.match(qualityJob, /bash scripts\/create-release-assets\.sh "\$tag"/);
	assert.match(qualityJob, /test "\$expected_commit" = "\$GITHUB_SHA"/);
	assert.match(
		qualityJob,
		/name: ran-duplicate-detector-release-\$\{\{ github\.run_id \}\}-\$\{\{ github\.run_attempt \}\}/
	);
});

test('Release Please admission proves the exact qualified merged release candidate', () => {
	assert.match(
		release,
		/workflow_run:\n    workflows: \[Quality\][\s\S]*types: \[completed\][\s\S]*branches: \[main\]/
	);

	const releasePlease = sliceBetween(
		release,
		'\n  release-please:\n',
		'\n  package-release:\n'
	);

	for (const required of [
		"github.event.workflow_run.event == 'push'",
		"github.event.workflow_run.conclusion == 'success'",
		"github.event.workflow_run.path == '.github/workflows/quality.yml'",
		"github.event.workflow_run.head_branch == 'main'",
		'github.event.workflow_run.head_repository.full_name == github.repository',
	]) {
		assert.ok(releasePlease.includes(required), `Missing admission term: ${required}`);
	}

	assert.match(
		releasePlease,
		/RAN_QUALITY_COMMIT: \$\{\{ github\.event\.workflow_run\.head_sha \}\}/
	);
	assert.match(releasePlease, /commits\/\$\{RAN_QUALITY_COMMIT\}\/pulls/);
	assert.match(
		releasePlease,
		/release-please--branches--main--components--ran-duplicate-detector/
	);
	assert.match(releasePlease, /\.user\.login == "github-actions\[bot\]"/);
	assert.match(releasePlease, /\.merge_commit_sha == \$commit/);
	assert.match(releasePlease, /\.title == \("chore\(main\): release " \+ \$version\)/);
	assert.match(releasePlease, /skip-github-release: true/);

	assert.ok(
		releasePlease.indexOf('git/ref/heads/main') <
			releasePlease.indexOf('googleapis/release-please-action@'),
		'exact main binding must precede proposal mutation'
	);
});

test('normal publisher creates the release only at the exact qualified commit', () => {
	const publisher = sliceBetween(
		release,
		'\n  package-release:\n',
		'\n  package-release-build:\n'
	);

	assert.match(
		publisher,
		/needs\.release-please\.outputs\.release_required == 'true'/
	);
	assert.match(publisher, /permissions:\n      actions: read\n      contents: write\n      issues: write/);
	assert.match(
		publisher,
		/name: ran-duplicate-detector-release-\$\{\{ github\.event\.workflow_run\.id \}\}-\$\{\{ github\.event\.workflow_run\.run_attempt \}\}/
	);
	assert.match(publisher, /run-id: \$\{\{ github\.event\.workflow_run\.id \}\}/);
	assert.match(
		publisher,
		/RAN_QUALITY_COMMIT: \$\{\{ github\.event\.workflow_run\.head_sha \}\}/
	);

	const finalMainGuard = publisher.indexOf('git/ref/heads/main');
	const createRelease = publisher.indexOf(
		'--method POST "repos/${GITHUB_REPOSITORY}/releases"'
	);
	assert.ok(finalMainGuard >= 0 && createRelease > finalMainGuard);
	assert.match(publisher, /releases\?per_page=100/);
	assert.match(publisher, /release_matches=/);
	assert.match(publisher, /generate_release_notes: true/);
	assert.ok(!publisher.includes('gh release create "$TAG_NAME"'));
	assert.match(publisher, /--write-out '%\{http_code\}'/);
	assert.match(publisher, /case "\$http_status" in[\s\S]*404\)/);
	assert.match(publisher, /else\n\s+verify_existing_tag_if_present "\$commit"\n\s+prerelease=false/);
	assert.match(publisher, /release_id="\$\(jq -er '\.id'/);
	assert.equal(
		publisher.match(/releases\/tags\/\$\{TAG_NAME\}/g)?.length,
		1,
		'normal publisher should use the public tag lookup only for final published readback'
	);

	assert.match(
		publisher,
		/releases\/\$\{release_id\}\/assets\?name=\$\{asset_name\}/
	);
	assert.match(
		publisher,
		/--method PATCH "repos\/\$\{GITHUB_REPOSITORY\}\/releases\/\$\{release_id\}"/
	);
	assert.match(publisher, /remote_digests=/);
	assert.match(publisher, /"\$actual_assets" == "\$expected"/);
	assert.match(publisher, /autorelease: tagged/);
	assert.match(publisher, /autorelease%3A%20pending/);

	for (const forbidden of [
		'actions/checkout@',
		'pnpm install',
		'composer install',
		'scripts/create-release-assets.sh',
	]) {
		assert.ok(
			!publisher.includes(forbidden),
			`Privileged publisher executes source: ${forbidden}`
		);
	}
});

test('manual recovery isolates exact existing release source from write authority', () => {
	const resolver = sliceBetween(
		release,
		'\n  resolve-release-source:\n',
		'\n  package-release-build:\n'
	);
	const build = sliceBetween(
		release,
		'\n  package-release-build:\n',
		'\n  recover-release:\n'
	);
	const publisher = sliceBetween(
		release,
		'\n  recover-release:\n',
		'\n  deploy-wordpress-org:\n'
	);

	assert.match(resolver, /permissions:\n      contents: write/);
	assert.match(resolver, /releases\?per_page=100/);
	assert.match(resolver, /target_commitish/);
	for (const forbidden of ['actions/checkout@', 'pnpm install', 'composer install']) {
		assert.ok(!resolver.includes(forbidden), `Release resolver executes source: ${forbidden}`);
	}
	assert.match(build, /needs: resolve-release-source/);
	assert.match(build, /permissions:\n      contents: read\n    env:/);
	assert.ok(!build.includes('contents: write'));
	assert.ok(!build.includes('GH_TOKEN'));
	assert.ok(!build.includes('releases?per_page=100'));
	assert.match(
		build,
		/actions\/checkout@11d5960a326750d5838078e36cf38b85af677262/
	);
	assert.match(build, /persist-credentials: false/);
	assert.match(build, /ref: \$\{\{ needs\.resolve-release-source\.outputs\.commit \}\}/);
	assert.match(
		build,
		/RAN_RELEASE_COMMIT: \$\{\{ needs\.resolve-release-source\.outputs\.commit \}\}/
	);
	assert.match(build, /git rev-parse HEAD/);
	assert.match(build, /pnpm check/);
	assert.match(build, /composer test/);
	assert.match(build, /scripts\/create-release-assets\.sh "\$TAG_NAME"/);
	assert.match(
		build,
		/name: ran-duplicate-detector-recovery-\$\{\{ github\.run_id \}\}/
	);
	assert.match(build, /overwrite: true/);
	assert.ok(!build.includes('github.run_attempt'));

	assert.match(
		publisher,
		/if: github\.event_name == 'workflow_dispatch' && github\.ref == 'refs\/heads\/main'/
	);
	assert.match(publisher, /permissions:\n      actions: read\n      contents: write/);
	assert.match(publisher, /releases\?per_page=100/);
	assert.match(publisher, /release_was_draft=/);
	assert.match(publisher, /--write-out '%\{http_code\}'/);
	assert.match(publisher, /case "\$http_status" in[\s\S]*404\)/);
	assert.match(publisher, /verify_existing_tag_if_present "\$commit"/);
	assert.match(publisher, /release_id="\$\(jq -er '\.id'/);
	assert.match(
		publisher,
		/--method PATCH "repos\/\$\{GITHUB_REPOSITORY\}\/releases\/\$\{release_id\}"/
	);
	assert.match(
		publisher,
		/releases\/\$\{release_id\}\/assets\?name=\$\{asset_name\}/
	);
	assert.match(publisher, /remote_digests=/);
	assert.match(publisher, /"\$actual_assets" == "\$expected"/);

	for (const forbidden of [
		'actions/checkout@',
		'pnpm install',
		'composer install',
		'scripts/create-release-assets.sh',
	]) {
		assert.ok(
			!publisher.includes(forbidden),
			`Recovery publisher executes source: ${forbidden}`
		);
	}
});

test('protected WordPress.org hand-off remains downstream of verified publishers', () => {
	const deploy = release.slice(release.indexOf('\n  deploy-wordpress-org:\n'));

	assert.match(deploy, /environment: "wordpress-org"/);
	assert.match(deploy, /needs: \[package-release, recover-release\]/);
	assert.match(
		deploy,
		/needs\.package-release\.outputs\.deployment_enabled == 'true'/
	);
	assert.match(deploy, /needs\.recover-release\.result == 'success'/);
	assert.match(deploy, /gh release download "\$TAG_NAME"/);
});
