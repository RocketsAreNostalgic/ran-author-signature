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
	 * Image types that can have a transparent background.
	 *
	 * @var list<string>
	 */
	public const IMAGE_TYPES = array( 'image/png', 'image/webp' );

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
	 * Get the sign-off for authors who haven't chosen one.
	 *
	 * @return string Sign-off.
	 */
	public static function get_default_sign_off(): string {
		return __( 'All the best,', 'ran-author-signature' );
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
	 * The author always comes from the post, so nobody can sign as someone else.
	 *
	 * @param int                                               $post_id Post being signed.
	 * @param array{signOff?:string,showName?:bool,tint?:bool} $options Choices made for this one signature.
	 * @return string HTML without a wrapper, or an empty string if the post has no author.
	 */
	public static function render_for_post( int $post_id, array $options = array() ): string {
		$author_id = (int) get_post_field( 'post_author', $post_id );

		return 0 < $author_id ? self::render( $author_id, $options ) : '';
	}

	/**
	 * Render one author's sign-off and signature.
	 *
	 * A screen reader hears the author's name once: from the image when no name is printed, or from the printed name.
	 *
	 * @param int                                               $user_id Author.
	 * @param array{signOff?:string,showName?:bool,tint?:bool} $options Choices made for this one signature.
	 * @return string HTML without a wrapper, or an empty string if there is no such author.
	 */
	public static function render( int $user_id, array $options = array() ): string {
		$user = get_userdata( $user_id );

		if ( false === $user ) {
			return '';
		}

		$signature = self::get( $user_id );
		$name      = '' !== $signature['name'] ? $signature['name'] : $user->display_name;
		$sign_off  = trim( (string) ( $options['signOff'] ?? '' ) );
		$sign_off  = '' !== $sign_off ? $sign_off : $signature['sign_off'];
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

		if ( ( $options['tint'] ?? true ) && ! $signature['opaque'] && self::can_tint( $image['url'] ) ) {
			$html .= sprintf(
				'<span class="ran-author-signature__image is-tinted" role="img" aria-label="%1$s" style="--ran-author-signature-image:url(\'%2$s\');aspect-ratio:%3$d/%4$d"></span>',
				esc_attr( $label ),
				esc_url( $image['url'] ),
				$image['width'],
				$image['height']
			);
		} else {
			$html .= sprintf(
				'<img class="ran-author-signature__image" src="%2$s" width="%3$d" height="%4$d" alt="%1$s" />',
				esc_attr( $label ),
				esc_url( $image['url'] ),
				$image['width'],
				$image['height']
			);
		}

		return $show_name ? $html . '<p class="ran-author-signature__name is-printed">' . esc_html( $name ) . '</p>' : $html;
	}

	/**
	 * Check whether the signature can take the text color where it's shown.
	 *
	 * Feeds have no stylesheet, and browsers refuse to use an image from another domain
	 * as a mask. Either would leave an empty space, so both get the ordinary image.
	 *
	 * @param string $url Image address.
	 * @return bool Whether the image can be used as a mask.
	 */
	private static function can_tint( string $url ): bool {
		return ! is_feed() && wp_parse_url( $url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST );
	}
}
