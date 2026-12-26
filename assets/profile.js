/**
 * Author Signature section of the profile screen: the image picker and the live preview.
 *
 * Works on the fields and previews that includes/Profile.php prints. Nothing is saved
 * until the person presses the profile's own button.
 */
(() => {
	const { __, sprintf } = window.wp.i18n;
	const root = document.querySelector('.ran-author-signature-profile');

	if (!root) {
		return;
	}

	/**
	 * Find one of the section's elements.
	 *
	 * @param {string} id End of its ID.
	 * @return {?HTMLElement} Element, if this person has it.
	 */
	const find = (id) => document.getElementById(`ran-author-signature-${id}`);
	const signOff = find('sign-off');
	const name = find('name');
	const imageId = find('image-id');
	const opaque = find('opaque');
	const choose = find('choose');
	const remove = find('remove');
	const status = find('status');
	let image = imageId?.dataset.url ? { ...imageId.dataset } : null;

	/**
	 * Create an element with a class and text.
	 *
	 * @param {string} tag       Element name.
	 * @param {string} className Class.
	 * @param {string} text      Text.
	 * @return {HTMLElement} New element.
	 */
	const create = (tag, className, text = '') => {
		const element = document.createElement(tag);
		element.className = `ran-author-signature__${className}`;
		element.textContent = text;
		return element;
	};

	/**
	 * Check whether an image is on this site. Browsers don't use one from another domain as a mask.
	 *
	 * @param {string} url Image address.
	 * @return {boolean} Whether it is.
	 */
	const isLocal = (url) =>
		new URL(url, window.location.href).origin === window.location.origin;

	/** Redraw both previews with the same markup as Signature::render(). */
	const draw = () => {
		const author = name.value.trim() || root.dataset.displayName;
		const spoken = sprintf(
			/* translators: %s: author's name. */
			__('Signature of %s', 'ran-author-signature'),
			author
		);

		root.querySelector(
			'.ran-author-signature-profile__spoken'
		).textContent = spoken;

		root.querySelectorAll('.ran-author-signature-profile__preview').forEach(
			(preview) => {
				const parts = [];

				if (signOff.value.trim()) {
					parts.push(create('p', 'sign-off', signOff.value.trim()));
				}

				if (!image) {
					parts.push(create('p', 'name', author));
				} else {
					const picture = create('img', 'image');
					picture.src = image.url;
					picture.width = image.width;
					picture.height = image.height;
					picture.alt = spoken;

					if (opaque.value || !isLocal(image.url)) {
						parts.push(picture);
					} else {
						const tint = create('span', 'tint');
						tint.style.setProperty(
							'--ran-author-signature-image',
							`url("${encodeURI(decodeURI(image.url))}")`
						);
						tint.append(picture);
						parts.push(tint);
					}
				}

				preview.replaceChildren(...parts);
			}
		);
	};

	/**
	 * Check whether an image has a solid background, which would tint to a solid block.
	 *
	 * @param {string} url Image address.
	 * @return {Promise<boolean>} Whether it is solid. False if the browser can't read it.
	 */
	const isOpaque = async (url) => {
		const picture = new window.Image();
		picture.src = url;

		try {
			await picture.decode();
			const canvas = document.createElement('canvas');
			canvas.width = 100;
			canvas.height = 100;
			const context = canvas.getContext('2d');
			context.drawImage(picture, 0, 0, 100, 100);
			const { data } = context.getImageData(0, 0, 100, 100);

			const clear = data.filter(
				(value, index) => index % 4 === 3 && value < 128
			).length;

			// A signature is mostly background. Allow for a see-through edge on a scan.
			return clear < 1000;
		} catch {
			return false;
		}
	};

	/**
	 * Use an image, or none, and say what happened.
	 *
	 * @param {?{id: number, url: string, width: number, height: number}} next   Image.
	 * @param {string}                                                    notice Message.
	 */
	const setImage = (next, notice) => {
		image = next;
		imageId.value = next ? next.id : 0;
		choose.textContent = next
			? __('Replace image', 'ran-author-signature')
			: __('Choose image', 'ran-author-signature');
		remove.hidden = !next;
		status.replaceChildren();
		status.append(document.createElement('p'));
		status.firstChild.textContent = notice;
		draw();
	};

	signOff.addEventListener('input', draw);
	name.addEventListener('input', draw);

	if (!choose) {
		return;
	}

	let frame;

	choose.addEventListener('click', () => {
		if (!frame) {
			frame = window.wp.media({
				title: __('Choose your signature', 'ran-author-signature'),
				button: { text: __('Use this image', 'ran-author-signature') },
				library: { type: ['image/png', 'image/webp'] },
			});

			frame.on('select', async () => {
				const file = frame.state().get('selection').first().toJSON();

				if (!['image/png', 'image/webp'].includes(file.mime)) {
					status.textContent = __(
						'That file isn’t a PNG or WebP image. Your signature hasn’t changed.',
						'ran-author-signature'
					);
					return;
				}

				const solid = await isOpaque(file.url);
				opaque.value = solid ? '1' : '';
				setImage(
					file,
					solid
						? __(
								'This image has a solid background, so it appears exactly as it is. For a signature that matches your text, use one with a transparent background. Save your profile to keep it.',
								'ran-author-signature'
							)
						: __(
								'Image chosen. Save your profile to keep it.',
								'ran-author-signature'
							)
				);
			});
		}

		frame.open();
	});

	remove.addEventListener('click', () => {
		opaque.value = '';
		setImage(
			null,
			__(
				'Image removed. Save your profile to keep this change.',
				'ran-author-signature'
			)
		);
		choose.focus();
	});
})();
