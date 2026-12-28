<?php
/**
 * What readers and screen readers get, and who can change it.
 *
 * @package RAN_Author_Signature
 */

namespace RAN\AuthorSignature\Tests;

use RAN\AuthorSignature\Admin;
use RAN\AuthorSignature\Profile;
use RAN\AuthorSignature\Signature;

/**
 * Covers the block, the shortcode and the profile fields.
 */
class SignatureTest extends \WP_UnitTestCase {
	/**
	 * Author of the post in each test.
	 *
	 * @var int
	 */
	private int $author;

	/**
	 * Create an author.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		$this->author = self::factory()->user->create(
			array(
				'role'         => 'author',
				'display_name' => 'Ada Lovelace',
			)
		);
	}

	/**
	 * Forget the submitted form and the language.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		$_POST    = array();
		$_REQUEST = array();
		unset( $_GET['_locale'], $_SERVER['HTTP_ACCEPT'] );
		get_post_type_object( 'post' )->template = array();
		unload_textdomain( 'ran-author-signature', true );
		\WP_Translation_Controller::get_instance()->set_locale( 'en_US' );
		parent::tear_down();
	}

	/**
	 * Without an image, readers see the sign-off and the author's name.
	 *
	 * @return void
	 */
	public function test_author_without_an_image_signs_with_their_name(): void {
		$html = $this->render_block();

		$this->assertStringContainsString( 'All the best,', $html );
		$this->assertStringContainsString( '>Ada Lovelace</p>', $html );
		$this->assertStringNotContainsString( '__image', $html );
	}

	/**
	 * The signature takes the text color, and a screen reader hears whose it is.
	 *
	 * @return void
	 */
	public function test_signature_takes_the_text_color(): void {
		$this->save_signature();

		$html = $this->render_block();

		$this->assertStringContainsString( '__tint', $html );
		$this->assertStringContainsString( 'alt="Signature of Ada Lovelace"', $html );
	}

	/**
	 * A screen reader hears a printed name once, not in the image's label as well.
	 *
	 * @return void
	 */
	public function test_printed_name_is_announced_once(): void {
		$this->save_signature();

		$html = $this->render_block( '{"showName":true}' );

		$this->assertStringContainsString( 'alt="Signature"', $html );
		$this->assertSame( 1, substr_count( $html, 'Ada Lovelace' ) );
	}

	/**
	 * An image that can't be tinted is shown as it is, instead of as a solid block or nothing.
	 *
	 * @dataProvider data_plain_images
	 *
	 * @param array<string,mixed> $signature Saved values.
	 * @param string              $attributes Block attributes.
	 * @param string              $host Domain the image is on.
	 * @return void
	 */
	public function test_image_that_cannot_be_tinted_is_shown_as_it_is( array $signature, string $attributes, string $host ): void {
		$this->save_signature( $signature );
		$move = static fn( $image ) => is_array( $image ) ? array_replace( $image, array( str_replace( 'example.org', $host, $image[0] ) ) ) : $image;
		add_filter( 'wp_get_attachment_image_src', $move );

		$html = $this->render_block( $attributes );

		$this->assertStringNotContainsString( '__tint', $html );
		$this->assertStringContainsString( 'alt="Signature of Ada Lovelace"', $html );
	}

	/**
	 * Reasons not to tint.
	 *
	 * @return array<string,array{0:array<string,mixed>,1:string,2:string}>
	 */
	public static function data_plain_images(): array {
		return array(
			'solid background' => array( array( 'opaque' => true ), '{}', 'example.org' ),
			'turned off'       => array( array(), '{"tint":false}', 'example.org' ),
			'another domain'   => array( array(), '{}', 'cdn.example.com' ),
		);
	}

	/**
	 * Neither the block nor the shortcode can sign as somebody else.
	 *
	 * @return void
	 */
	public function test_nobody_can_sign_as_someone_else(): void {
		$other = self::factory()->user->create( array( 'display_name' => 'Somebody Else' ) );

		$this->assertStringContainsString( 'Ada Lovelace', $this->render_block( '{"user_id":' . $other . ',"author":' . $other . '}' ) );
		$this->assertStringContainsString( 'Ada Lovelace', do_shortcode( '[ran_author_signature user_id="' . $other . '" author="' . $other . '"]' ) );
	}

