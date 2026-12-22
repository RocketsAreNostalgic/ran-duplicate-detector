/**
 * Adds the title check to the block editor.
 *
 * Owns the plugin's panels in the post settings, the summary and the
 * pre-publish screen. When the publishing safeguard is on, it also locks saving
 * while an exact match waits for confirmation.
 *
 * Needs the `ranDuplicateDetector` settings that WordPress prints before this
 * script. Reads the post from the `core/editor` store, stops saves through the
 * `editor.preSavePost` filter, and adds the confirmation header to the next save
 * through an `apiFetch` middleware.
 */

/**
 * One post with the same or a similar title, from the check route.
 *
 * @typedef {Object} TitleMatch
 * @property {number}               id       Post ID.
 * @property {string}               title    Post title.
 * @property {string}               type     Post type.
 * @property {string}               status   Post status.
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
 * Post being edited, from the editor store.
 *
 * @typedef {Object} EditorState
 * @property {string} title    Current title.
 * @property {number} postId   Post ID, or zero.
 * @property {string} postType Post type.
 * @property {string} [status] Post status.
 */

/**
 * What the panels show from the last safeguard check.
 *
 * @typedef {Object} GuardSnapshot
 * @property {string}       error   Error message, or empty.
 * @property {boolean}      pending Whether a check is running.
 * @property {?CheckResult} result  Last result.
 */

/**
 * Sets up the panels and the safeguard, unless WordPress or the settings are missing.
 *
 * @param {?Object} wp     WordPress scripts, from `window.wp`.
 * @param {?Object} config Settings, from `window.ranDuplicateDetector`.
 */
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

	/**
	 * Reads the current post from the editor store.
	 *
	 * @return {EditorState} Post being edited.
	 */
	const getEditorState = () => {
		const editor = wp.data.select(editorStore);
		return {
			title: editor.getEditedPostAttribute('title') || '',
			postId: editor.getCurrentPostId() || 0,
			postType: editor.getCurrentPostType() || '',
			status: editor.getEditedPostAttribute('status') || '',
		};
	};

	/**
	 * Identifies a title on a post, so a result or approval isn't reused after an edit.
	 *
	 * @param {EditorState} state Post being edited.
	 * @return {string} Post ID, type and trimmed title.
	 */
	const fingerprint = (state) =>
		`${state.postId}:${state.postType}:${state.title.trim()}`;
	/**
	 * Tells whether a result has an exact match.
	 *
	 * @param {?CheckResult} result Check result, if there is one.
	 * @return {boolean} Whether any match is exact.
	 */
	const hasExactMatch = (result) =>
		(result?.matches || []).some((match) => match.match === 'exact');
	/**
	 * Asks the server for posts with the same or a similar title.
	 *
	 * @param {EditorState} state Post being edited.
	 * @return {Promise<CheckResult>} Check result.
	 */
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

		/**
		 * Tells every subscribed panel to read the state again.
		 */
		notify() {
			this.listeners.forEach((listener) => listener());
		},

		/**
		 * Copies the state that the panels show.
		 *
		 * @return {GuardSnapshot} Current state.
		 */
		snapshot() {
			return {
				error: this.error,
				pending: this.pending,
				result: this.result,
			};
		},

		/**
		 * Adds a function to call when the state changes.
		 *
		 * @param {Function} listener Function to call.
		 * @return {Function} Function that removes the listener.
		 */
		subscribe(listener) {
			this.listeners.add(listener);
			return () => this.listeners.delete(listener);
		},

		/**
		 * Locks or unlocks saving. Does nothing when the safeguard is off.
		 *
		 * @param {boolean} locked Whether saving should be locked.
		 */
		setLocked(locked) {
			if (!config.preSaveGuard || this.locked === locked) {
				return;
			}
			this.locked = locked;
			const editor = wp.data.dispatch(editorStore);
			editor[locked ? 'lockPostSaving' : 'unlockPostSaving'](saveLock);
		},

		/**
		 * Clears the last result and approval once the title or post changes.
		 *
		 * @param {EditorState} state Post being edited.
		 */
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

		/**
		 * Checks a title, and locks saving if it finds an unapproved exact match.
		 *
		 * @param {EditorState} state Post being edited.
		 * @return {Promise<CheckResult>} Check result.
		 * @throws {Error} When the request fails.
		 */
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

		/**
		 * Gets a one-time approval for an exact match and unlocks saving.
		 *
		 * @param {EditorState} state Post being edited.
		 * @return {Promise<void>} Resolves once the approval is stored.
		 * @throws {Error} When the server refuses the approval.
		 */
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

	/**
	 * Keeps a panel up to date with the safeguard.
	 *
	 * @param {EditorState} state Post being edited.
	 * @return {GuardSnapshot} Current state.
	 */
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

	/**
	 * Shows what a check found.
	 *
	 * @param {Object}       props           Component props.
	 * @param {Function}     props.onApprove Confirms an exact match.
	 * @param {boolean}      props.approving Whether a confirmation is running.
	 * @param {?CheckResult} props.result    Check result, if there is one.
	 * @param {boolean}      props.status    Whether the confirm button publishes instead of saves.
	 * @return {?Object} Element, or null before the first check.
	 */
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

		/**
		 * Lists matching posts, with edit links where the user can edit them.
		 *
		 * @param {TitleMatch[]} items Posts to list.
		 * @return {Object} List element.
		 */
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

	/**
	 * Shows the check button and its result.
	 *
	 * @param {Object}  props              Component props.
	 * @param {boolean} [props.prePublish] Whether to show it on the pre-publish screen.
	 * @param {boolean} [props.status]     Whether to show the short version for the post summary.
	 * @return {Object} Element.
	 */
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
							'RAN Duplicate Detector',
							'ran-duplicate-detector'
						),
						initialOpen: true,
					},
					content
				)
			: content;
	};

	/**
	 * Adds the check to the post settings sidebar.
	 *
	 * @return {Object} Element.
	 */
	const DocumentPanel = () =>
		el(
			PluginDocumentSettingPanel,
			{
				name: 'duplicate-detector',
				title: __('RAN Duplicate Detector', 'ran-duplicate-detector'),
			},
			el(DuplicateDetector, null)
		);

	/**
	 * Adds the check to the post summary.
	 *
	 * @return {Object} Element.
	 */
	const StatusInfo = () =>
		el(
			PluginPostStatusInfo,
			{ className: 'ran-duplicate-detector-status' },
			el(DuplicateDetector, { status: true })
		);

	/**
	 * Adds the check to the pre-publish screen.
	 *
	 * @return {Object} Element.
	 */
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
