import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const quality = readFileSync(
	new URL('../.github/workflows/quality.yml', import.meta.url),
	'utf8'
);
const release = readFileSync(
	new URL('../.github/workflows/release-please.yml', import.meta.url),
	'utf8'
);

function sliceBetween(source, startMarker, endMarker) {
	const start = source.indexOf(startMarker);
	assert.ok(start >= 0, `Missing marker: ${startMarker}`);

	const end = source.indexOf(endMarker, start + startMarker.length);
	assert.ok(end > start, `Missing marker after ${startMarker}: ${endMarker}`);

	return source.slice(start, end);
}

test('Quality produces exact read-only release evidence for main pushes', () => {
	const permissions = sliceBetween(quality, '\npermissions:\n', '\njobs:\n');
	assert.equal(permissions, '\npermissions:\n  contents: read\n');

	const qualityJob = sliceBetween(
		quality,
		'\n  quality:\n',
		'\n  quality-gate:\n'
	);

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
	assert.match(
		qualityJob,
		/actions\/upload-artifact@043fb46d1a93c77aae656e7c1c64a875d1fc6a0a/
	);
});

test('normal publisher admits only canonical exact Quality evidence', () => {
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

	assert.ok(
		releasePlease.indexOf('git/ref/heads/main') <
			releasePlease.indexOf('googleapis/release-please-action@'),
		'exact main binding must precede Release Please mutation'
	);
	assert.match(
		releasePlease,
		/RAN_QUALITY_COMMIT: \$\{\{ github\.event\.workflow_run\.head_sha \}\}/
	);
});

test('normal asset publisher consumes exact Quality artifact without source execution', () => {
	const publisher = sliceBetween(
		release,
		'\n  package-release:\n',
		'\n  package-release-build:\n'
	);

	assert.match(publisher, /permissions:\n      actions: read\n      contents: write/);
	assert.match(
		publisher,
		/name: ran-duplicate-detector-release-\$\{\{ github\.event\.workflow_run\.id \}\}-\$\{\{ github\.event\.workflow_run\.run_attempt \}\}/
	);
	assert.match(publisher, /run-id: \$\{\{ github\.event\.workflow_run\.id \}\}/);
	assert.match(
		publisher,
		/RAN_QUALITY_COMMIT: \$\{\{ github\.event\.workflow_run\.head_sha \}\}/
	);
	assert.match(publisher, /release_id="\$\(jq -er '\.id'/);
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
			`Privileged publisher executes source: ${forbidden}`
		);
	}
});

test('manual recovery isolates historical source from write authority', () => {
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

	assert.match(
		build,
		/if: github\.event_name == 'workflow_dispatch' && github\.ref == 'refs\/heads\/main'/
	);
	assert.match(build, /permissions:\n      contents: read\n    env:/);
	assert.ok(!build.includes('contents: write'));
	assert.ok(!build.includes('GH_TOKEN'));
	assert.match(build, /persist-credentials: false/);
	assert.match(build, /ref: \$\{\{ env\.TAG_NAME \}\}/);
	assert.match(build, /git rev-parse "\$\{TAG_NAME\}\^\{commit\}"/);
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
	assert.match(publisher, /release_id="\$\(jq -er '\.id'/);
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