	/**
	 * The shortcode has the block's choices, and escapes them.
	 *
	 * @return void
	 */
	public function test_shortcode_changes_the_sign_off_for_one_post(): void {
		$this->save_signature();
		$this->go_to_post();

		$html = do_shortcode( '[ran_author_signature sign_off="Yours & mine," show_name="yes"]' );

		$this->assertStringContainsString( '>Yours &amp; mine,</p>', $html );
		$this->assertStringContainsString( '>Ada Lovelace</p>', $html );
		$this->assertStringNotContainsString( 'All the best,', $html );
		$this->assertStringContainsString( '__tint', $html );

		$html = do_shortcode( '[ran_author_signature show_name="no" match_text="no"]' );

		$this->assertStringNotContainsString( '>Ada Lovelace</p>', $html );
		$this->assertStringNotContainsString( '__tint', $html );
	}

	/**
	 * A sign-off that isn't given comes from the profile, and an empty one means none.
	 *
	 * @dataProvider data_sign_offs
	 *
	 * @param string $attributes Block attributes.
	 * @param string $shortcode  Shortcode attributes.
	 * @param string $expected   Sign-off that readers see.
	 * @return void
	 */
	public function test_sign_off_can_be_changed_or_left_out( string $attributes, string $shortcode, string $expected ): void {
		$this->save_signature( array( 'sign_off' => 'Yours,' ) );
		$expected = '' === $expected ? '' : '<p class="ran-author-signature__sign-off">' . $expected . '</p>';

		foreach ( array( $this->render_block( $attributes ), do_shortcode( '[ran_author_signature' . $shortcode . ']' ) ) as $html ) {
			$this->assertStringContainsString( 'alt="Signature of Ada Lovelace"', $html );
			$this->assertStringStartsWith( '<div class="wp-block-ran-author-signature">' . $expected . '<span', $html );
		}
	}

	/**
	 * Ways to give a sign-off, or not to.
	 *
	 * @return array<string,array{0:string,1:string,2:string}>
	 */
	public static function data_sign_offs(): array {
		return array(
			'not given'   => array( '{}', '', 'Yours,' ),
			'given'       => array( '{"signOff":"Bye,"}', ' sign_off="Bye,"', 'Bye,' ),
			'empty'       => array( '{"signOff":""}', ' sign_off=""', '' ),
			'spaces only' => array( '{"signOff":"  "}', ' sign_off="  "', '' ),
		);
	}

