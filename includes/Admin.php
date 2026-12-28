<?php
/**
 * The overview page, under Users, Profile or RAN Apps. The shared menu decides which.
 *
 * @package RAN_Author_Signature
 */

namespace RAN\AuthorSignature;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tells authors how to sign their posts, and shows administrators who has a signature.
 */
final class Admin {
	/**
	 * Page slug.
	 */
	private const PAGE_SLUG = 'ran-author-signature';

	/**
	 * How many authors to list.
	 */
	private const AUTHORS_SHOWN = 50;

	/**
	 * Add the page and its link on the Plugins screen.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( RAN_AUTHOR_SIGNATURE_PLUGIN_FILE ), array( __CLASS__, 'add_link' ) );
	}

	/**
	 * Add the page to RAN Apps for people with other RAN pages, or to Users, which is Profile for people who can't manage users.
	 *
	 * @return void
	 */
	public static function add_page(): void {
		$ran_admin_shell_menu_page = array(
			'slug'        => self::PAGE_SLUG,
			'title'       => __( 'RAN Author Signature', 'ran-author-signature' ),
			'short_title' => __( 'Author Signature', 'ran-author-signature' ),
			'menu_title'  => __( 'RAN Apps', 'ran-author-signature' ),
			'capability'  => 'edit_posts',
			'callback'    => array( __CLASS__, 'render' ),
			'parent'      => 'users.php',
		);
		include RAN_AUTHOR_SIGNATURE_PLUGIN_DIR . 'includes/generated/ran-admin-shell-menu.php';
	}

	/**
	 * Get the page's address, which is the same wherever it is in the menu.
	 *
	 * @return string Address.
	 */
	public static function get_url(): string {
		return admin_url( 'admin.php?page=' . self::PAGE_SLUG );
	}

	/**
	 * Add an Overview link to the plugin's row.
	 *
	 * @param array<int|string,string> $links Existing links.
	 * @return array<int|string,string> Links with this one first.
	 */
	public static function add_link( $links ): array {
		$link = sprintf( '<a href="%s">%s</a>', esc_url( self::get_url() ), esc_html__( 'Overview', 'ran-author-signature' ) );

		return array_merge( array( $link ), (array) $links );
	}

	/**
	 * Load the page's styles.
	 *
	 * @param string $hook_suffix Current admin page. Untyped, because any plugin can fire this hook.
	 * @return void
	 */
	public static function enqueue( $hook_suffix ): void {
		if ( ! str_ends_with( (string) $hook_suffix, '_page_' . self::PAGE_SLUG ) ) {
			return;
		}

		$url = RAN_AUTHOR_SIGNATURE_PLUGIN_URL . 'assets/';
		wp_enqueue_style( 'ran-author-signature-shell', $url . 'ran-admin-shell.css', array(), RAN_AUTHOR_SIGNATURE_VERSION );
		wp_enqueue_style( 'ran-author-signature-shell-transitions', $url . 'ran-admin-shell-transitions.css', array( 'ran-author-signature-shell' ), RAN_AUTHOR_SIGNATURE_VERSION );
		wp_enqueue_style( 'ran-author-signature-ui', $url . 'ran-author-signature-ui.css', array(), RAN_AUTHOR_SIGNATURE_VERSION );
		wp_enqueue_style( 'ran-author-signature-admin', $url . 'admin.css', array( 'ran-author-signature-shell', 'ran-author-signature-ui' ), RAN_AUTHOR_SIGNATURE_VERSION );
	}

