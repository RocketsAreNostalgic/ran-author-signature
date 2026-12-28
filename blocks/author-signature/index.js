/**
 * Editor side of the Author Signature block.
 *
 * WordPress renders the preview on the server, so it matches the published post.
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import {
	BaseControl,
	Button,
	PanelBody,
	Placeholder,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

import './style.css';

/**
 * Block name, as declared in `block.json`. WordPress supplies the rest of that file's settings, and importing it
 * here would put the plugin's version in the built script, where a release doesn't update it.
 */
const BLOCK_NAME = 'ran/author-signature';

const icon = (
	<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">
		<path
			fill="currentColor"
			fillRule="evenodd"
			d="M6.9 3.5H20.5V17.1L17.1 20.5H3.5V6.9ZM11.00 16.90C12.22 17.70 13.72 18.10 15.32 18.08C16.06 18.07 16.64 17.99 17.04 17.87C17.55 17.71 17.87 17.31 17.85 16.79C17.83 16.26 17.43 15.86 16.87 15.86C16.38 15.86 15.84 15.96 15.20 15.98C14.24 16.01 13.44 15.80 12.92 15.42C12.76 15.30 12.76 15.16 12.90 15.02C14.28 13.68 15.62 11.82 16.28 9.94C16.60 9.02 16.72 8.20 16.60 7.46C16.34 5.96 15.12 5.18 13.66 5.24C12.14 5.30 10.66 6.26 9.72 7.82C8.64 9.60 8.40 12.42 9.30 14.66C9.38 14.86 9.32 15.02 9.14 15.14C8.52 15.56 7.80 15.86 6.84 15.88C6.24 15.89 5.78 16.30 5.76 16.86C5.74 17.44 6.18 17.92 6.80 17.96C8.26 18.06 9.52 17.72 10.62 16.92C10.75 16.82 10.88 16.82 11.00 16.90ZM11.16 13.62C10.58 12.18 10.76 9.96 11.72 8.58C12.34 7.68 13.18 7.26 13.84 7.36C14.42 7.45 14.68 7.98 14.54 8.76C14.32 9.96 13.34 11.74 11.62 13.60C11.44 13.80 11.24 13.80 11.16 13.62Z"
		/>
	</svg>
);

/**
 * Say where the sign-off comes from, and what changing it does.
 *
 * @param {string=}  signOff        Sign-off saved in the block. Empty means none, and undefined means the profile's.
 * @param {?string=} profileSignOff Sign-off in the author's profile, if it could be read.
 * @param {boolean}  isShared       Whether the block appears in many posts, as in a template.
 * @return {string} Help text.
 */
function getSignOffHelp(signOff, profileSignOff, isShared) {
	if (signOff?.trim()) {
		return isShared
			? __('Used for every author.', 'ran-author-signature')
			: __('For this post only.', 'ran-author-signature');
	}
	if (signOff !== undefined) {
		return isShared
			? __('No sign-off for any author.', 'ran-author-signature')
			: __('No sign-off in this post.', 'ran-author-signature');
	}
	if (isShared) {
		return __(
			'From each author’s profile. Type one to use it for every author.',
			'ran-author-signature'
		);
	}
	if (typeof profileSignOff !== 'string') {
		return __(
			'From the author’s profile. It can’t be shown right now.',
			'ran-author-signature'
		);
	}
	return profileSignOff
		? __(
				'From the author’s profile. Change it for this post, or clear it for none.',
				'ran-author-signature'
			)
		: __(
				'The author’s profile has no sign-off. Type one for this post.',
				'ran-author-signature'
			);
}

/**
 * Show the signature and its settings.
 *
 * @param {Object}                                                        props               Block props.
 * @param {{signOff?: string, showName: boolean, tint: boolean}}          props.attributes    Saved choices. Without `signOff`, it's the profile's.
 * @param {Function}                                                      props.setAttributes Saves choices.
 * @param {{postId?: number|string, postType?: string, queryId?: number}} props.context       Post the block is in.
 * @return {Element} Block preview and settings.
 */
function Edit({
	attributes,
	setAttributes,
	context: { postId, postType, queryId },
}) {
	const { signOff, showName, tint } = attributes;
	const signOffRef = useRef();
	// In a template or a list of posts, one setting covers posts by many authors.
	const isShared = !postId || Number.isFinite(queryId);
	const { authorName, savedAuthor, profileSignOff } = useSelect(
		(select) => {
			if (!postId) {
				return {};
			}

			const { getEditedEntityRecord, getEntityRecord, getUser } =
				select(coreStore);
			const record = ['postType', postType, postId];
			const author = getEditedEntityRecord(...record)?.author;
			const saved = getEntityRecord(...record);

			return {
				authorName:
					author && getUser(author, { context: 'view' })?.name,
				savedAuthor: saved?.author,
				profileSignOff: saved?.ran_author_signature_sign_off,
			};
		},
		[postId, postType]
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Signature', 'ran-author-signature')}>
					{authorName && (
						<p>
							<strong>{authorName}</strong>
							<br />
							{__(
								'Always the author of the post. To change it, change the author.',
								'ran-author-signature'
							)}
						</p>
					)}
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						ref={signOffRef}
						label={__('Sign-off', 'ran-author-signature')}
						help={getSignOffHelp(signOff, profileSignOff, isShared)}
						value={
							signOff ?? (isShared ? '' : (profileSignOff ?? ''))
						}
						// An empty field would look like no sign-off, so it can't be used until the profile's is known.
						disabled={
							signOff === undefined &&
							!isShared &&
							typeof profileSignOff !== 'string'
						}
						onChange={(value) => setAttributes({ signOff: value })}
					/>
					{signOff !== undefined && (
						<BaseControl __nextHasNoMarginBottom>
							<Button
								size="small"
								variant="secondary"
								onClick={() => {
									// WordPress undoes repeated changes to one setting together. The second, unchanged setting keeps this apart, so Undo brings the words back.
									setAttributes({
										signOff: undefined,
										showName,
									});
									// This button is about to go, so keep the keyboard where the change is.
									signOffRef.current.focus();
								}}
							>
								{__(
									'Use the profile’s sign-off',
									'ran-author-signature'
								)}
							</Button>
						</BaseControl>
					)}
					<ToggleControl
						__nextHasNoMarginBottom
						label={__('Print the name', 'ran-author-signature')}
						help={__(
							'Adds the author’s name under the signature.',
							'ran-author-signature'
						)}
						checked={showName}
						onChange={(value) => setAttributes({ showName: value })}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={__(
							'Match the text color',
							'ran-author-signature'
						)}
						help={__(
							'Keeps the signature readable on any background. Turn it off to show the ink in its own color.',
							'ran-author-signature'
						)}
						checked={tint}
						onChange={(value) => setAttributes({ tint: value })}
					/>
				</PanelBody>
			</InspectorControls>
			<div {...useBlockProps()}>
				{postId ? (
					<ServerSideRender
						// The server reads the author from the saved post, so ask again when that changes.
						key={savedAuthor}
						block={BLOCK_NAME}
						attributes={attributes}
						urlQueryArgs={{ post_id: postId }}
						skipBlockSupportAttributes
					/>
				) : (
					<Placeholder
						icon={icon}
						label={__('Author Signature', 'ran-author-signature')}
						instructions={__(
							'Shows the signature of each post’s author.',
							'ran-author-signature'
						)}
					/>
				)}
			</div>
		</>
	);
}

registerBlockType(BLOCK_NAME, { icon, edit: Edit });
