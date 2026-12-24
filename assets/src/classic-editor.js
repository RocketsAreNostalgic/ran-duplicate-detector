/**
 * Adds the title check to the Classic Editor.
 *
 * Checks the title shortly after it changes, or after a save changes it. Owns the
 * `.ran-duplicate-detector-classic` control that PHP prints below the title, and
 * moves its button to the end of the title field. An icon inside the field shows
 * how the last check went. When the publishing safeguard is on, it also holds
 * back the form while an exact match waits for confirmation.
 *
 * Needs the `ranDuplicateDetector` settings that WordPress prints before this
 * script. Listens for input on `#title` and for submit on `#post`.
 */

/**
 * One post with the same or a similar title, from the check route.
 *
 * @typedef {Object} TitleMatch
 * @property {number}               id       Post ID.
 * @property {string}               title    Post title.
 * @property {string}               type     Post type.
 * @property {string}               status   Post status.
 * @property {string}               details  Post type and status, such as "(Post, Scheduled)".
 * @property {'exact' | 'possible'} match    How close the title is.
 * @property {string}               edit_url Edit link, or empty if the user can't edit the post.
 * @property {string}               view_url Link to the post.
 */

/**
 * Response from the check route.
 *
 * @typedef {Object} CheckResult
 * @property {string}       title     Title that was checked.
 * @property {TitleMatch[]} matches   Matching posts, exact matches first.
 * @property {boolean}      too_short Whether the title is too short to check.
 * @property {boolean}      truncated Whether there are more similar titles than shown.
 */

/**
 * How to show a warning that needs confirmation.
 *
 * @typedef {Object} ResultActions
 * @property {boolean}  [focus]     Whether to move focus to the warning.
 * @property {boolean}  [quiet]     Whether to let a screen reader finish before the warning.
 * @property {string}   [label]     Text of the confirm button.
 * @property {Function} [onGoBack]  Called when the user goes back to edit.
 * @property {Function} [onApprove] Called when the user confirms. Without it, no buttons are shown.
 */

/**
 * Sets up the control and the safeguard, unless WordPress or the settings are missing.
 *
 * @param {?Object} wp     WordPress scripts, from `window.wp`.
 * @param {?Object} config Settings, from `window.ranDuplicateDetector`.
 */