	/**
	 * The editor gets the sign-off of the post's author, whoever is editing. Readers of the REST API don't.
	 *
	 * @return void
	 */
	public function test_only_people_editing_a_post_can_read_its_authors_sign_off(): void {
		$this->save_signature( array( 'sign_off' => 'Yours,' ) );
		$post = self::factory()->post->create( array( 'post_author' => $this->author ) );
		$read = static function ( string $context ) use ( $post ) {
			$request = new \WP_REST_Request( 'GET', '/wp/v2/posts/' . $post );
			$request->set_param( 'context', $context );

			return rest_do_request( $request );
		};

		$this->assertSame( 401, $read( 'edit' )->get_status() );
		$this->assertArrayNotHasKey( 'ran_author_signature_sign_off', $read( 'view' )->get_data() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'contributor' ) ) );
		$this->assertSame( 403, $read( 'edit' )->get_status() );
		$this->assertArrayNotHasKey( 'ran_author_signature_sign_off', $read( 'view' )->get_data() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( 'Yours,', $read( 'edit' )->get_data()['ran_author_signature_sign_off'] );

		wp_update_post(
			array(
				'ID'          => $post,
				'post_author' => self::factory()->user->create( array( 'role' => 'author' ) ),
			)
		);
		$this->assertSame( 'All the best,', $read( 'edit' )->get_data()['ran_author_signature_sign_off'] );

		// Without an author there's no sign-off to show, and the editor's own must not take its place.
		wp_update_post(
			array(
				'ID'          => $post,
				'post_author' => 0,
			)
		);
		$this->assertNull( $read( 'edit' )->get_data()['ran_author_signature_sign_off'] );
	}

	/**
	 * What an author types is only ever text, in every place it's printed.
	 *
	 * @return void
	 */
	public function test_an_authors_words_are_only_text(): void {
		$this->save_signature(
			array(
				'sign_off' => '<i>Bye</i> [ran_author_signature]',
				'name'     => '"><b>Ada</b>',
			)
		);

		$html = do_shortcode( $this->render_block() . $this->render_block( '{"showName":true}' ) );

		$this->assertStringNotContainsString( '<i>', $html );
		$this->assertStringNotContainsString( '<b>', $html );
		$this->assertSame( 2, substr_count( $html, 'Bye&lt;/i&gt; &#091;ran_author_signature]' ) );
	}

	/**
	 * Wherever someone reads the default sign-off, it's in the site's language. The rest of the admin is in theirs.
	 *
	 * @dataProvider data_languages
	 *
	 * @param string $site     Site's language.
	 * @param string $user     Language of the person editing.
	 * @param string $sign_off Default sign-off that readers see.
	 * @param string $label    Label of the profile field, for the person editing.
	 * @return void
	 */
	public function test_default_sign_off_is_in_the_sites_language( string $site, string $user, string $sign_off, string $label ): void {
		$this->add_german();
		add_filter( 'locale', static fn() => $site );
		update_user_meta( $this->author, 'locale', $user );
		wp_set_current_user( $this->author );
		get_post_type_object( 'post' )->template = array( array( 'core/quote' ) );

		$this->go_to_post();
		$post = get_the_ID();
		$this->start_request( $site );
		$this->assertStringContainsString( $sign_off, $this->render_block() );

		set_current_screen( 'profile.php' );
		$this->start_request( $user );
		$profile = get_echo( array( Profile::class, 'render' ), array( get_userdata( $this->author ) ) );
		$this->assertStringContainsString( 'value="' . $sign_off . '"', $profile );
		$this->assertSame( 3, substr_count( $profile, $sign_off ) );
		$this->assertStringContainsString( '>' . $label . '</label>', $profile );

		set_current_screen( 'front' );
		$_GET['_locale']        = 'user';
		$_SERVER['HTTP_ACCEPT'] = 'application/json';
		$this->start_request( $user );
		$request = new \WP_REST_Request( 'GET', '/wp/v2/posts/' . $post );
		$request->set_param( 'context', 'edit' );
		$this->assertSame( $sign_off, rest_do_request( $request )->get_data()['ran_author_signature_sign_off'] );
		$request = new \WP_REST_Request( 'GET', '/wp/v2/block-renderer/ran/author-signature' );
		$request->set_query_params(
			array(
				'context' => 'edit',
				'post_id' => $post,
			)
		);
		$this->assertStringContainsString( $sign_off, rest_do_request( $request )->get_data()['rendered'] );

		$this->assertSame( $label, __( 'Sign-off', 'ran-author-signature' ) );
		// Switching WordPress's own language would undo what other plugins changed in the built-in post types.
		$this->assertSame( array( array( 'core/quote' ) ), get_post_type_object( 'post' )->template );
	}

	/**
	 * A site and an editor with different languages.
	 *
	 * @return array<string,array{0:string,1:string,2:string,3:string}>
	 */
	public static function data_languages(): array {
		return array(
			'German editor on an English site' => array( 'en_US', 'de_DE', 'All the best,', 'Grußformel' ),
			'English editor on a German site'  => array( 'de_DE', 'en_US', 'Viele Grüße,', 'Sign-off' ),
		);
	}

	/**
	 * Readers keep the language that another plugin chose for the page.
	 *
	 * @return void
	 */
	public function test_readers_keep_the_language_of_a_translated_page(): void {
		$this->add_german();
		add_filter( 'determine_locale', static fn() => 'de_DE' );
		$this->start_request( 'de_DE' );

		$this->assertStringContainsString( 'Viele Grüße,', $this->render_block() );
	}

	/**
	 * A revision is signed by the post's author, not by whoever edited it.
	 *
	 * @return void
	 */
	public function test_revision_has_the_posts_author(): void {
		$post = self::factory()->post->create( array( 'post_author' => $this->author ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$revision = wp_save_post_revision( $post );

		$this->assertIsInt( $revision );
		$this->assertNotSame( (string) $this->author, get_post_field( 'post_author', $revision ) );
		$this->assertStringContainsString( 'Ada Lovelace', Signature::render_for_post( $revision ) );
	}

	/**
	 * A deleted image leaves the author's name, not a gap.
	 *
	 * @return void
	 */
	public function test_deleted_image_falls_back_to_the_name(): void {
		wp_delete_attachment( $this->save_signature(), true );

		$this->assertStringContainsString( '>Ada Lovelace</p>', $this->render_block() );
	}

	/**
	 * An author can save their own signature, and an empty sign-off stays empty.
	 *
	 * @return void
	 */
	public function test_author_saves_their_signature(): void {
		$image = $this->create_image();

		$this->submit(
			$this->author,
			array(
				'sign_off' => '',
				'name'     => 'Ada <b>L</b>',
				'image_id' => (string) $image,
				'opaque'   => '1',
			)
		);

		$this->assertSame(
			array(
				'sign_off' => '',
				'name'     => 'Ada L',
				'image_id' => $image,
				'opaque'   => true,
			),
			Signature::get( $this->author )
		);
	}

	/**
	 * A photo can be a signature, but a file that isn't an image can't.
	 *
	 * @return void
	 */
	public function test_other_files_are_refused(): void {
		$file = self::factory()->attachment->create( array( 'post_mime_type' => 'application/pdf' ) );

		$photo = $this->create_image();
		wp_update_post(
			array(
				'ID'             => $photo,
				'post_mime_type' => 'image/jpeg',
			)
		);

		$this->submit( $this->author, array( 'image_id' => (string) $photo ) );
		$this->assertSame( $photo, Signature::get( $this->author )['image_id'] );

		$this->submit( $this->author, array( 'image_id' => (string) $file ) );
		$this->assertSame( 0, Signature::get( $this->author )['image_id'] );
	}

	/**
	 * Contributors can change their words, but not the image an administrator gave them.
	 *
	 * @return void
	 */
	public function test_contributor_keeps_the_image_an_administrator_added(): void {
		$image = $this->save_signature();
		get_userdata( $this->author )->set_role( 'contributor' );

		$this->submit(
			$this->author,
			array(
				'sign_off' => 'Bye,',
				'image_id' => '0',
			)
		);

		$this->assertSame( 'Bye,', Signature::get( $this->author )['sign_off'] );
		$this->assertSame( $image, Signature::get( $this->author )['image_id'] );
	}

	/**
	 * One author can't change another's signature.
	 *
	 * @return void
	 */
	public function test_author_cannot_change_someone_else(): void {
		$other = self::factory()->user->create( array( 'role' => 'author' ) );

		$this->submit( $other, array( 'sign_off' => 'Forged,' ) );

		$this->assertSame( 'All the best,', Signature::get( $other )['sign_off'] );
	}

	/**
	 * A form that didn't come from the profile screen changes nothing.
	 *
	 * @return void
	 */
	public function test_form_without_a_valid_nonce_is_refused(): void {
		wp_set_current_user( $this->author );
		$_POST    = array( 'ran_author_signature' => array( 'sign_off' => 'Forged,' ) );
		$_REQUEST = array( '_wpnonce' => 'wrong' );

		$this->expectException( \WPDieException::class );
		Profile::save( $this->author );
	}

	/**
	 * Authors can open the overview for its photo tips, but not see who else writes here.
	 */
	public function test_authors_see_the_photo_tips_but_not_other_authors(): void {
		self::factory()->user->create(
			array(
				'role'         => 'editor',
				'display_name' => 'Zelda Quill',
			)
		);

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		$page = get_echo( array( Admin::class, 'render' ) );
		$this->assertStringContainsString( 'id="ran-author-signature-photo"', $page );
		$this->assertStringNotContainsString( 'Zelda Quill', $page );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertStringContainsString( 'Zelda Quill', get_echo( array( Admin::class, 'render' ) ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->assertSame( '', get_echo( array( Admin::class, 'render' ) ) );
	}

	/**
	 * The shared menu can move the page, so its address and styles work wherever it is.
	 *
	 * @return void
	 */
	public function test_overview_works_wherever_the_menu_puts_it(): void {
		unset( $GLOBALS['ran_rocketsarenostalgic_apps_menu'] );
		Admin::add_page();
		$page = $GLOBALS['ran_rocketsarenostalgic_apps_menu']['pages']['ran-author-signature'];
		unset( $GLOBALS['ran_rocketsarenostalgic_apps_menu'] );
		$this->assertSame( array( 'users.php', 'edit_posts' ), array( $page['parent'], $page['capability'] ) );
		$this->assertSame( admin_url( 'admin.php?page=ran-author-signature' ), Admin::get_url() );

		Admin::enqueue( 'users.php' );
		$this->assertFalse( wp_style_is( 'ran-author-signature-shell', 'enqueued' ) );
		$this->assertFalse( wp_style_is( 'ran-author-signature-shell-transitions', 'enqueued' ) );
		foreach ( array( 'users', 'profile', 'ran-apps' ) as $parent ) {
			wp_styles()->queue = array();
			Admin::enqueue( $parent . '_page_ran-author-signature' );
			$this->assertTrue( wp_style_is( 'ran-author-signature-shell', 'enqueued' ) );
			$this->assertTrue( wp_style_is( 'ran-author-signature-shell-transitions', 'enqueued' ) );
		}

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		$this->assertStringContainsString( '>Author Signature ' . RAN_AUTHOR_SIGNATURE_VERSION . '</p>', get_echo( array( Admin::class, 'render' ) ) );
	}

	/**
	 * Only people who can write posts have the section in their profile.
	 *
	 * @return void
	 */
	public function test_subscribers_have_no_signature_section(): void {
		$subscriber = self::factory()->user->create_and_get( array( 'role' => 'subscriber' ) );

		$this->assertSame( '', get_echo( array( Profile::class, 'render' ), array( $subscriber ) ) );
		$this->assertStringContainsString( 'id="ran-author-signature"', get_echo( array( Profile::class, 'render' ), array( get_userdata( $this->author ) ) ) );
	}

	/**
	 * Deleting the plugin forgets every signature, and keeps the images.
	 *
	 * @return void
	 */
	public function test_uninstall_removes_signatures_but_not_images(): void {
		$image = $this->save_signature();
		define( 'WP_UNINSTALL_PLUGIN', 'ran-author-signature/ran-author-signature.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress defines this when it deletes a plugin.

		require dirname( __DIR__, 2 ) . '/uninstall.php';
		wp_cache_flush();

		$this->assertFalse( get_user_option( Signature::OPTION, $this->author ) );
		$this->assertInstanceOf( \WP_Post::class, get_post( $image ) );
	}

	/**
	 * Give the plugin a made-up German translation.
	 *
	 * @return void
	 */
	private function add_german(): void {
		$directory = get_temp_dir();
		file_put_contents( $directory . 'ran-author-signature-de_DE.l10n.php', "<?php return array( 'messages' => array( 'All the best,' => 'Viele Grüße,', 'Sign-off' => 'Grußformel' ) );" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A temporary file for this test.
		$GLOBALS['wp_textdomain_registry']->set( 'ran-author-signature', 'de_DE', $directory );
	}

	/**
	 * Start again with no translations loaded, as WordPress does for each request.
	 *
	 * @param string $locale Language WordPress should use for it.
	 * @return void
	 */
	private function start_request( string $locale ): void {
		$this->assertSame( $locale, determine_locale() );
		unload_textdomain( 'ran-author-signature', true );
		\WP_Translation_Controller::get_instance()->set_locale( $locale );
	}

	/**
	 * Create a signature image without a file, which is enough for its address and size.
	 *
	 * @return int Attachment ID.
	 */
	private function create_image(): int {
		$image = self::factory()->attachment->create_object(
			array(
				'file'           => '2026/12/signature.png',
				'post_mime_type' => 'image/png',
			)
		);
		wp_update_attachment_metadata(
			$image,
			array(
				'width'  => 600,
				'height' => 200,
				'file'   => '2026/12/signature.png',
			)
		);

		return $image;
	}

	/**
	 * Save a signature with an image for the author.
	 *
	 * @param array<string,mixed> $values Values that differ from the usual ones.
	 * @return int Attachment ID.
	 */
	private function save_signature( array $values = array() ): int {
		$image = $this->create_image();
		update_user_option( $this->author, Signature::OPTION, array_merge( array( 'image_id' => $image ), $values ) );

		return $image;
	}

	/**
	 * Make a post by the author the current one.
	 *
	 * @return void
	 */
	private function go_to_post(): void {
		$GLOBALS['post'] = self::factory()->post->create_and_get( // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the current post, as the loop does.
			array( 'post_author' => $this->author )
		);
		setup_postdata( $GLOBALS['post'] );
	}

	/**
	 * Render the block in a post by the author.
	 *
	 * @param string $attributes Block attributes as JSON.
	 * @return string HTML.
	 */
	private function render_block( string $attributes = '{}' ): string {
		$this->go_to_post();

		return do_blocks( '<!-- wp:ran/author-signature ' . $attributes . ' /-->' );
	}

	/**
	 * Submit the profile section as the author.
	 *
	 * @param int                  $user_id User being edited.
	 * @param array<string,string> $fields Submitted values.
	 * @return void
	 */
	private function submit( int $user_id, array $fields ): void {
		wp_set_current_user( $this->author );
		$_POST    = array( 'ran_author_signature' => wp_slash( $fields ) );
		$_REQUEST = array( '_wpnonce' => wp_create_nonce( 'update-user_' . $user_id ) );
		Profile::save( $user_id );
	}
}
