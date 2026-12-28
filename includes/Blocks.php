<?php
/**
 * The Author Signature block, and the shortcode for the classic editor.
 *
 * @package RAN_Author_Signature
 */

namespace RAN\AuthorSignature;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the compiled block and the shortcode. Both use the same renderer.
 */
final class Blocks {
	/**
	 * Shortcode for people who don't use the block editor.
	 */
	public const SHORTCODE = 'ran_author_signature';

	/**
	 * Register the block and the shortcode.
	 *
	 * @return void
	 */
	public static function register(): void {
		register_block_type( RAN_AUTHOR_SIGNATURE_PLUGIN_DIR . 'build/blocks/author-signature' );
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render_shortcode' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_field' ) );
	}

	/**
	 * Give the editor the sign-off in the profile of the post's author, for the block's setting.
	 *
	 * It belongs to the post, because an editor can't always read the user who wrote it. Only the `edit` context
	 * has it, so WordPress refuses it to anyone who can't edit posts.
	 *
	 * @return void
	 */
	public static function register_rest_field(): void {
		register_rest_field(
			array_values( get_post_types( array( 'show_in_rest' => true ) ) ),
			'ran_author_signature_sign_off',
			array(
				'get_callback' => static function ( array $post ): ?string {
					$author_id = (int) get_post_field( 'post_author', $post['id'] ?? 0 );

					return 0 < $author_id ? Signature::get( $author_id )['sign_off'] : null;
				},
				'schema'       => array(
					'description' => __( 'Sign-off in the profile of the post’s author.', 'ran-author-signature' ),
					'type'        => array( 'string', 'null' ),
					'context'     => array( 'edit' ),
					'readonly'    => true,
				),
			)
		);
	}

	/**
	 * Render `[ran_author_signature]`, which can have `sign_off`, `show_name="yes"` and `match_text="no"`.
	 *
	 * `sign_off=""` means none. Without `sign_off`, it's the one in the author's profile.
	 *
	 * @param array<string,string>|string $attributes Shortcode attributes, or an empty string if there are none.
	 * @return string Signature of the current post's author.
	 */
	public static function render_shortcode( $attributes ): string {
		$attributes = shortcode_atts(
			array(
				'sign_off'   => null,
				'show_name'  => 'no',
				'match_text' => 'yes',
			),
			$attributes,
			self::SHORTCODE
		);
		$html       = Signature::render_for_post(
			(int) get_the_ID(),
			array(
				'signOff'  => $attributes['sign_off'],
				'showName' => filter_var( $attributes['show_name'], FILTER_VALIDATE_BOOLEAN ),
				'tint'     => filter_var( $attributes['match_text'], FILTER_VALIDATE_BOOLEAN ),
			)
		);

		if ( '' === $html ) {
			return '';
		}

		wp_enqueue_style( generate_block_asset_handle( 'ran/author-signature', 'style' ) );

		return '<div class="wp-block-ran-author-signature">' . $html . '</div>';
	}
}
