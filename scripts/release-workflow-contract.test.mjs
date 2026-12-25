/**
 * Checks the release and deploy workflows, and the evidence that CI builds.
 */

import assert from 'node:assert/strict';
import {
	existsSync,
	readFileSync,
	mkdtempSync,
	rmSync,
	writeFileSync,
	mkdirSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { spawnSync } from 'node:child_process';
import test from 'node:test';

const root = new URL('../', import.meta.url);
/**
 * Reads a file in this repository.
 *
 * @param {string} path Path from the repository root.
 * @return {string} File contents.
 */
const read = (path) => readFileSync(new URL(path, root), 'utf8');
const quality = read('.github/workflows/quality.yml');
const release = read('.github/workflows/release-please.yml');
const downstream = read('.github/workflows/deploy-wordpress-org.yml');
const config = JSON.parse(read('release-please-config.json'));
const deployment = JSON.parse(read('wordpress-org/deployment.json'));

test('shared Profile B is the sole generic release caller', () => {
	assert.equal(
		existsSync(new URL('.github/workflows/release-publisher.yml', root)),
		false
	);
	assert.match(release, /workflow_run:\s*\n\s*workflows: \[Quality\]/);
	assert.match(
		release,
		/release-profile-b\.yml@e2fb19244a301a62f8fae2a80536898adf21fe22/
	);
	assert.match(
		release,
		/expected-workflow-path: \.github\/workflows\/quality\.yml/
	);
	assert.match(release, /artifact-prefix: ran-duplicate-detector-release/);
	assert.ok(!release.includes('workflow_dispatch:'));
	for (const disallowed of [
		'gh release create',
		'gh release upload',
		'--clobber',
		'autorelease: tagged',
	]) {
		assert.ok(!release.includes(disallowed), disallowed);
	}
	assert.equal(config.draft, true);
	assert.equal(config['always-update'], true);
	assert.equal(config['force-tag-creation'], true);
	assert.notEqual(config['skip-github-release'], true);
});

test('ordinary and dispatched candidate Quality build exact named evidence', () => {
	assert.match(quality, /pull_request:\s*\n\s*push:/);
	assert.match(quality, /workflow_dispatch:/);
	assert.ok(
		quality.includes(
			"RAN_EXPECTED_SHA: ${{ github.event_name == 'pull_request' && github.event.pull_request.head.sha || github.sha }}"
		)
	);
	assert.ok(
		quality.includes('test "$(git rev-parse HEAD)" = "$RAN_EXPECTED_SHA"')
	);
	assert.ok(quality.includes('bash scripts/create-release-assets.sh "$tag"'));
	assert.match(quality, /schema:"ran-profile-b-promotion",schema_version:1/);
	assert.ok(
		quality.includes(
			'quality_commit:$commit,source_commit:$commit,tag:$tag'
		)
	);
	assert.ok(
		quality.includes(
			'assets:[{name:$archive_name,sha256:$archive_sha},{name:$checksum_name,sha256:$checksum_sha},{name:$manifest_name,sha256:$manifest_sha}]'
		)
	);
	assert.ok(
		quality.includes(
			'ran-duplicate-detector-release-${{ github.run_id }}-${{ github.run_attempt }}'
		)
	);
	assert.match(quality, /if: always\(\)\s*\n\s*name: quality/);
	assert.ok(!quality.includes("if: github.event_name == 'push'"));
});

test('disabled WordPress.org contract has no bypass or credential-bearing observer', () => {
	assert.equal(deployment.enabled, false);
	assert.equal(deployment.syncListingAssets, false);
	assert.equal(deployment.wordpressOrgSlug, '');
	assert.ok(!downstream.includes('workflow_dispatch:'));
	assert.match(downstream, /environment: wordpress-org/);
	assert.match(
		downstream,
		/needs\.contract\.outputs\.deploy-required == 'true'/
	);
	assert.match(downstream, /\.draft == false and \.immutable == true/);
	assert.ok(
		downstream.includes(
			'if jq -e \'.prerelease == true\' <<< "$release" >/dev/null; then'
		)
	);
	assert.match(downstream, /sha256sum/);
	assert.match(downstream, /permissions:\s*\n\s*contents: read/);
	assert.ok(
		!read('scripts/deploy-wordpress-org.sh').includes('--allow-disabled')
	);

	const work = mkdtempSync(join(tmpdir(), 'ran-deploy-disabled-'));
	try {
		const fakeBin = join(work, 'bin');
		mkdirSync(fakeBin);
		const marker = join(work, 'svn-called');
		writeFileSync(
			join(fakeBin, 'svn'),
			'#!/bin/sh\ntouch "' + marker + '"\nexit 99\n',
			{ mode: 0o755 }
		);
		const env = { ...process.env, PATH: fakeBin + ':' + process.env.PATH };
		for (const args of [
			['missing.zip', 'missing.sha256', 'missing.manifest.json'],
			[
				'missing.zip',
				'missing.sha256',
				'missing.manifest.json',
				'--allow-disabled',
			],
		]) {
			const result = spawnSync(
				'bash',
				['scripts/deploy-wordpress-org.sh', ...args],
				{
					cwd: new URL('.', root),
					env,
					encoding: 'utf8',
				}
			);
			assert.notEqual(result.status, 0);
			assert.match(
				result.stderr,
				args.length === 3
					? /Routine WordPress.org deployment is disabled/
					: /Unknown deployment option/
			);
			assert.equal(
				existsSync(marker),
				false,
				'disabled deployment must not call SVN'
			);
		}
	} finally {
		rmSync(work, { recursive: true, force: true });
	}
});

test('downstream release identity rejects mismatched or mutable publication', () => {
	const filter = downstream.match(
		/jq -e --arg sha "\$RAN_SOURCE_SHA" --arg tag "\$tag" \\\n\s*'([^']+)' \\\n\s*<<< "\$release" >\/dev\/null/
	)?.[1];
	assert.ok(filter, 'extract the actual downstream release identity filter');
	const source = 'a'.repeat(40);
	const exact = {
		tag_name: 'v0.2.3',
		target_commitish: source,
		draft: false,
		immutable: true,
		prerelease: false,
	};
	for (const [name, candidate, expected] of [
		['stable', exact, true],
		['prerelease', { ...exact, prerelease: true }, true],
		['wrong tag', { ...exact, tag_name: 'v0.2.2' }, false],
		['wrong commit', { ...exact, target_commitish: 'b'.repeat(40) }, false],
		['draft', { ...exact, draft: true }, false],
		['mutable', { ...exact, immutable: false }, false],
		['invalid prerelease', { ...exact, prerelease: 'false' }, false],
	]) {
		const result = spawnSync(
			'jq',
			['-e', '--arg', 'sha', source, '--arg', 'tag', 'v0.2.3', filter],
			{
				input: JSON.stringify(candidate),
				encoding: 'utf8',
			}
		);
		assert.equal(
			result.status === 0,
			expected,
			`${name}: ${result.stderr}`
		);
	}
});
