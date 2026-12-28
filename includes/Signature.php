<?php
/**
 * An author's saved signature, and the HTML that shows it.
 *
 * @package RAN_Author_Signature
 */

namespace RAN\AuthorSignature;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads what an author saved in their profile, and renders it for posts and previews.
 */
final class Signature {
	/**
	 * User option holding the signature. Each site on a network has its own, because its image is in that site's Media Library.
	 */
	public const OPTION = 'ran_author_signature';

	/**
	 * Image types people can use. A JPEG always has a solid background, which the profile screen can remove.
	 *
	 * @var list<string>
	 */
	private const IMAGE_TYPES = array( 'image/png', 'image/webp', 'image/jpeg' );

	/**
	 * Width in pixels where there's no stylesheet. Matches style.css.
	 */
	private const DISPLAY_WIDTH = 260;

	/**
	 * Get an author's signature, with defaults for anything they haven't saved.
	 *
	 * @param int $user_id Author.
	 * @return array{sign_off:string,name:string,image_id:int,opaque:bool} Saved values. `opaque` means the image has no transparent background.
	 */
	public static function get( int $user_id ): array {
		$saved = get_user_option( self::OPTION, $user_id );
		$saved = is_array( $saved ) ? $saved : array();

		return array(
			'sign_off' => is_string( $saved['sign_off'] ?? null ) ? $saved['sign_off'] : self::get_default_sign_off(),
			'name'     => is_string( $saved['name'] ?? null ) ? $saved['name'] : '',
			'image_id' => absint( $saved['image_id'] ?? 0 ),
			'opaque'   => ! empty( $saved['opaque'] ),
		);
	}

	/**
	 * Get the sign-off for authors who haven't chosen one, in the language readers see.
	 *
	 * WordPress uses the language of the person editing in the admin and the editor's requests. Its switch_to_locale()
	 * would register the built-in post types again, losing what other plugins added to them, so this reads the site's
	 * translation without it.
	 *
	 * @return string Sign-off.
	 */
	private static function get_default_sign_off(): string {
		$locale = get_locale();
		if ( determine_locale() === $locale || ! ( is_admin() || isset( $_GET['_locale'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only says which language the editor asked for.
			return __( 'All the best,', 'ran-author-signature' );
		}

		$translations = \WP_Translation_Controller::get_instance();
		$file         = $GLOBALS['wp_textdomain_registry']->get( 'ran-author-signature', $locale ) . 'ran-author-signature-' . $locale;
		if ( ! $translations->load_file( $file . '.l10n.php', 'ran-author-signature', $locale ) ) {
			$translations->load_file( $file . '.mo', 'ran-author-signature', $locale );
		}

		$sign_off = $translations->translate( 'All the best,', '', 'ran-author-signature', $locale );
		return false === $sign_off ? 'All the best,' : $sign_off;
	}

	/**
	 * Get an author's signature image, if it still exists and is a type that can be used.
	 *
	 * @param int $image_id Attachment ID.
	 * @return array{url:string,width:int,height:int}|null Image, or null if there isn't one.
	 */
	public static function get_image( int $image_id ): ?array {
		if ( 0 === $image_id || ! in_array( get_post_mime_type( $image_id ), self::IMAGE_TYPES, true ) ) {
			return null;
		}

		$image = wp_get_attachment_image_src( $image_id, 'medium_large' );

		if ( ! is_array( $image ) || 1 > $image[1] || 1 > $image[2] ) {
			return null;
		}

		return array(
			'url'    => $image[0],
			'width'  => $image[1],
			'height' => $image[2],
		);
	}

	/**
	 * Render the signature of a post's author.
	 *
	 * The author always comes from the post, whoever added the block or shortcode.
	 *
	 * @param int                                              $post_id Post being signed.
	 * @param array{signOff?:string,showName?:bool,tint?:bool} $options Choices made for this one signature.
	 * @return string HTML without a wrapper, or an empty string if the post has no author.
	 */
	public static function render_for_post( int $post_id, array $options = array() ): string {
		// The author of a revision is whoever edited the post.
		$post_id   = wp_is_post_revision( $post_id ) ? (int) wp_get_post_parent_id( $post_id ) : $post_id;
		$author_id = (int) get_post_field( 'post_author', $post_id );

		return 0 < $author_id ? self::render( $author_id, $options ) : '';
	}

	/**
	 * Render one author's sign-off and signature.
	 *
	 * A screen reader hears the author's name once: from the image when no name is printed, or from the printed name.
	 *
	 * @param int                                              $user_id Author.
	 * @param array{signOff?:string,showName?:bool,tint?:bool} $options Choices made for this one signature. An empty `signOff` means none. Without it, the profile's is used.
	 * @return string HTML without a wrapper, or an empty string if there is no such author.
	 */
	public static function render( int $user_id, array $options = array() ): string {
		$user = get_userdata( $user_id );

		if ( false === $user ) {
			return '';
		}

		$signature = self::get( $user_id );
		$name      = '' !== $signature['name'] ? $signature['name'] : $user->display_name;
		$sign_off  = trim( (string) ( $options['signOff'] ?? $signature['sign_off'] ) );
		// Otherwise WordPress runs any shortcode typed into a profile, even in posts that are already published.
		$name      = str_replace( '[', '&#91;', $name );
		$sign_off  = str_replace( '[', '&#91;', $sign_off );
		$show_name = ! empty( $options['showName'] );
		$image     = self::get_image( $signature['image_id'] );
		$html      = '' !== $sign_off ? '<p class="ran-author-signature__sign-off">' . esc_html( $sign_off ) . '</p>' : '';

		if ( null === $image ) {
			return $html . '<p class="ran-author-signature__name">' . esc_html( $name ) . '</p>';
		}

		$label = $show_name
			? __( 'Signature', 'ran-author-signature' )
			/* translators: %s: author's name. */
			: sprintf( __( 'Signature of %s', 'ran-author-signature' ), $name );

		$picture = sprintf(
			'<img class="ran-author-signature__image" src="%1$s" width="%2$d" height="%3$d" alt="%4$s" />',
			esc_url( $image['url'] ),
			self::DISPLAY_WIDTH,
			max( 1, (int) round( self::DISPLAY_WIDTH * $image['height'] / $image['width'] ) ),
			esc_attr( $label )
		);

		// Without the stylesheet, as in feeds and emails, the ordinary image shows.
		if ( ( $options['tint'] ?? true ) && ! $signature['opaque'] && self::can_tint( $image['url'] ) ) {
			$picture = sprintf( '<span class="ran-author-signature__tint" style="--ran-author-signature-image:url(\'%1$s\')">%2$s</span>', esc_url( $image['url'] ), $picture );
		}

		$html .= $picture;

		return $show_name ? $html . '<p class="ran-author-signature__name is-printed">' . esc_html( $name ) . '</p>' : $html;
	}

	/**
	 * Check whether the signature can take the text color.
	 *
	 * Browsers refuse to use an image from another domain as a mask, which would leave an empty space.
	 *
	 * @param string $url Image address.
	 * @return bool Whether the image can be used as a mask.
	 */
	private static function can_tint( string $url ): bool {
		return wp_parse_url( $url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST );
	}
}
