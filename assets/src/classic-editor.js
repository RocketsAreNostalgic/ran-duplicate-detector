(function (wp, config) {
	'use strict';

	if (!wp || !config) {
		return;
	}

	const { __, sprintf } = wp.i18n;
	const { copy } = config;

	const clear = (element) => {
		while (element.firstChild) {
			element.removeChild(element.firstChild);
		}
	};

	const hasExactMatch = (result) =>
		(result.matches || []).some((match) => match.match === 'exact');

	const render = (target, result, actions = {}) => {
		clear(target);
		if (result.too_short) {
			const notice = document.createElement('div');
			notice.className = 'notice notice-warning inline';
			notice.textContent = copy.tooShort;
			target.appendChild(notice);
			return;
		}
		const matches = result.matches || [];
		if (!matches.length) {
			const notice = document.createElement('div');
			notice.className = 'notice notice-success inline';
			notice.textContent = copy.noMatches;
			target.appendChild(notice);
			return;
		}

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
				item.appendChild(
					document.createTextNode(
						' ' +
							sprintf(
								/* translators: 1: post type, 2: post status. */
								__('(%1$s, %2$s)', 'ran-duplicate-detector'),
								match.type,
								match.status
							)
					)
				);
				list.appendChild(item);
			});
			return list;
		};
		const appendHeading = (container, text) => {
			const heading = document.createElement('p');
			heading.className = 'ran-duplicate-detector-result-heading';
			heading.textContent = text;
			container.appendChild(heading);
		};
		const appendTruncated = (container) => {
			if (!result.truncated) {
				return;
			}
			const notice = document.createElement('p');
			notice.className = 'description ran-duplicate-detector-truncated';
			notice.textContent = copy.truncated;
			container.appendChild(notice);
		};
		const exactMatches = matches.filter((match) => match.match === 'exact');
		const likelyMatches = matches.filter(
			(match) => match.match !== 'exact'
		);
		if (exactMatches.length) {
			const notice = document.createElement('div');
			notice.className =
				'notice notice-warning inline ran-duplicate-detector-exact-notice';
			notice.setAttribute('role', 'alert');
			notice.tabIndex = -1;
			appendHeading(notice, copy.exactMatch);
			notice.appendChild(renderMatches(exactMatches));
			if (likelyMatches.length) {
				appendHeading(notice, copy.likelyMatch);
				notice.appendChild(renderMatches(likelyMatches));
			}
			if (actions.onApprove) {
				const description = document.createElement('p');
				description.className =
					'description ran-duplicate-detector-confirmation';
				description.textContent = copy.requiresConfirmation;
				notice.appendChild(description);

				const controls = document.createElement('p');
				controls.className =
					'ran-duplicate-detector-confirmation-controls';
				const returnButton = document.createElement('button');
				returnButton.type = 'button';
				returnButton.className = 'button';
				returnButton.textContent = copy.goBackAndEdit;
				returnButton.addEventListener('click', () =>
					actions.onGoBack()
				);
				const approveButton = document.createElement('button');
				approveButton.type = 'button';
				approveButton.className = 'button button-primary';
				approveButton.textContent = actions.label;
				approveButton.addEventListener('click', () =>
					actions.onApprove()
				);
				controls.append(
					returnButton,
					document.createTextNode(' '),
					approveButton
				);
				notice.appendChild(controls);
			}
			appendTruncated(notice);
			target.appendChild(notice);
			if (actions.focus) {
				notice.focus();
			}
			return;
		}
		appendHeading(target, copy.likelyMatch);
		target.appendChild(renderMatches(likelyMatches));
		appendTruncated(target);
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
		const spinner = container.querySelector('.spinner');
		const target = container.querySelector('[data-ran-duplicate-result]');
		let allowNextSubmit = false;
		let approvedFingerprint = '';
		let pendingSubmitter = null;

		const state = () => ({
			title: title.value,
			post_id: container.dataset.postId,
			post_type: container.dataset.postType,
		});
		const currentFingerprint = () =>
			`${container.dataset.postId}:${container.dataset.postType}:${title.value.trim()}`;
		const setBusy = (busy) => {
			button.disabled = busy;
			spinner.classList.toggle('is-active', busy);
		};
		const runCheck = () =>
			wp.apiFetch({
				path: config.route,
				method: 'POST',
				data: state(),
			});
		const submitThrough = (submitter) => {
			allowNextSubmit = true;
			form.requestSubmit(submitter || undefined);
			window.setTimeout(() => {
				allowNextSubmit = false;
			}, 0);
		};
		const submitLabel = (submitter) =>
			submitter?.name === 'publish' || submitter?.id === 'publish'
				? copy.publishAnyway
				: copy.saveAnyway;
		const showExactWarning = (result, submitter) => {
			pendingSubmitter = submitter;
			render(target, result, {
				focus: true,
				label: submitLabel(submitter),
				onGoBack: () => title.focus(),
				onApprove: () => {
					setBusy(true);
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
							submitThrough(pendingSubmitter);
						})
						.catch((response) => {
							clear(target);
							target.textContent =
								response.message || copy.overrideFailed;
						})
						.finally(() => setBusy(false));
				},
			});
		};
		const isBypassedAction = (submitter) =>
			submitter?.name === 'wp-preview' ||
			submitter?.id === 'post-preview' ||
			submitter?.name === 'deletepost' ||
			submitter?.id === 'delete-action';

		title.addEventListener('input', () => {
			approvedFingerprint = '';
			clear(target);
		});

		button.addEventListener('click', () => {
			if (!title.value.trim()) {
				clear(target);
				target.textContent = copy.emptyTitle;
				return;
			}
			setBusy(true);
			runCheck()
				.then((result) => {
					if (config.preSaveGuard && hasExactMatch(result)) {
						showExactWarning(result, null);
						return;
					}
					render(target, result);
				})
				.catch((response) => {
					clear(target);
					target.textContent = response.message || copy.checkFailed;
				})
				.finally(() => setBusy(false));
		});

		form.addEventListener(
			'submit',
			(event) => {
				if (
					!config.preSaveGuard ||
					allowNextSubmit ||
					isBypassedAction(event.submitter)
				) {
					return;
				}
				event.preventDefault();
				event.stopImmediatePropagation();
				if (
					!title.value.trim() ||
					approvedFingerprint === currentFingerprint()
				) {
					submitThrough(event.submitter);
					return;
				}
				setBusy(true);
				runCheck()
					.then((result) => {
						if (hasExactMatch(result)) {
							showExactWarning(result, event.submitter);
							return;
						}
						render(target, result);
						submitThrough(event.submitter);
					})
					.catch((response) => {
						clear(target);
						target.textContent =
							response.message || copy.checkFailed;
						submitThrough(event.submitter);
					})
					.finally(() => setBusy(false));
			},
			true
		);
	});
})(window.wp, window.ranDuplicateDetector);
