/**
 * Adds the title check to the block editor.
 *
 * Checks the title shortly after it changes, or after a save changes it. Owns the button and results in the
 * post summary, and the results on the pre-publish screen. When the publishing
 * safeguard is on, it also locks saving while an exact match waits for
 * confirmation.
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
 * @property {number}               id           Post ID.
 * @property {string}               title        Post title.
 * @property {string}               type         Post type.
 * @property {string}               status       Post status.
 * @property {string}               status_label Name of the status, such as "Scheduled".
 * @property {'exact' | 'possible'} match        How close the title is.
 * @property {string}               edit_url     Edit link, or empty if the user can't edit the post.
 * @property {string}               view_url     Link to the post.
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
 * What the panels show from the last check.
 *
 * @typedef {Object} CheckSnapshot
 * @property {string}       error     Error message, or empty.
 * @property {boolean}      locked    Whether saving waits for a confirmation.
 * @property {boolean}      pending   Whether the button or a save started a check that is still running.
 * @property {boolean}      requested Whether the user asked for this result.
 * @property {?CheckResult} result    Last result.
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
		useRef,
		useState,
	} = wp.element;
	const { useSelect } = wp.data;
	const { addFilter } = wp.hooks;
	const { copy } = config;
	const saveLock = 'ran-duplicate-detector/exact-match';
	// How long to wait after the last change to the title, in milliseconds.
	const checkDelay = 2000;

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
	 * Tells whether a result has any match.
	 *
	 * @param {?CheckResult} result Check result, if there is one.
	 * @return {boolean} Whether there is an exact or similar title.
	 */
	const hasMatches = (result) => !!result?.matches?.length;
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

	const titleCheck = {
		approved: '',
		checking: '',
		fingerprint: '',
		error: '',
		latest: 0,
		listeners: new Set(),
		locked: false,
		overrideToken: '',
		pending: 0,
		requested: false,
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
		 * @return {CheckSnapshot} Current state.
		 */
		snapshot() {
			return {
				error: this.error,
				locked: this.locked,
				pending: this.pending > 0,
				requested: this.requested,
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
				this.requested = false;
				this.result = null;
				this.setLocked(false);
				this.notify();
			}
		},

		/**
		 * Checks a title that the user asked about or tried to save.
		 *
		 * Locks saving if it finds an unapproved exact match.
		 *
		 * @param {EditorState} state       Post being edited.
		 * @param {boolean}     [requested] Whether to show the result even without a match.
		 * @return {Promise<CheckResult>} Check result.
		 * @throws {Error} When the request fails.
		 */
		async check(state, requested = false) {
			const current = fingerprint(state);
			this.reconcile(state);
			const request = ++this.latest;
			this.checking = current;
			this.pending += 1;
			this.error = '';
			this.notify();

			try {
				const result = await check(state);
				if (
					request !== this.latest ||
					current !== fingerprint(getEditorState())
				) {
					return result;
				}
				this.fingerprint = current;
				this.requested = this.requested || requested;
				this.result = result;
				this.setLocked(
					hasExactMatch(result) && this.approved !== current
				);
				return result;
			} catch (response) {
				if (
					request === this.latest &&
					current === fingerprint(getEditorState())
				) {
					this.fingerprint = current;
					this.error = response.message || copy.checkFailed;
					this.setLocked(false);
				}
				throw response;
			} finally {
				if (request === this.latest) {
					this.checking = '';
				}
				this.pending -= 1;
				this.notify();
			}
		},

		/**
		 * Checks a title that hasn't been checked yet, without the user asking.
		 *
		 * Never locks saving or shows an error. A check that the user starts
		 * replaces this one.
		 *
		 * @param {EditorState} state Post being edited.
		 * @return {Promise<void>} Resolves once the result is stored or dropped.
		 */
		async checkQuietly(state) {
			const current = fingerprint(state);
			if (this.checking === current || this.fingerprint === current) {
				return;
			}
			const request = ++this.latest;
			this.checking = current;

			try {
				const result = await check(state);
				if (
					request === this.latest &&
					current === fingerprint(getEditorState())
				) {
					this.fingerprint = current;
					this.result = result;
					this.notify();
				}
			} catch {
				// The button and the safeguard still report a failed check.
			} finally {
				if (request === this.latest) {
					this.checking = '';
				}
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
			this.error = '';
			this.notify();
			let response;
			try {
				response = await apiFetch({
					path: config.overrideRoute,
					method: 'POST',
					data: {
						title: state.title,
						post_id: state.postId,
						post_type: state.postType,
					},
				});
			} catch (refusal) {
				if (fingerprint(state) === fingerprint(getEditorState())) {
					this.error = refusal.message || copy.overrideFailed;
					this.notify();
				}
				throw refusal;
			}
			this.approved = fingerprint(state);
			this.overrideToken = response.token;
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
			titleCheck.overrideToken &&
			isPostSave &&
			['POST', 'PUT', 'PATCH'].includes(method)
		) {
			const token = titleCheck.overrideToken;
			titleCheck.overrideToken = '';
			titleCheck.approved = '';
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
				// The editor can also save a template or a pattern, which isn't checked.
				if (state.postType !== config.postType || !state.title.trim()) {
					return post;
				}

				const current = fingerprint(state);
				if (titleCheck.approved === current) {
					return post;
				}

				const result = await titleCheck.check(state);
				if (hasExactMatch(result)) {
					throw new Error(copy.blockedSave);
				}

				return post;
			}
		);
	}

	/**
	 * Keeps a panel up to date with the last check.
	 *
	 * @return {CheckSnapshot} Current state.
	 */
	const useTitleCheck = () => {
		const [, setRevision] = useState(0);
		useEffect(
			() => titleCheck.subscribe(() => setRevision((value) => value + 1)),
			[]
		);
		return titleCheck.snapshot();
	};

	/**
	 * Loads the post again if its title on the server isn't the one the editor has.
	 *
	 * @param {Object} post            Post being edited.
	 * @param {number} post.postId     Post ID.
	 * @param {string} post.postType   Post type.
	 * @param {string} post.savedTitle Saved title that the editor knows about.
	 * @return {Promise<void>} Resolves once the title is up to date.
	 */
	const refreshTitle = async ({ postId, postType, savedTitle }) => {
		try {
			const { title } = await apiFetch({
				path: `${config.postsRoute}/${postId}?context=edit&_fields=title`,
			});
			if (title && title.raw !== savedTitle) {
				const query = ['postType', postType, postId];
				wp.data
					.dispatch('core')
					.invalidateResolution('getEntityRecord', query);
				await wp.data.resolveSelect('core').getEntityRecord(...query);
			}
		} catch {
			// The title is checked the next time the post is opened or saved.
		}
	};

	/**
	 * Checks the title once the user stops changing it, and after a save changes it.
	 *
	 * Skips a published post while it has the title it was opened with, because
	 * nothing about it needs a decision.
	 *
	 * @return {null} Nothing to show.
	 */
	const AutomaticCheck = () => {
		const { postId, postType, title } = useSelect(getEditorState, []);
		const { isPublished, savedTitle } = useSelect((select) => {
			const editor = select(editorStore);
			return {
				isPublished: editor.isCurrentPostPublished(),
				savedTitle: editor.getCurrentPostAttribute('title') || '',
			};
		}, []);
		const opened = useRef({});
		const isSavingMetaBoxes = useSelect(
			(select) => !!select('core/edit-post')?.isSavingMetaBoxes(),
			[]
		);
		const wasSavingMetaBoxes = useRef(false);

		// Meta boxes are saved after the post. The editor doesn't notice if they
		// change the title.
		useEffect(() => {
			const isDone = wasSavingMetaBoxes.current && !isSavingMetaBoxes;
			wasSavingMetaBoxes.current = isSavingMetaBoxes;
			if (isDone && postType === config.postType) {
				refreshTitle({ postId, postType, savedTitle });
			}
		}, [isSavingMetaBoxes, postId, postType, savedTitle]);

		useEffect(() => {
			const state = { postId, postType, title };
			titleCheck.reconcile(state);
			if (opened.current.postId !== postId) {
				opened.current = { postId, title: savedTitle };
			}
			const isSettled =
				isPublished &&
				title === savedTitle &&
				title === opened.current.title;
			// The editor can switch to a template, which isn't checked.
			if (isSettled || !title.trim() || postType !== config.postType) {
				return undefined;
			}
			const timer = setTimeout(
				() => titleCheck.checkQuietly(state),
				title === savedTitle ? 0 : checkDelay
			);
			return () => clearTimeout(timer);
		}, [isPublished, postId, postType, savedTitle, title]);

		return null;
	};

	/**
	 * Shows what a check found.
	 *
	 * @param {Object}       props           Component props.
	 * @param {Function}     props.onApprove Confirms an exact match.
	 * @param {boolean}      props.approving Whether a confirmation is running.
	 * @param {boolean}      props.locked    Whether saving waits for a confirmation.
	 * @param {boolean}      props.publishes Whether the confirm button publishes instead of saves.
	 * @param {boolean}      props.requested Whether the user started the check.
	 * @param {?CheckResult} props.result    Check result, if there is one.
	 * @return {?Object} Element, or null if there is nothing to tell the user.
	 */
	const Results = ({
		onApprove,
		approving,
		locked,
		publishes,
		requested,
		result,
	}) => {
		if (!result || (!requested && !hasMatches(result))) {
			return null;
		}
		if (result.too_short) {
			return el(
				Notice,
				{ status: 'warning', isDismissible: false },
				copy.tooShort
			);
		}
		const { matches } = result;
		if (!hasMatches(result)) {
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
								match.status_label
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
					className: 'ran-duplicate-detector-match-notice',
					status: 'warning',
					spokenMessage: locked
						? `${copy.exactMatch} ${copy.requiresConfirmation}`
						: copy.exactMatch,
					isDismissible: false,
				},
				el(
					'p',
					{ className: 'ran-duplicate-detector-result-heading' },
					copy.exactMatch
				),
				renderMatches(exactMatches),
				likelyMatches.length > 0 &&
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
				locked &&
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
								variant: publishes ? 'primary' : 'secondary',
								onClick: onApprove,
								isBusy: approving,
								disabled: approving,
								accessibleWhenDisabled: true,
							},
							publishes ? copy.publishAnyway : copy.saveAnyway
						)
					),
				truncated
			);
		}

		return el(
			Notice,
			{
				className: 'ran-duplicate-detector-match-notice',
				status: 'info',
				isDismissible: false,
				spokenMessage: copy.likelyMatch,
			},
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
	 * Shows the last error and result, with the button that confirms an exact match.
	 *
	 * @param {Object}   props              Component props.
	 * @param {Function} [props.onApproved] Called when the confirm button is about to go.
	 * @param {boolean}  [props.publishes]  Whether saving publishes the post.
	 * @return {Object} Element.
	 */
	const CheckOutcome = ({ onApproved, publishes = false }) => {
		const { error, locked, requested, result } = useTitleCheck();
		const status = useSelect(() => getEditorState().status, []);
		const [approving, setApproving] = useState(false);

		const approve = useCallback(() => {
			setApproving(true);
			titleCheck
				.approve(getEditorState())
				.then(() => {
					onApproved?.();
					return wp.data.dispatch(editorStore).savePost();
				})
				.catch(() => {})
				.finally(() => setApproving(false));
		}, [onApproved]);

		return el(
			Fragment,
			null,
			error &&
				el(Notice, { status: 'error', isDismissible: false }, error),
			el(Results, {
				onApprove: approve,
				approving,
				locked,
				publishes: publishes || status === 'publish',
				requested,
				result,
			})
		);
	};

	/**
	 * Adds the check button and the results to the post summary.
	 *
	 * @return {?Object} Element, or null while editing something that isn't checked.
	 */
	const StatusInfo = () => {
		const { pending } = useTitleCheck();
		const { postType, title } = useSelect(getEditorState, []);
		const button = useRef(null);
		// The confirm button goes away, but leave focus alone if the user moved on.
		const focusButton = useCallback(() => {
			const { activeElement, body } = document;
			if (
				activeElement === body ||
				button.current?.parentElement.contains(activeElement)
			) {
				button.current?.focus();
			}
		}, []);

		if (postType !== config.postType) {
			return null;
		}

		return el(
			PluginPostStatusInfo,
			{ className: 'ran-duplicate-detector-status' },
			el(
				'div',
				{ className: 'ran-duplicate-detector' },
				el(
					Button,
					{
						ref: button,
						variant: 'primary',
						// A failed check is shown from the shared state.
						onClick: () =>
							titleCheck
								.check(getEditorState(), true)
								.catch(() => {}),
						isBusy: pending,
						disabled: pending || !title.trim(),
						accessibleWhenDisabled: true,
					},
					copy.checkForDuplicateTitles
				),
				el(CheckOutcome, { onApproved: focusButton })
			)
		);
	};

	/**
	 * Adds the results to the pre-publish screen, if there is anything to show.
	 *
	 * @return {?Object} Element, or null when the title has no match or error.
	 */
	const PrePublish = () => {
		const { error, result } = useTitleCheck();
		if (!error && !hasMatches(result)) {
			return null;
		}

		return el(
			PluginPrePublishPanel,
			{
				title: __('RAN Duplicate Detector', 'ran-duplicate-detector'),
				initialOpen: true,
			},
			el(CheckOutcome, { publishes: true })
		);
	};

	registerPlugin('ran-duplicate-detector', {
		render: () =>
			el(
				Fragment,
				null,
				el(AutomaticCheck),
				el(StatusInfo),
				el(PrePublish)
			),
		icon: 'search',
	});
})(window.wp, window.ranDuplicateDetector);
