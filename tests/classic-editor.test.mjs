/**
 * Tests which text the Classic Editor's confirm button gets.
 *
 * Runs the real script with just enough of a page for it to find an exact match.
 */

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { setImmediate } from 'node:timers/promises';
import { runInNewContext } from 'node:vm';

const script = readFileSync(
	new URL('../assets/src/classic-editor.js', import.meta.url),
	'utf8'
);

/** Does nothing. */
const noop = () => {};

/** Stands in for an element. Does only what the script needs. */
class FakeElement {
	children = [];
	classList = { add: noop };
	dataset = {};
	listeners = {};
	offsetParent = {};
	after = noop;
	focus = noop;
	getAttribute = noop;
	matches = noop;
	querySelector = noop;
	setAttribute = noop;
	append(...items) {
		this.children.push(...items);
	}
	appendChild(item) {
		this.children.push(item);
	}
	addEventListener(type, listener) {
		this.listeners[type] = listener;
	}
}

/**
 * Submits a post whose title is already in use, and reads the confirm button.
 *
 * @param {Object}  submitter  ID and name of the button that was pressed.
 * @param {boolean} canPublish Whether the user can publish posts.
 * @return {Promise<string>} Text of the confirm button.
 */
const confirmText = async (submitter, canPublish) => {
	const [container, title, form, button, result, page] = Array.from(
		{ length: 6 },
		() => new FakeElement()
	);
	title.value = 'Summer Show';
	title.parentElement = new FakeElement();
	container.querySelector = (selector) =>
		selector.includes('check') ? button : result;
	const elements = {
		'.ran-duplicate-detector-classic': container,
		'#title': title,
		'#post': form,
	};
	const created = [];
	/**
	 * Creates an element, and keeps it so the test can find it.
	 *
	 * @return {FakeElement} New element.
	 */
	const createElement = () => {
		created.push(new FakeElement());
		return created.at(-1);
	};
	/**
	 * Answers every check with an exact match.
	 *
	 * @return {Promise<Object>} Check result.
	 */
	const apiFetch = async () => ({ matches: [{ match: 'exact' }] });

	runInNewContext(script, {
		document: Object.assign(page, {
			createElement,
			createTextNode: noop,
			querySelector: (selector) => elements[selector],
		}),
		window: {
			clearTimeout: noop,
			setTimeout: noop,
			ranDuplicateDetector: {
				canPublish,
				copy: {
					publishAnyway: 'Publish anyway',
					saveAnyway: 'Save anyway',
					submitAnyway: 'Submit anyway',
				},
				preSaveGuard: true,
			},
			wp: { apiFetch },
		},
	});
	page.listeners.DOMContentLoaded();
	form.listeners.submit({
		preventDefault: noop,
		stopImmediatePropagation: noop,
		submitter,
	});
	await setImmediate();

	return created.find(
		({ className }) => className === 'button button-primary'
	).textContent;
};

// The IDs and names that WordPress gives these buttons.
const publish = { id: 'publish', name: 'publish' };
const update = { id: 'publish', name: 'save' };
const saveDraft = { id: 'save-post', name: 'save' };

for (const [action, submitter, canPublish, expected] of [
	['Publish and Schedule', publish, true, 'Publish anyway'],
	['Submit for Review', publish, false, 'Submit anyway'],
	['Update', update, true, 'Save anyway'],
	['Save Draft', saveDraft, true, 'Save anyway'],
	['Save Draft, for a Contributor', saveDraft, false, 'Save anyway'],
]) {
	test(`${action}: the confirm button says "${expected}"`, async () => {
		assert.equal(await confirmText(submitter, canPublish), expected);
	});
}
