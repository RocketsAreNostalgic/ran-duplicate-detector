/**
 * Checks the release and deploy workflows, and the evidence that CI builds.
 */

import assert from 'node:assert/strict';
import {
	cpSync,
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

test('a deployment removes deleted plugin files and listing pictures', () => {
	const work = mkdtempSync(join(tmpdir(), 'ran-deploy-removal-'));
	try {
		// A stand-in for Subversion: what WordPress.org has, and the calls made to it.
		const log = join(work, 'svn.log');
		mkdirSync(join(work, 'bin'));
		writeFileSync(
			join(work, 'bin/svn'),
			`#!/bin/bash
echo "$*" >> "$SVN_LOG"
case "$1" in
	checkout)
		mkdir -p "$3/trunk" "$3/assets"
		touch "$3/trunk/old.php" "$3/assets/old picture.png" ;;
	status)
		for file in trunk/old.php "assets/old picture.png"; do
			path="$2/\${file#"$(basename "$2")"/}"
			if [[ "$file" == "$(basename "$2")"/* && ! -e "$path" ]]; then echo "!       $path"; fi
		done ;;
	ls) exit 1 ;;
esac
`,
			{ mode: 0o755 }
		);

		const plugin = join(work, 'plugin');
		const script = 'scripts/deploy-wordpress-org.sh';
		mkdirSync(join(plugin, 'wordpress-org/assets'), { recursive: true });
		cpSync(new URL(script, root), join(plugin, script));
		writeFileSync(join(plugin, 'wordpress-org/assets/new.png'), '');
		writeFileSync(
			join(plugin, 'wordpress-org/deployment.json'),
			JSON.stringify({
				...deployment,
				enabled: true,
				wordpressOrgSlug: 'example',
			})
		);
		const packaged = `${deployment.packageSlug}/${deployment.mainPluginFile}`;
		mkdirSync(join(work, deployment.packageSlug));
		writeFileSync(join(work, packaged), '<?php');

		/**
		 * Runs a command in the test folder, and fails the test if it fails.
		 *
		 * @param {string}   command Command name.
		 * @param {string[]} args    Arguments.
		 * @return {string} Its output.
		 */
		const run = (command, args) => {
			const result = spawnSync(command, args, {
				cwd: work,
				encoding: 'utf8',
				// Nothing else is passed on: a GIT_DIR would send the commit below to another repository.
				env: {
					PATH: join(work, 'bin') + ':' + process.env.PATH,
					SVN_LOG: log,
					WORDPRESS_ORG_USERNAME: 'example',
					WORDPRESS_ORG_PASSWORD: 'example',
				},
			});
			assert.equal(result.status, 0, result.stderr);
			return result.stdout.trim();
		};
		const git = ['-C', plugin, '-c', 'user.name=T', '-c', 'user.email=t@t'];
		run('git', ['init', '-q', plugin]);
		run('git', [
			...git,
			'commit',
			'-q',
			'--no-gpg-sign',
			'--allow-empty',
			'-m',
			'x',
		]);
		run('zip', ['-qD', 'x.zip', packaged]);
		const checksum = run('sha256sum', ['x.zip']);
		writeFileSync(join(work, 'x.zip.sha256'), checksum + '\n');
		writeFileSync(
			join(work, 'x.json'),
			JSON.stringify({
				version: '1.0.0',
				tag: 'v1.0.0',
				archive: 'x.zip',
				sha256: checksum.split(' ')[0],
				files: [packaged],
				commit: run('git', ['-C', plugin, 'rev-parse', 'HEAD']),
				packageSlug: deployment.packageSlug,
				mainPluginFile: deployment.mainPluginFile,
				wordpressOrgSlug: 'example',
			})
		);

		run('bash', [
			join(plugin, script),
			join(work, 'x.zip'),
			join(work, 'x.zip.sha256'),
			join(work, 'x.json'),
			'--sync-assets',
		]);
		const removed = readFileSync(log, 'utf8')
			.split('\n')
			.filter((line) => line.startsWith('rm '))
			.map((line) => line.replace(/.*\/svn\//, ''));
		assert.deepEqual(removed, ['trunk/old.php', 'assets/old picture.png']);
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
