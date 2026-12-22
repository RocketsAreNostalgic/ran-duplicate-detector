(function (wp, config) {
	'use strict';

	if (!wp || !config) {
		return;
	}

	const { __, sprintf } = wp.i18n;
	const apiFetch = wp.apiFetch;
	const { registerPlugin } = wp.plugins;
	const {
		PluginDocumentSettingPanel,
		PluginPostStatusInfo,
		PluginPrePublishPanel,
		store: editorStore,
	} = wp.editor;
	const { Button, Notice } = wp.components;
	const {
		createElement: el,
		Fragment,
		useCallback,
		useEffect,
		useState,
	} = wp.element;
	const { useSelect } = wp.data;
	const { addFilter } = wp.hooks;
	const { copy } = config;
	const saveLock = 'ran-duplicate-detector/exact-match';

	const getEditorState = () => {
		const editor = wp.data.select(editorStore);
		return {
			title: editor.getEditedPostAttribute('title') || '',
			postId: editor.getCurrentPostId() || 0,
			postType: editor.getCurrentPostType() || '',
			status: editor.getEditedPostAttribute('status') || '',
		};
	};

	const fingerprint = (state) =>
		`${state.postId}:${state.postType}:${state.title.trim()}`;
	const hasExactMatch = (result) =>
		(result?.matches || []).some((match) => match.match === 'exact');
	const check = (state) =>
		apiFetch({
			path: config.route,
			method: 'POST',
			data: {
				title: state.title,
				post_id: state.postId,
				post_type: state.postType,
			},
		});

	const guard = {
		approved: '',
		fingerprint: '',
		error: '',
		listeners: new Set(),
		locked: false,
		overrideToken: '',
		pending: false,
		result: null,

		notify() {
			this.listeners.forEach((listener) => listener());
		},

		snapshot() {
			return {
				error: this.error,
				pending: this.pending,
				result: this.result,
			};
		},

		subscribe(listener) {
			this.listeners.add(listener);
			return () => this.listeners.delete(listener);
		},

		setLocked(locked) {
			if (!config.preSaveGuard || this.locked === locked) {
				return;
			}
			this.locked = locked;
			const editor = wp.data.dispatch(editorStore);
			editor[locked ? 'lockPostSaving' : 'unlockPostSaving'](saveLock);
		},

		reconcile(state) {
			const current = fingerprint(state);
			if (this.fingerprint && this.fingerprint !== current) {
				this.approved = '';
				this.error = '';
				this.fingerprint = '';
				this.overrideToken = '';
				this.result = null;
				this.setLocked(false);
				this.notify();
			}
		},

		async check(state) {
			const current = fingerprint(state);
			this.reconcile(state);
			this.pending = true;
			this.error = '';
			this.notify();

			try {
				const result = await check(state);
				if (current !== fingerprint(getEditorState())) {
					return result;
				}
				this.fingerprint = current;
				this.result = result;
				if (hasExactMatch(result) && this.approved !== current) {
					this.setLocked(true);
				} else {
					this.setLocked(false);
				}
				return result;
			} catch (response) {
				this.error = response.message || copy.checkFailed;
				this.setLocked(false);
				throw response;
			} finally {
				this.pending = false;
				this.notify();
			}
		},

		async approve(state) {
			const response = await apiFetch({
				path: config.overrideRoute,
				method: 'POST',
				data: {
					title: state.title,
					post_id: state.postId,
					post_type: state.postType,
				},
			});
			this.approved = fingerprint(state);
			this.overrideToken = response.token;
			this.error = '';
			this.setLocked(false);
			this.notify();
		},
	};

	apiFetch.use((options, next) => {
		const [path] = (options.path || '').split('?');
		const method = (options.method || 'GET').toUpperCase();
		// The route comes from WordPress, as a post type can use its own namespace.
		const isPostSave =
			path === `${config.postsRoute}/${getEditorState().postId}`;
		if (
			guard.overrideToken &&
			isPostSave &&
			['POST', 'PUT', 'PATCH'].includes(method)
		) {
			const token = guard.overrideToken;
			guard.overrideToken = '';
			guard.approved = '';
			options.headers = {
				...(options.headers || {}),
				'X-RAN-Duplicate-Detector-Override': token,
			};
		}
		return next(options);
	});

	if (config.preSaveGuard) {
		addFilter(
			'editor.preSavePost',
			'ran-duplicate-detector/exact-match-safeguard',
			async (post, options = {}) => {
				if (options.isAutosave) {
					return post;
				}

				const state = getEditorState();
				if (!state.title.trim()) {
					return post;
				}

				const current = fingerprint(state);
				if (guard.approved === current) {
					return post;
				}

				const result = await guard.check(state);
				if (hasExactMatch(result)) {
					throw new Error(copy.blockedSave);
				}

				return post;
			}
		);
	}

	const useGuard = ({ postId, postType, title }) => {
		const [, setRevision] = useState(0);
		useEffect(
			() => guard.subscribe(() => setRevision((value) => value + 1)),
			[]
		);
		useEffect(
			() => guard.reconcile({ postId, postType, title }),
			[postId, postType, title]
		);
		return guard.snapshot();
	};

	const Results = ({ onApprove, approving, result, status }) => {
		if (!result) {
			return null;
		}
		if (result.too_short) {
			return el(
				Notice,
				{ status: 'warning', isDismissible: false },
				copy.tooShort
			);
		}
		const matches = result.matches || [];
		if (!matches.length) {
			return el(
				Notice,
				{ status: 'success', isDismissible: false },
				copy.noMatches
			);
		}

		const renderMatches = (items) =>
			el(
				'ul',
				{ className: 'ran-duplicate-detector-results' },
				items.map((match) =>
					el(
						'li',
						{ key: match.id },
						match.edit_url
							? el('a', { href: match.edit_url }, match.title)
							: match.title,
						' ',
						el(
							'span',
							{ className: 'description' },
							sprintf(
								/* translators: 1: post type, 2: post status. */
								__('(%1$s, %2$s)', 'ran-duplicate-detector'),
								match.type,
								match.status
							)
						)
					)
				)
			);
		const exactMatches = matches.filter((match) => match.match === 'exact');
		const likelyMatches = matches.filter(
			(match) => match.match !== 'exact'
		);
		const truncated =
			result.truncated &&
			el(
				'p',
				{ className: 'description ran-duplicate-detector-truncated' },
				copy.truncated
			);

		if (exactMatches.length) {
			return el(
				Notice,
				{
					className: 'ran-duplicate-detector-exact-notice',
					status: 'warning',
					isDismissible: false,
				},
				el(
					'p',
					{ className: 'ran-duplicate-detector-result-heading' },
					copy.exactMatch
				),
				renderMatches(exactMatches),
				likelyMatches.length &&
					el(
						Fragment,
						null,
						el(
							'p',
							{
								className:
									'ran-duplicate-detector-result-heading',
							},
							copy.likelyMatch
						),
						renderMatches(likelyMatches)
					),
				config.preSaveGuard &&
					el(
						Fragment,
						null,
						el(
							'p',
							{
								className:
									'description ran-duplicate-detector-confirmation',
							},
							copy.requiresConfirmation
						),
						el(
							Button,
							{
								variant: status ? 'primary' : 'secondary',
								onClick: onApprove,
								isBusy: approving,
								disabled: approving,
							},
							status ? copy.publishAnyway : copy.saveAnyway
						)
					),
				truncated
			);
		}

		return el(
			Fragment,
			null,
			el(
				'p',
				{ className: 'ran-duplicate-detector-result-heading' },
				copy.likelyMatch
			),
			renderMatches(likelyMatches),
			truncated
		);
	};

	const DuplicateDetector = ({ prePublish = false, status = false }) => {
		const editorState = useSelect(getEditorState, []);
		const guardState = useGuard(editorState);
		const [pending, setPending] = useState(false);
		const [result, setResult] = useState(null);
		const [error, setError] = useState('');
		const [approving, setApproving] = useState(false);

		const runCheck = useCallback(() => {
			const currentState = getEditorState();
			if (!currentState.title.trim()) {
				setError(copy.emptyTitle);
				return;
			}
			setPending(true);
			setError('');
			const request = config.preSaveGuard
				? guard.check(currentState)
				: check(currentState);
			request
				.then((response) => setResult(response))
				.catch((response) => {
					setError(response.message || copy.checkFailed);
				})
				.finally(() => setPending(false));
		}, []);

		const approve = useCallback(() => {
			const currentState = getEditorState();
			setApproving(true);
			setError('');
			guard
				.approve(currentState)
				.then(() => wp.data.dispatch(editorStore).savePost())
				.catch((response) => {
					setError(response.message || copy.overrideFailed);
				})
				.finally(() => setApproving(false));
		}, []);

		let buttonLabel = copy.checkTitle;
		if (status) {
			buttonLabel = copy.checkForDuplicateTitles;
		}
		const displayedResult = config.preSaveGuard
			? guardState.result || result
			: result;
		const displayedError = guardState.error || error;
		const content = el(
			'div',
			{
				className: `ran-duplicate-detector${
					status ? ' ran-duplicate-detector-status-control' : ''
				}`,
			},
			!status &&
				el(
					'p',
					null,
					prePublish ? copy.prePublishIntro : copy.documentIntro
				),
			!status &&
				el(
					'p',
					{
						className:
							'description ran-duplicate-detector-safeguard',
					},
					copy.editorialSafeguard
				),
			el(
				Button,
				{
					variant: status ? 'primary' : 'secondary',
					onClick: runCheck,
					isBusy: pending || guardState.pending,
					disabled:
						pending ||
						guardState.pending ||
						!editorState.title.trim(),
				},
				buttonLabel
			),
			displayedError &&
				el(
					Notice,
					{ status: 'error', isDismissible: false },
					displayedError
				),
			el(Results, {
				onApprove: approve,
				approving,
				result: displayedResult,
				status: editorState.status === 'publish' || prePublish,
			})
		);

		return prePublish
			? el(
					PluginPrePublishPanel,
					{
						title: __(
							'Duplicate Detector',
							'ran-duplicate-detector'
						),
						initialOpen: true,
					},
					content
				)
			: content;
	};

	const DocumentPanel = () =>
		el(
			PluginDocumentSettingPanel,
			{
				name: 'duplicate-detector',
				title: __('Duplicate Detector', 'ran-duplicate-detector'),
			},
			el(DuplicateDetector, null)
		);

	const StatusInfo = () =>
		el(
			PluginPostStatusInfo,
			{ className: 'ran-duplicate-detector-status' },
			el(DuplicateDetector, { status: true })
		);

	const PrePublish = () => el(DuplicateDetector, { prePublish: true });

	registerPlugin('ran-duplicate-detector', {
		render: () =>
			el(
				Fragment,
				null,
				el(DocumentPanel),
				el(StatusInfo),
				el(PrePublish)
			),
		icon: 'search',
	});
})(window.wp, window.ranDuplicateDetector);
