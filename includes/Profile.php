<?php
/**
 * The Author Signature section of a user's profile.
 *
 * @package RAN_Author_Signature
 */

namespace RAN\AuthorSignature;

use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets everyone who can write posts save a sign-off, a name and a signature image.
 */
final class Profile {
	/**
	 * Name of the submitted fields, and prefix of their IDs.
	 */
	private const FIELD = 'ran_author_signature';

	/**
	 * Add the section to both profile screens.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'show_user_profile', array( __CLASS__, 'render' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'render' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Load the image picker and the preview on the profile screens.
	 *
	 * @param string $hook_suffix Current admin page. Untyped, because any plugin can fire this hook.
	 * @return void
	 */
	public static function enqueue( $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, array( 'profile.php', 'user-edit.php' ), true ) ) {
			return;
		}

		wp_enqueue_style( 'ran-author-signature-profile', RAN_AUTHOR_SIGNATURE_PLUGIN_URL . 'assets/profile.css', array( generate_block_asset_handle( 'ran/author-signature', 'style' ) ), RAN_AUTHOR_SIGNATURE_VERSION );
		wp_enqueue_script( 'ran-author-signature-profile', RAN_AUTHOR_SIGNATURE_PLUGIN_URL . 'assets/profile.js', array( 'wp-api-fetch', 'wp-i18n' ), RAN_AUTHOR_SIGNATURE_VERSION, true );
		wp_set_script_translations( 'ran-author-signature-profile', 'ran-author-signature' );

		if ( current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
		}
	}

	/**
	 * Show the section for anyone who can write posts.
	 *
	 * @param WP_User $user User being edited.
	 * @return void
	 */
	public static function render( WP_User $user ): void {
		if ( ! user_can( $user, 'edit_posts' ) ) {
			return;
		}

		$signature = Signature::get( $user->ID );
		$image     = Signature::get_image( $signature['image_id'] );
		$preview   = Signature::render( $user->ID );
		?>
		<h2 id="ran-author-signature"><?php esc_html_e( 'Author Signature', 'ran-author-signature' ); ?></h2>
		<p><?php esc_html_e( 'Add the Author Signature block to a post and this is what readers see.', 'ran-author-signature' ); ?></p>
		<table class="form-table ran-author-signature-profile" role="presentation" data-display-name="<?php echo esc_attr( $user->display_name ); ?>">
			<tr>
				<th scope="row"><label for="ran-author-signature-sign-off"><?php esc_html_e( 'Sign-off', 'ran-author-signature' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="ran-author-signature-sign-off" name="<?php echo esc_attr( self::FIELD ); ?>[sign_off]" value="<?php echo esc_attr( $signature['sign_off'] ); ?>" aria-describedby="ran-author-signature-sign-off-help" />
					<p class="description" id="ran-author-signature-sign-off-help"><?php esc_html_e( 'Appears above your signature. You can change it for a single post in the block’s settings, or leave it empty for none.', 'ran-author-signature' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ran-author-signature-name"><?php esc_html_e( 'Name', 'ran-author-signature' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="ran-author-signature-name" name="<?php echo esc_attr( self::FIELD ); ?>[name]" value="<?php echo esc_attr( $signature['name'] ); ?>" placeholder="<?php echo esc_attr( $user->display_name ); ?>" aria-describedby="ran-author-signature-name-help" />
					<p class="description" id="ran-author-signature-name-help">
						<?php
						printf(
							/* translators: %s: what a screen reader says, such as “Signature of Ada Lovelace”. */
							esc_html__( 'Screen readers say “%s”. Readers see the name if you have no image, or if you print it. Leave this empty to use your display name.', 'ran-author-signature' ),
							/* translators: %s: author's name. */
							'<span class="ran-author-signature-profile__spoken">' . esc_html( sprintf( __( 'Signature of %s', 'ran-author-signature' ), '' !== $signature['name'] ? $signature['name'] : $user->display_name ) ) . '</span>'
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Signature image', 'ran-author-signature' ); ?></th>
				<td>
					<?php if ( current_user_can( 'upload_files' ) ) : ?>
						<input type="hidden" id="ran-author-signature-image-id" name="<?php echo esc_attr( self::FIELD ); ?>[image_id]" value="<?php echo esc_attr( (string) ( null === $image ? 0 : $signature['image_id'] ) ); ?>"
							<?php if ( null !== $image ) : ?>
								data-url="<?php echo esc_url( (string) wp_get_attachment_url( $signature['image_id'] ) ); ?>" data-width="<?php echo esc_attr( (string) $image['width'] ); ?>" data-height="<?php echo esc_attr( (string) $image['height'] ); ?>"
							<?php endif; ?>
						/>
						<input type="hidden" id="ran-author-signature-opaque" name="<?php echo esc_attr( self::FIELD ); ?>[opaque]" value="<?php echo esc_attr( $signature['opaque'] ? '1' : '' ); ?>" />
						<button type="button" class="button hide-if-no-js" id="ran-author-signature-choose" aria-describedby="ran-author-signature-image-help"><?php null === $image ? esc_html_e( 'Choose image', 'ran-author-signature' ) : esc_html_e( 'Replace image', 'ran-author-signature' ); ?></button>
						<button type="button" class="button-link button-link-delete hide-if-no-js" id="ran-author-signature-remove" <?php echo null === $image ? 'hidden' : ''; ?>><?php esc_html_e( 'Remove image', 'ran-author-signature' ); ?></button>
						<p class="description" id="ran-author-signature-image-help"><?php esc_html_e( 'A photo or scan of dark ink on plain paper, or an image with a transparent background. Use a JPEG, PNG or WebP at least 600 pixels wide.', 'ran-author-signature' ); ?></p>
						<p><a href="<?php echo esc_url( Admin::get_url() . '#ran-author-signature-photo' ); ?>" target="_blank"><?php esc_html_e( 'How to take the best photo', 'ran-author-signature' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'ran-author-signature' ); ?></span><span aria-hidden="true" class="dashicons dashicons-external"></span></a></p>
						<div id="ran-author-signature-status" role="status">
							<?php if ( null !== $image && $signature['opaque'] ) : ?>
								<div class="notice notice-info inline"><p><?php esc_html_e( 'This image has a solid background, so it appears exactly as it is. If it’s dark ink on plain paper, you can remove the background.', 'ran-author-signature' ); ?></p></div>
							<?php endif; ?>
						</div>
						<button type="button" class="button hide-if-no-js" id="ran-author-signature-clear" <?php echo null === $image || ! $signature['opaque'] ? 'hidden' : ''; ?>><?php esc_html_e( 'Remove background', 'ran-author-signature' ); ?></button>
					<?php elseif ( null === $image ) : ?>
						<p><?php esc_html_e( 'Your account can’t upload images, so your posts show your name instead. An administrator can add your signature here. On a multisite network, that’s a network administrator.', 'ran-author-signature' ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'An administrator can change this image for you. On a multisite network, that’s a network administrator.', 'ran-author-signature' ); ?></p>
						<input type="hidden" id="ran-author-signature-image-id" data-url="<?php echo esc_url( $image['url'] ); ?>" data-width="<?php echo esc_attr( (string) $image['width'] ); ?>" data-height="<?php echo esc_attr( (string) $image['height'] ); ?>" />
						<input type="hidden" id="ran-author-signature-opaque" value="<?php echo esc_attr( $signature['opaque'] ? '1' : '' ); ?>" />
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Preview', 'ran-author-signature' ); ?></th>
				<td>
					<div class="ran-author-signature-profile__previews">
						<div class="ran-author-signature-profile__preview"><?php echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it's built. ?></div>
						<?php // The second copy only shows the colors, so a screen reader doesn't need it again. ?>
						<div class="ran-author-signature-profile__preview is-dark" aria-hidden="true"><?php echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it's built. ?></div>
					</div>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the section. Without permission to upload, the image stays as it was.
	 *
	 * @param int $user_id User being edited.
	 * @return void
	 */
	public static function save( $user_id ): void {
		$user_id = (int) $user_id;
		check_admin_referer( 'update-user_' . $user_id );

		if ( ! current_user_can( 'edit_user', $user_id ) || ! user_can( $user_id, 'edit_posts' ) || ! isset( $_POST[ self::FIELD ] ) || ! is_array( $_POST[ self::FIELD ] ) ) {
			return;
		}

		$input     = map_deep( wp_unslash( $_POST[ self::FIELD ] ), 'sanitize_text_field' );
		$signature = Signature::get( $user_id );

		foreach ( array( 'sign_off', 'name' ) as $field ) {
			if ( is_string( $input[ $field ] ?? null ) ) {
				$signature[ $field ] = $input[ $field ];
			}
		}

		if ( current_user_can( 'upload_files' ) && is_string( $input['image_id'] ?? null ) ) {
			$image_id              = absint( $input['image_id'] );
			$signature['image_id'] = null === Signature::get_image( $image_id ) ? 0 : $image_id;
			$signature['opaque']   = 0 < $signature['image_id'] && ! empty( $input['opaque'] );
		}

		update_user_option( $user_id, Signature::OPTION, wp_slash( $signature ) );
	}
}