	/**
	 * Show the page.
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$page_url        = self::get_url();
		$mark            = RAN_AUTHOR_SIGNATURE_PLUGIN_URL . 'assets/ran-author-signature-mark-shell.svg';
		$ran_admin_shell = array(
			'name'               => __( 'RAN Author Signature', 'ran-author-signature' ),
			'home_url'           => $page_url,
			'strapline'          => __( 'Rockets Are Nostalgic', 'ran-author-signature' ),
			'logo'               => array(
				'url'    => $mark,
				'width'  => 40,
				'height' => 40,
			),
			'background'         => array(
				'url'    => RAN_AUTHOR_SIGNATURE_PLUGIN_URL . ( is_rtl() ? 'assets/ran-author-signature-header-rtl.svg' : 'assets/ran-author-signature-header.svg' ),
				'width'  => 1200,
				'height' => 84,
			),
			'navigation_label'   => __( 'RAN Author Signature', 'ran-author-signature' ),
			'navigation_variant' => 'thick',
			'navigation'         => array(
				array(
					'label'   => __( 'Overview', 'ran-author-signature' ),
					'url'     => $page_url,
					'current' => true,
				),
			),
		);
		$authors         = ! current_user_can( 'list_users' ) ? array() : get_users(
			array(
				'capability' => 'edit_posts',
				'orderby'    => 'display_name',
				'number'     => self::AUTHORS_SHOWN + 1,
			)
		);
		?>
		<div class="ran-admin-shell-notices"><hr class="wp-header-end"></div>
		<?php include RAN_AUTHOR_SIGNATURE_PLUGIN_DIR . 'includes/generated/ran-admin-shell.php'; ?>
		<div class="wrap ran-author-signature-overview">
			<section class="ran-author-signature-ui-card ran-author-signature-ui-box-sizing" aria-labelledby="ran-author-signature-about">
				<div class="ran-author-signature-ui-card__content">
					<header class="ran-author-signature-overview__header">
						<img class="ran-author-signature-overview__mark" src="<?php echo esc_url( $mark ); ?>" width="48" height="48" alt="" />
						<div>
							<p class="ran-author-signature-overview__eyebrow"><?php esc_html_e( 'Profile field + block + shortcode', 'ran-author-signature' ); ?></p>
							<h2 id="ran-author-signature-about"><?php esc_html_e( 'Sign your posts in your own hand', 'ran-author-signature' ); ?></h2>
						</div>
					</header>
					<ol>
						<li><?php esc_html_e( 'Each author adds their sign-off and a picture of their signature to their profile.', 'ran-author-signature' ); ?></li>
						<li>
							<?php
							printf(
								/* translators: %s: shortcode. */
								esc_html__( 'They add the Author Signature block at the end of a post. In the classic editor, use %s.', 'ran-author-signature' ),
								'<code>[' . esc_html( Blocks::SHORTCODE ) . ']</code>'
							);
							?>
						</li>
					</ol>
					<p><?php esc_html_e( 'It always shows the signature of the post’s author, whoever adds it. If you change the author, the signature changes too.', 'ran-author-signature' ); ?></p>
					<p><a class="button button-primary" href="<?php echo esc_url( get_edit_profile_url() . '#ran-author-signature' ); ?>"><?php esc_html_e( 'Set up my signature', 'ran-author-signature' ); ?></a></p>
				</div>
			</section>
			<section class="ran-author-signature-ui-card ran-author-signature-ui-box-sizing" id="ran-author-signature-photo" aria-labelledby="ran-author-signature-photo-title">
				<div class="ran-author-signature-ui-card__content">
					<h2 id="ran-author-signature-photo-title"><?php esc_html_e( 'How to take the best photo', 'ran-author-signature' ); ?></h2>
					<p><?php esc_html_e( 'Sign a sheet of paper, take a photo and choose it in your profile. Then press Remove background, and only the ink is left. These make the biggest difference:', 'ran-author-signature' ); ?></p>
					<ul class="ul-disc">
						<li><?php esc_html_e( 'Sign with a dark pen on plain white paper. Pale ink is hard to tell from a shadow.', 'ran-author-signature' ); ?></li>
						<li><?php esc_html_e( 'Fill the photo with paper. The edge of a table can be mistaken for ink.', 'ran-author-signature' ); ?></li>
						<li><?php esc_html_e( 'Keep your signature to about half the width of the photo. With too little paper around it, thick strokes can come out hollow.', 'ran-author-signature' ); ?></li>
						<li><?php esc_html_e( 'Use even light, such as daylight from a window, and keep your shadow off the paper.', 'ran-author-signature' ); ?></li>
					</ul>
					<p><?php esc_html_e( 'If strokes are missing or there are extra marks in the preview, take another photo. Your original stays in the Media Library.', 'ran-author-signature' ); ?></p>
				</div>
			</section>
			<?php if ( array() !== $authors ) : ?>
			<section class="ran-author-signature-ui-card ran-author-signature-ui-box-sizing" aria-labelledby="ran-author-signature-authors">
				<div class="ran-author-signature-ui-card__content">
					<h2 id="ran-author-signature-authors"><?php esc_html_e( 'Your authors', 'ran-author-signature' ); ?></h2>
					<ul class="ran-author-signature-overview__authors">
						<?php foreach ( array_slice( $authors, 0, self::AUTHORS_SHOWN ) as $author ) : ?>
							<li>
								<?php if ( current_user_can( 'edit_user', $author->ID ) ) : ?>
									<a href="<?php echo esc_url( get_edit_user_link( $author->ID ) . '#ran-author-signature' ); ?>"><?php echo esc_html( $author->display_name ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $author->display_name ); ?>
								<?php endif; ?>
								<span><?php null === Signature::get_image( Signature::get( $author->ID )['image_id'] ) ? esc_html_e( 'Name only', 'ran-author-signature' ) : esc_html_e( 'Has a signature', 'ran-author-signature' ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php if ( self::AUTHORS_SHOWN < count( $authors ) ) : ?>
						<p><a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>"><?php esc_html_e( 'You have more authors. See everyone in Users', 'ran-author-signature' ); ?></a></p>
					<?php endif; ?>
				</div>
			</section>
			<?php endif; ?>
			<?php
			$ran_admin_shell_footer = array(
				'name'    => __( 'Author Signature', 'ran-author-signature' ),
				'version' => RAN_AUTHOR_SIGNATURE_VERSION,
			);
			include RAN_AUTHOR_SIGNATURE_PLUGIN_DIR . 'includes/generated/ran-admin-shell-footer.php';
			?>
		</div>
		<?php
	}
}
