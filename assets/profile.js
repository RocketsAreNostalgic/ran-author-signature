/**
 * Author Signature section of the profile screen: the image picker and the live preview.
 *
 * Works on the fields and previews that includes/Profile.php prints. The profile only
 * changes when the person presses its own button. "Remove background" saves a new image
 * in the Media Library straight away.
 */
(() => {
	const { __, sprintf } = window.wp.i18n;
	const TYPES = ['image/png', 'image/webp', 'image/jpeg'];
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
	const clear = find('clear');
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

			const seeThrough = data.filter(
				(value, index) => index % 4 === 3 && value < 128
			).length;

			// A signature is mostly background. Allow for a see-through edge on a scan.
			return seeThrough < 1000;
		} catch {
			return false;
		}
	};

	/**
	 * Remove the paper from a photo or scan of a signature, and crop it to the ink.
	 *
	 * @param {string} url Image address.
	 * @return {Promise<?Blob>} PNG with a transparent background, or null if there's no dark ink.
	 */
	const removePaper = async (url) => {
		const picture = new window.Image();
		picture.src = url;
		await picture.decode();

		const scale = Math.min(
			1,
			2400 / Math.max(picture.naturalWidth, picture.naturalHeight)
		);
		const canvas = document.createElement('canvas');
		canvas.width = Math.round(picture.naturalWidth * scale);
		canvas.height = Math.round(picture.naturalHeight * scale);
		const { width, height } = canvas;
		const context = canvas.getContext('2d');
		context.fillStyle = '#fff';
		context.fillRect(0, 0, width, height);
		context.drawImage(picture, 0, 0, width, height);
		const pixels = context.getImageData(0, 0, width, height);
		const { data } = pixels;

		// The lightest point in each part of the photo is paper, even in a shadow.
		const size = Math.ceil(Math.max(width, height) / 30);
		const columns = Math.ceil(width / size);
		const paper = [];
		const light = new Float32Array(width * height);

		/**
		 * Find which part of the photo a point is in.
		 *
		 * @param {number} pixel Position, counted from the top left.
		 * @return {number} Part.
		 */
		const partOf = (pixel) =>
			Math.floor(pixel / width / size) * columns +
			Math.floor((pixel % width) / size);

		let total = 0;

		light.forEach((_, pixel) => {
			const i = pixel * 4;
			const part = partOf(pixel);
			light[pixel] = data[i] + data[i + 1] + data[i + 2];
			total += light[pixel];
			paper[part] = Math.max(paper[part] ?? 1, light[pixel]);
		});

		// How much darker each point is than its paper, from 0 to 255. The darkest 0.1% is ink, if there is any.
		const dark = Uint8Array.from(
			light,
			(value, pixel) => 255 * (1 - value / paper[partOf(pixel)])
		);
		const ink = dark.slice().sort()[Math.floor(dark.length * 0.999)];

		// A mostly dark picture is light ink on dark paper, which this can't tell apart.
		if (ink < 90 || total / light.length < 255) {
			return null;
		}

		const color = [0, 0, 0];
		let count = 0;
		let [left, top, right, bottom] = [width, height, 0, 0];

		dark.forEach((value, pixel) => {
			const i = pixel * 4;
			data[i + 3] =
				255 * Math.min(1, Math.max(0, (value / ink - 0.4) / 0.3));

			if (data[i + 3] === 255) {
				count++;
				color.forEach((_, n) => (color[n] += data[i + n]));
				left = Math.min(left, pixel % width);
				right = Math.max(right, pixel % width);
				top = Math.min(top, Math.floor(pixel / width));
				bottom = Math.max(bottom, Math.floor(pixel / width));
			}
		});

		// One ink color leaves no trace of the paper around the edges.
		dark.forEach((_, pixel) =>
			color.forEach((sum, n) => (data[pixel * 4 + n] = sum / count))
		);

		canvas.width = right - left + 1;
		canvas.height = bottom - top + 1;
		context.putImageData(pixels, -left, -top);

		return new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
	};

	/**
	 * Say what happened, on screen and to screen readers.
	 *
	 * @param {string} message Message.
	 * @param {string} type    WordPress notice type: info, success or error.
	 */
	const say = (message, type = 'info') => {
		const notice = document.createElement('div');
		notice.className = `notice notice-${type} inline`;
		notice.append(document.createElement('p'));
		notice.firstChild.textContent = message;
		status.replaceChildren(notice);
	};

	/**
	 * Use an image, or none, and say what happened.
	 *
	 * @param {?{id: number, url: string, width: number, height: number}} next    Image.
	 * @param {string}                                                    message Message.
	 * @param {string}                                                    type    WordPress notice type.
	 */
	const setImage = (next, message, type) => {
		image = next;
		imageId.value = next ? next.id : 0;
		choose.textContent = next
			? __('Replace image', 'ran-author-signature')
			: __('Choose image', 'ran-author-signature');
		remove.hidden = !next;
		clear.hidden = !opaque.value;
		say(message, type);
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
				library: { type: TYPES },
			});

			frame.on('select', async () => {
				const file = frame.state().get('selection').first().toJSON();

				if (!TYPES.includes(file.mime)) {
					say(
						__(
							'That file isn’t a JPEG, PNG or WebP image. Your signature hasn’t changed.',
							'ran-author-signature'
						),
						'error'
					);
					return;
				}

				const solid =
					file.mime === 'image/jpeg' || (await isOpaque(file.url));
				opaque.value = solid ? '1' : '';
				setImage(
					file,
					solid
						? __(
								'This image has a solid background, so it appears exactly as it is. If it’s dark ink on plain paper, you can remove the background. Save your profile to keep the image.',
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

	clear.addEventListener('click', async () => {
		if (clear.getAttribute('aria-disabled')) {
			return;
		}

		// The person may choose another image, or none, before this one is ready.
		const original = image;
		clear.setAttribute('aria-disabled', 'true');
		say(__('Removing the background…', 'ran-author-signature'));

		try {
			const png = await removePaper(original.url);

			if (image !== original) {
				return;
			}

			if (!png) {
				say(
					__(
						'No dark ink found, so nothing has changed. Follow “How to take the best photo” above, then try again.',
						'ran-author-signature'
					),
					'error'
				);
				return;
			}

			const body = new window.FormData();
			body.append('file', png, 'signature.png');
			const file = await window.wp.apiFetch({
				path: '/wp/v2/media',
				method: 'POST',
				body,
			});

			if (image !== original) {
				return;
			}

			const hadFocus = clear.ownerDocument.activeElement === clear;
			opaque.value = '';
			setImage(
				{
					id: file.id,
					url: file.source_url,
					width: file.media_details.width,
					height: file.media_details.height,
				},
				__(
					'Background removed. Check the preview, then save your profile to keep it. If strokes are missing or there are extra marks, take another photo. The new image is in your Media Library, next to the original.',
					'ran-author-signature'
				),
				'success'
			);

			if (hadFocus) {
				choose.focus();
			}
		} catch (error) {
			if (image !== original) {
				return;
			}

			say(
				sprintf(
					/* translators: %s: reason, from WordPress or the browser. */
					__(
						'The background couldn’t be removed, so nothing has changed. %s',
						'ran-author-signature'
					),
					error.message
				),
				'error'
			);
		} finally {
			clear.removeAttribute('aria-disabled');
		}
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
