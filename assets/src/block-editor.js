/**
 * Adds the title check to the block editor.
 *
 * Checks the title shortly after it changes, or after a save changes it. Owns the
 * toolbar icon that shows how the last check went, the panel that it opens, the
 * check button in the post summary, the warning above the title, and the results
 * on the pre-publish screen. When the publishing safeguard is on, it also locks
 * saving while an exact match waits for confirmation.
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
 * @property {number}       asked    How often the button has found a match.
 * @property {boolean}      checking Whether any check is running, including an automatic one.
 * @property {string}       error    Error message, or empty.
 * @property {boolean}      locked   Whether saving waits for a confirmation.
 * @property {boolean}      pending  Whether the button or a save started a check that is still running.
 * @property {?CheckResult} result   Last result.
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

	const apiFetch = wp.apiFetch;
	const { registerPlugin } = wp.plugins;
	const {
		PluginPostStatusInfo,
		PluginPrePublishPanel,
		PluginSidebar,
		store: editorStore,
	} = wp.editor;
	const { Button, Notice, PanelBody, Spinner } = wp.components;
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
	const pluginName = 'ran-duplicate-detector';
	const panelName = 'results';
	const noticeId = 'ran-duplicate-detector';
	const saveLock = 'ran-duplicate-detector/exact-match';
	// How many matches the warning above the title links to.
	const maxNoticeLinks = 3;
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
	 * Tells whether a title was checked and is free.
	 *
	 * @param {?CheckResult} result Check result, if there is one.
	 * @return {boolean} Whether the title is free.
	 */
	const isClear = (result) =>
		!!result && !result.too_short && !hasMatches(result);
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
		asked: 0,
		locked: false,
		overrideToken: '',
		pending: 0,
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
				asked: this.asked,
				checking: !!this.checking,
				error: this.error,
				locked: this.locked,
				pending: this.pending > 0,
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
		 * Checks a title that the user asked about or tried to save.
		 *
		 * Locks saving if it finds an unapproved exact match.
		 *
		 * @param {EditorState} state Post being edited.
		 * @return {Promise<CheckResult>} Check result.
		 * @throws {Error} When the request fails.
		 */
		async check(state) {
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
					// An earlier result would still show as a tick or a match.
					this.result = null;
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
			this.notify();

			try {
				const result = await check(state);
				if (
					request === this.latest &&
					current === fingerprint(getEditorState())
				) {
					this.fingerprint = current;
					this.result = result;
				}
			} catch {
				// The button and the safeguard still report a failed check.
			} finally {
				if (request === this.latest) {
					this.checking = '';
					this.notify();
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

				let result;
				try {
					result = await titleCheck.check(state);
				} catch {
					// The panel says what went wrong. Until it's confirmed, the
					// server still refuses an exact duplicate when the title is
					// new or a draft is published or scheduled.
					return post;
				}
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
	 * Says in one line what a check with a match found.
	 *
	 * @param {CheckResult} result Check result.
	 * @return {string} Text.
	 */
	const warningText = (result) =>
		`${copy.warningHeading} ${
			hasExactMatch(result) ? copy.exactMatches : copy.likelyMatches
		}`;

	/**
	 * Shows what a check found.
	 *
	 * @param {Object}       props           Component props.
	 * @param {Function}     props.onApprove Confirms an exact match.
	 * @param {boolean}      props.approving Whether a confirmation is running.
	 * @param {boolean}      props.locked    Whether saving waits for a confirmation.
	 * @param {boolean}      props.publishes Whether the confirm button publishes instead of saves.
	 * @param {?CheckResult} props.result    Check result, if there is one.
	 * @return {?Object} Element, or null if there is nothing to tell the user.
	 */
	const Results = ({ onApprove, approving, locked, publishes, result }) => {
		if (!result) {
			return null;
		}
		if (result.too_short) {
			return el(
				Notice,
				{
					status: 'warning',
					// Announced only when the user asks for a check.
					spokenMessage: '',
					isDismissible: false,
				},
				copy.tooShort
			);
		}
		const { matches } = result;
		if (!hasMatches(result)) {
			return el(
				Notice,
				{
					status: 'success',
					// Announced with the toolbar icon, which is always there.
					spokenMessage: '',
					isDismissible: false,
				},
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
						el('span', { className: 'description' }, match.details)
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

		/**
		 * Lists matches under a heading, if there are any.
		 *
		 * @param {string}       heading Heading text.
		 * @param {TitleMatch[]} items   Posts to list.
		 * @return {?Object} Element, or null without matches.
		 */
		const renderGroup = (heading, items) =>
			items.length > 0
				? el(
						Fragment,
						null,
						el(
							'p',
							{
								className:
									'ran-duplicate-detector-result-heading',
							},
							heading
						),
						renderMatches(items)
					)
				: null;

		return el(
			Notice,
			{
				className: 'ran-duplicate-detector-match-notice',
				status: 'error',
				spokenMessage: `${warningText(result)} ${
					locked ? copy.requiresConfirmation : ''
				}`,
				isDismissible: false,
			},
			el(
				'p',
				{ className: 'ran-duplicate-detector-warning' },
				copy.warningHeading
			),
			renderGroup(copy.exactMatches, exactMatches),
			renderGroup(copy.likelyMatches, likelyMatches),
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
		const { error, locked, result } = useTitleCheck();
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
				el(
					Notice,
					{
						className: 'ran-duplicate-detector-error',
						status: 'error',
						isDismissible: false,
					},
					error
				),
			el(Results, {
				onApprove: approve,
				approving,
				locked,
				publishes: publishes || status === 'publish',
				result,
			})
		);
	};

	/**
	 * Says how the last check went, for the icons and their labels.
	 *
	 * @param {CheckSnapshot} snapshot Current state.
	 * @return {'unchecked' | 'checking' | 'clear' | 'matches'} Status.
	 */
	const getStatus = ({ checking, result }) => {
		if (checking) {
			return 'checking';
		}
		if (hasMatches(result)) {
			return 'matches';
		}
		return isClear(result) ? 'clear' : 'unchecked';
	};

	const statusColors = {
		unchecked: '#f7c600',
		clear: '#1f8a3b',
		matches: '#db1111',
	};

	/**
	 * Draws the plugin's icon, with a badge that shows how the last check went.
	 *
	 * The spinner takes the place of the icon, because it's hard to see in a badge.
	 *
	 * @param {Object}                                         props          Component props.
	 * @param {'unchecked' | 'checking' | 'clear' | 'matches'} [props.status] Status to show. There is no badge before the first check.
	 * @return {Object} Element.
	 */
	const Icon = ({ status = 'unchecked' }) => {
		if (status === 'checking') {
			// The margin makes it as wide as the icon, so the toolbar doesn't move.
			return el(Spinner, { style: { width: 16, height: 16, margin: 4 } });
		}
		const hasBadge = status !== 'unchecked';
		// With a badge, the D has a round gap for it at the top right.
		const outline = hasBadge
			? 'M4 3H11.5A9 9 0 0 1 14.59 3.55A5 5 0 0 0 20.13 9.46A9 9 0 0 1 11.5 21H4Z'
			: 'M4 3H11.5A9 9 0 0 1 11.5 21H4Z';
		return el(
			'svg',
			{
				width: 24,
				height: 24,
				viewBox: '0 0 24 24',
				'aria-hidden': true,
				focusable: false,
			},
			el('path', {
				d: `${outline}M8.2 8.6H11.6L8.65 15.9H6.85ZM13.2 8.6H16.6L13.65 15.9H11.85Z`,
				fill: 'currentColor',
				fillRule: 'evenodd',
			}),
			hasBadge &&
				el(
					'g',
					{
						className: `ran-duplicate-detector-badge is-${status}`,
					},
					el('circle', { cx: 19.5, cy: 4.5, r: 4 }),
					el('path', {
						d:
							status === 'clear'
								? 'M17.6 4.6 18.9 5.9 21.5 3.1'
								: 'M19.5 2.7V4.7M19.5 6.45V6.46',
					})
				)
		);
	};

	/**
	 * Button that checks the title again, with a light that shows how the last check went.
	 *
	 * The light is only a color, so the button's description says the same in words.
	 *
	 * @param {Object} props             Component props.
	 * @param {Object} [props.buttonRef] Ref for the button element.
	 * @return {Object} Element.
	 */
	const CheckButton = ({ buttonRef }) => {
		const snapshot = useTitleCheck();
		const { title } = useSelect(getEditorState, []);
		const status = getStatus(snapshot);
		const isEmpty = !title.trim();

		return el(
			Button,
			{
				ref: buttonRef,
				className: 'ran-duplicate-detector-check',
				variant: 'secondary',
				description: isEmpty ? copy.emptyTitle : copy.status[status],
				// A failed check is shown from the shared state.
				onClick: () =>
					titleCheck
						.check(getEditorState())
						.then((result) => {
							// A result for a title that has since changed isn't kept.
							if (result !== titleCheck.result) {
								return;
							}
							if (hasMatches(result)) {
								titleCheck.asked += 1;
								titleCheck.notify();
								return;
							}
							wp.a11y.speak(
								result.too_short
									? copy.tooShort
									: copy.noMatches
							);
						})
						.catch(() => {}),
				disabled: snapshot.pending || isEmpty,
				accessibleWhenDisabled: true,
			},
			copy.checkForDuplicateTitles,
			!isEmpty &&
				(status === 'checking'
					? el(Spinner, {
							style: { width: 12, height: 12, margin: 0 },
						})
					: el(
							'svg',
							{
								width: 12,
								height: 12,
								viewBox: '0 0 12 12',
								'aria-hidden': true,
								focusable: false,
							},
							el('circle', {
								cx: 6,
								cy: 6,
								r: 6,
								fill: statusColors[status],
							})
						))
		);
	};

	/**
	 * Adds the check button to the post summary.
	 *
	 * Matches show in the warning above the title and in the panel, so this only
	 * adds why a check gave no result.
	 *
	 * @return {?Object} Element, or null while editing something that isn't checked.
	 */
	const Summary = () => {
		const { error, result } = useTitleCheck();
		const { postType } = useSelect(getEditorState, []);
		const problem = error || (result?.too_short ? copy.tooShort : '');

		if (postType !== config.postType) {
			return null;
		}

		return el(
			PluginPostStatusInfo,
			{ className: 'ran-duplicate-detector-summary' },
			el(CheckButton),
			problem &&
				el(
					Notice,
					{
						className: error ? 'ran-duplicate-detector-error' : '',
						status: error ? 'error' : 'warning',
						// A short title is announced only when the user asks for a check.
						spokenMessage: error,
						isDismissible: false,
					},
					problem
				)
		);
	};

	/**
	 * Shows the last result, with a button that checks the title again.
	 *
	 * @return {Object} Element.
	 */
	const PanelContent = () => {
		const { title } = useSelect(getEditorState, []);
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

		// The user may open the panel before the automatic check, or on a
		// published post, which isn't checked until its title changes.
		useEffect(() => {
			const state = getEditorState();
			if (state.title.trim()) {
				titleCheck.checkQuietly(state);
			}
		}, []);

		return el(
			PanelBody,
			{ className: 'ran-duplicate-detector-panel' },
			el(CheckOutcome, { onApproved: focusButton }),
			el(
				'p',
				{ className: 'description' },
				title.trim() ? copy.automaticCheck : copy.emptyTitle
			),
			el(CheckButton, { buttonRef: button })
		);
	};

	/**
	 * Adds the toolbar icon and the panel that it opens.
	 *
	 * @return {?Object} Element, or null while editing something that isn't checked.
	 */
	const ToolbarPanel = () => {
		const snapshot = useTitleCheck();
		const { result } = snapshot;
		const { postType } = useSelect(getEditorState, []);

		// Once for each title, as the safeguard checks again on every save. A
		// match is announced by the warning above the title.
		const clearTitle = isClear(result) ? result.title : '';
		const announced = useRef('');
		useEffect(() => {
			if (clearTitle && clearTitle !== announced.current) {
				wp.a11y.speak(copy.noMatches);
			}
			announced.current = clearTitle || announced.current;
		}, [clearTitle]);

		if (postType !== config.postType) {
			return null;
		}

		const status = getStatus(snapshot);
		return el(
			PluginSidebar,
			{
				name: panelName,
				// WordPress also uses this as the icon's label.
				title: copy.panelTitle[status],
				icon: el(Icon, { status }),
			},
			el(PanelContent)
		);
	};

	/**
	 * Shows a warning above the title while it has a match.
	 *
	 * The user can dismiss it. It comes back if the title or the matches change, if
	 * the button finds the match again, or when saving starts to wait for a
	 * confirmation.
	 *
	 * @return {null} Nothing to show here, because WordPress shows the warning.
	 */
	const Warning = () => {
		const { asked, locked, result } = useTitleCheck();
		const latest = useRef(null);
		latest.current = result;
		const wasLocked = useRef(false);
		const lastAsked = useRef(0);
		const matches = hasMatches(result)
			? [result.title, ...result.matches.map(({ id }) => id)].join('|')
			: '';

		useEffect(() => {
			const { createNotice, removeNotice } =
				wp.data.dispatch('core/notices');
			const isConfirmed = wasLocked.current && !locked;
			wasLocked.current = locked;
			const isAsked = lastAsked.current !== asked;
			lastAsked.current = asked;
			if (!matches || isConfirmed) {
				removeNotice(noticeId);
				return;
			}
			const all = latest.current.matches;
			// The text says "already in use", which isn't true of a similar title.
			const actions = (
				hasExactMatch(latest.current)
					? all.filter(({ match }) => match === 'exact')
					: all
			)
				.filter((match) => match.edit_url)
				.slice(0, maxNoticeLinks)
				.map((match) => ({
					label: `${match.title} ${match.details}`,
					url: match.edit_url,
				}));
			if (locked || actions.length < all.length) {
				actions.push({
					label: copy.seeDetails,
					onClick: () =>
						wp.data
							.dispatch('core/edit-post')
							.openGeneralSidebar(`${pluginName}/${panelName}`),
				});
			}
			// WordPress announces a new notice, but not one that is still there.
			const isShown = wp.data
				.select('core/notices')
				.getNotices()
				.some(({ id }) => id === noticeId);
			if (isAsked && isShown) {
				wp.a11y.speak(warningText(latest.current), 'assertive');
			}
			createNotice('error', warningText(latest.current), {
				id: noticeId,
				// WordPress takes no class for the notice itself, so its actions mark it.
				actions: actions.map((action) => ({
					...action,
					className: 'ran-duplicate-detector-notice-action',
				})),
			});
		}, [asked, locked, matches]);

		return null;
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
				title: copy.pluginName,
				initialOpen: true,
			},
			el(CheckOutcome, { publishes: true })
		);
	};

	registerPlugin(pluginName, {
		render: () =>
			el(
				Fragment,
				null,
				el(AutomaticCheck),
				el(ToolbarPanel),
				el(Summary),
				el(Warning),
				el(PrePublish)
			),
		icon: el(Icon),
	});
})(window.wp, window.ranDuplicateDetector);