(function (wp, config) {
	'use strict';

	if (!wp || !config) {
		return;
	}

	const { copy } = config;
	// How long to wait after the last change to the title, in milliseconds.
	const checkDelay = 2000;

	/**
	 * Removes everything inside an element.
	 *
	 * @param {HTMLElement} element Element to empty.
	 */
	const clear = (element) => {
		while (element.firstChild) {
			element.removeChild(element.firstChild);
		}
	};

	/**
	 * Tells whether a result has an exact match.
	 *
	 * @param {CheckResult} result Check result.
	 * @return {boolean} Whether any match is exact.
	 */
	const hasExactMatch = (result) =>
		(result.matches || []).some((match) => match.match === 'exact');

	/**
	 * Shows one line of text in a WordPress notice.
	 *
	 * @param {HTMLElement}         target  Element to fill.
	 * @param {'error' | 'warning'} status  Kind of notice.
	 * @param {string}              message Text to show.
	 */
	const renderMessage = (target, status, message) => {
		clear(target);
		const notice = document.createElement('div');
		notice.className = `notice notice-${status} inline`;
		// WordPress takes the space above and below from the paragraph.
		const text = document.createElement('p');
		text.textContent = message;
		notice.appendChild(text);
		target.appendChild(notice);
	};

	/**
	 * Shows what a check found.
	 *
	 * @param {HTMLElement}   target    Element to fill.
	 * @param {CheckResult}   result    Check result.
	 * @param {ResultActions} [actions] How to show a warning that needs confirmation.
	 */
	const render = (target, result, actions = {}) => {
		if (result.too_short) {
			renderMessage(target, 'warning', copy.tooShort);
			return;
		}
		clear(target);
		const matches = result.matches || [];
		if (!matches.length) {
			// The tick in the title field says this to everyone else.
			const message = document.createElement('p');
			message.className = 'screen-reader-text';
			message.textContent = copy.noMatches;
			target.appendChild(message);
			return;
		}

		const notice = document.createElement('div');
		/**
		 * Lists matching posts, with edit links where the user can edit them.
		 *
		 * @param {TitleMatch[]} items Posts to list.
		 * @return {HTMLUListElement} List.
		 */
		const renderMatches = (items) => {
			const list = document.createElement('ul');
			list.className = 'ran-duplicate-detector-results';
			items.forEach((match) => {
				const item = document.createElement('li');
				if (match.edit_url) {
					const link = document.createElement('a');
					link.href = match.edit_url;
					link.textContent = match.title;
					item.appendChild(link);
				} else {
					item.appendChild(document.createTextNode(match.title));
				}
				item.appendChild(document.createTextNode(' ' + match.details));
				list.appendChild(item);
			});
			return list;
		};
		/**
		 * Adds a line of text to the warning.
		 *
		 * @param {string} text      Text to add.
		 * @param {string} className Class for the line.
		 */
		const appendText = (text, className) => {
			const line = document.createElement('p');
			line.className = className;
			line.textContent = text;
			notice.appendChild(line);
		};
		const exactMatches = matches.filter((match) => match.match === 'exact');
		const likelyMatches = matches.filter(
			(match) => match.match !== 'exact'
		);
		notice.className =
			'notice notice-error inline ran-duplicate-detector-notice';
		appendText(copy.warningHeading, 'ran-duplicate-detector-warning');
		if (exactMatches.length) {
			if (!actions.quiet) {
				notice.setAttribute('role', 'alert');
			}
			notice.tabIndex = -1;
			appendText(
				copy.exactMatches,
				'ran-duplicate-detector-result-heading'
			);
			notice.appendChild(renderMatches(exactMatches));
		}
		if (likelyMatches.length) {
			appendText(
				copy.likelyMatches,
				'ran-duplicate-detector-result-heading'
			);
			notice.appendChild(renderMatches(likelyMatches));
		}
		if (actions.onApprove) {
			appendText(copy.requiresConfirmation, 'description');

			const controls = document.createElement('p');
			const returnButton = document.createElement('button');
			returnButton.type = 'button';
			returnButton.className = 'button';
			returnButton.textContent = copy.goBackAndEdit;
			returnButton.addEventListener('click', () => actions.onGoBack());
			const approveButton = document.createElement('button');
			approveButton.type = 'button';
			approveButton.className = 'button button-primary';
			approveButton.textContent = actions.label;
			approveButton.addEventListener('click', () => actions.onApprove());
			controls.append(
				returnButton,
				document.createTextNode(' '),
				approveButton
			);
			notice.appendChild(controls);
		}
		if (result.truncated) {
			appendText(copy.truncated, 'description');
		}
		target.appendChild(notice);
		if (actions.focus) {
			notice.focus();
		}
	};

	document.addEventListener('DOMContentLoaded', () => {
		const container = document.querySelector(
			'.ran-duplicate-detector-classic'
		);
		const title = document.querySelector('#title');
		const form = document.querySelector('#post');
		if (!container || !title || !form) {
			return;
		}
		const button = container.querySelector('[data-ran-duplicate-check]');
		const target = container.querySelector('[data-ran-duplicate-result]');
		// Shows how the last check went. The result below says the same in words.
		const icon = document.createElement('span');
		icon.className = 'ran-duplicate-detector-icon';
		icon.setAttribute('aria-hidden', 'true');
		title.after(icon, button);
		title.parentElement.classList.add('ran-duplicate-detector-title');
		button.hidden = false;
		/**
		 * Gives the ring around the title and button the admin color scheme's color.
		 */
		const matchFocusColor = () =>
			title.parentElement.style.setProperty(
				'--ran-duplicate-detector-focus',
				title.ownerDocument.defaultView.getComputedStyle(title)
					.borderTopColor
			);
		title.addEventListener('focus', matchFocusColor);
		if (title.matches(':focus')) {
			matchFocusColor();
		}
		let allowNextSubmit = false;
		let approvedFingerprint = '';
		let pendingSubmitter = null;
		let latestCheck = 0;
		let checkTimer = 0;
		// Saving reloads the page, so the title from before the save is kept here.
		const beforeSaveKey = `ran-duplicate-detector-${container.dataset.postId}`;
		let titleBeforeSave = null;
		try {
			titleBeforeSave = window.sessionStorage.getItem(beforeSaveKey);
			window.sessionStorage.removeItem(beforeSaveKey);
		} catch {
			// Without storage, a published post counts as unchanged.
		}
		let holdingTitle = false;
		let wasReadOnly = false;

		/**
		 * Collects the fields that the plugin's routes need.
		 *
		 * @return {{title: string, post_id: string, post_type: string}} Request data.
		 */
		const state = () => ({
			title: title.value,
			post_id: container.dataset.postId,
			post_type: container.dataset.postType,
		});
		/**
		 * Identifies the title on this post, so an approval isn't reused after an edit.
		 *
		 * @return {string} Post ID, type and trimmed title.
		 */
		const currentFingerprint = () =>
			`${container.dataset.postId}:${container.dataset.postType}:${title.value.trim()}`;
		/**
		 * Changes the icon inside the title field.
		 *
		 * @param {'' | 'unchecked' | 'busy' | 'clear' | 'found'} name Icon to show, or empty for none.
		 */
		const setIcon = (name) => {
			icon.dataset.state = name;
		};
		/**
		 * Shows that the title hasn't been checked, unless it is empty.
		 */
		const setUnchecked = () =>
			setIcon(title.value.trim() ? 'unchecked' : '');
		setIcon('');
		/**
		 * Shows a message below the title, such as why a check failed.
		 *
		 * @param {string}              message  Text to show.
		 * @param {'error' | 'warning'} [status] Kind of notice.
		 */
		const showProblem = (message, status = 'error') => {
			setUnchecked();
			renderMessage(target, status, message);
		};
		/**
		 * Shows what a check found, below the title and in its icon.
		 *
		 * @param {CheckResult}   result    Check result.
		 * @param {ResultActions} [actions] How to show a warning that needs confirmation.
		 */
		const showResult = (result, actions) => {
			if (result.too_short) {
				setUnchecked();
			} else {
				setIcon(result.matches?.length ? 'found' : 'clear');
			}
			// Some sites hide the title and build it from other fields.
			if (!title.offsetParent) {
				title.closest('#titlediv')?.after(container);
			}
			render(target, result, actions);
		};
		/**
		 * Shows whether a request is running.
		 *
		 * @param {boolean} busy Whether a request is running.
		 */
		const setBusy = (busy) => {
			// Unlike the disabled attribute, this keeps keyboard focus.
			button.setAttribute('aria-disabled', String(busy));
			if (busy) {
				setIcon('busy');
			}
		};
		/**
		 * Stops the title being edited during a request, or allows it again.
		 *
		 * Something else on the site may keep the title read-only, so that is
		 * put back afterwards.
		 *
		 * @param {boolean} hold Whether to stop edits.
		 */
		const holdTitle = (hold) => {
			if (hold && !holdingTitle) {
				wasReadOnly = title.readOnly;
			}
			holdingTitle = hold;
			title.readOnly = hold || wasReadOnly;
		};
		/**
		 * Asks the server for posts with the same or a similar title.
		 *
		 * @return {Promise<CheckResult>} Check result.
		 */
		const runCheck = () =>
			wp.apiFetch({
				path: config.route,
				method: 'POST',
				data: state(),
			});
		/**
		 * Submits the form without checking it again.
		 *
		 * @param {?HTMLElement} submitter Button that submitted the form, if any.
		 */
		const submitThrough = (submitter) => {
			allowNextSubmit = true;
			form.requestSubmit(submitter || undefined);
			window.setTimeout(() => {
				allowNextSubmit = false;
			}, 0);
		};
		/**
		 * Picks the confirm button's text to match the button that was used.
		 *
		 * @param {?HTMLElement} submitter Button that submitted the form, if any.
		 * @return {string} Button text.
		 */
		const submitLabel = (submitter) =>
			submitter?.name === 'publish' || submitter?.id === 'publish'
				? copy.publishAnyway
				: copy.saveAnyway;
		/**
		 * Warns about an exact match and lets the user confirm it.
		 *
		 * @param {CheckResult}  result    Check result.
		 * @param {?HTMLElement} submitter Button that submitted the form, if any.
		 */
		const showExactWarning = (result, submitter) => {
			pendingSubmitter = submitter;
			showResult(result, {
				focus: true,
				label: submitLabel(submitter),
				onGoBack: () => title.focus(),
				onApprove: () => {
					// A confirmation for this title is already running.
					if (holdingTitle) {
						return;
					}
					setBusy(true);
					// The approval is only for this title.
					holdTitle(true);
					wp.apiFetch({
						path: config.overrideRoute,
						method: 'POST',
						data: state(),
					})
						.then((response) => {
							approvedFingerprint = currentFingerprint();
							let override = form.querySelector(
								'[name="_ran_duplicate_detector_override"]'
							);
							if (!override) {
								override = document.createElement('input');
								override.type = 'hidden';
								override.name =
									'_ran_duplicate_detector_override';
								form.appendChild(override);
							}
							override.value = response.token;
							// Something else may still stop the save.
							setIcon('found');
							submitThrough(pendingSubmitter);
						})
						.catch((response) => {
							showProblem(
								response.message || copy.overrideFailed
							);
							// Leave focus alone if the writer moved on.
							const { activeElement, body } =
								button.ownerDocument;
							if (activeElement === body) {
								button.focus();
							}
						})
						.finally(() => {
							setBusy(false);
							holdTitle(false);
						});
				},
			});
		};
		/**
		 * Tells whether a button previews or deletes the post, so it needs no check.
		 *
		 * @param {?HTMLElement} submitter Button that submitted the form, if any.
		 * @return {boolean} Whether to skip the check.
		 */
		const isBypassedAction = (submitter) =>
			submitter?.name === 'wp-preview' ||
			submitter?.id === 'post-preview' ||
			submitter?.name === 'deletepost' ||
			submitter?.id === 'delete-action';

		/**
		 * Stops an automatic check, and drops the result of one that is running.
		 */
		const replaceCheck = () => {
			window.clearTimeout(checkTimer);
			latestCheck += 1;
		};
		/**
		 * Checks the title after a delay, and only shows an icon if nothing matches.
		 *
		 * Skips a published post until its title changes, because nothing about
		 * it needs a decision. The last save may have changed it, on a site that
		 * builds titles from other fields.
		 *
		 * @param {number} delay How long to wait, in milliseconds.
		 */
		const scheduleCheck = (delay) => {
			replaceCheck();
			const isSettled =
				['publish', 'private'].includes(
					form.querySelector('#original_post_status')?.value
				) &&
				title.value === title.defaultValue &&
				[null, title.value].includes(titleBeforeSave);
			if (isSettled || !title.value.trim()) {
				setIcon('');
				return;
			}
			const request = latestCheck;
			checkTimer = window.setTimeout(() => {
				setIcon('busy');
				runCheck()
					.then((result) => {
						if (request !== latestCheck) {
							return;
						}
						if (result.too_short) {
							setUnchecked();
							return;
						}
						showResult(result, { quiet: true });
					})
					.catch(() => {
						// The button and the safeguard still report a failed check.
						if (request === latestCheck) {
							setUnchecked();
						}
					});
			}, delay);
		};

		title.addEventListener('input', () => {
			approvedFingerprint = '';
			clear(target);
			setUnchecked();
			scheduleCheck(checkDelay);
		});
		scheduleCheck(0);

		button.addEventListener('click', () => {
			if (button.getAttribute('aria-disabled') === 'true') {
				return;
			}
			if (!title.value.trim()) {
				showProblem(copy.emptyTitle, 'warning');
				return;
			}
			replaceCheck();
			const request = latestCheck;
			setBusy(true);
			runCheck()
				.then((result) => {
					if (request !== latestCheck) {
						return;
					}
					if (config.preSaveGuard && hasExactMatch(result)) {
						showExactWarning(result, null);
						return;
					}
					showResult(result);
				})
				.catch((response) => {
					if (request !== latestCheck) {
						return;
					}
					showProblem(response.message || copy.checkFailed);
				})
				// A save that started meanwhile is still busy.
				.finally(() => setBusy(holdingTitle));
		});

		form.addEventListener(
			'submit',
			(event) => {
				try {
					window.sessionStorage.setItem(
						beforeSaveKey,
						title.defaultValue
					);
				} catch {
					// Storage can be full or blocked. The safeguard must still run.
				}
				if (
					!config.preSaveGuard ||
					allowNextSubmit ||
					isBypassedAction(event.submitter)
				) {
					return;
				}
				event.preventDefault();
				event.stopImmediatePropagation();
				// A check or approval for this title is already running.
				if (holdingTitle) {
					return;
				}
				if (
					!title.value.trim() ||
					approvedFingerprint === currentFingerprint()
				) {
					submitThrough(event.submitter);
					return;
				}
				replaceCheck();
				setBusy(true);
				// The form must be sent with the title that was checked.
				holdTitle(true);
				runCheck()
					.then((result) => {
						if (hasExactMatch(result)) {
							showExactWarning(result, event.submitter);
							return;
						}
						showResult(result);
						submitThrough(event.submitter);
					})
					.catch((response) => {
						showProblem(response.message || copy.checkFailed);
						submitThrough(event.submitter);
					})
					.finally(() => {
						setBusy(false);
						holdTitle(false);
					});
			},
			true
		);
	});
})(window.wp, window.ranDuplicateDetector);
