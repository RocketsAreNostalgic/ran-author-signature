<?php
/**
 * Plugin Name: RAN Author Signature
 * Plugin URI: https://github.com/RocketsAreNostalgic/ran-author-signature
 * Description: Lets each author add their handwritten signature and sign-off to their posts, with a block or a shortcode.
 * x-release-please-start-version
 * Version: 0.1.0
 * x-release-please-end
 * Author: Rockets Are Nostalgic
 * Author URI: https://github.com/RocketsAreNostalgic/
 * Text Domain: ran-author-signature
 * Domain Path: /languages
 * Requires at least: 6.8
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 *
 * @package RAN_Author_Signature
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore Squiz.Commenting.InlineComment.InvalidEndChar -- Release Please marker.
define( 'RAN_AUTHOR_SIGNATURE_VERSION', '0.1.0' ); // x-release-please-version
define( 'RAN_AUTHOR_SIGNATURE_PLUGIN_FILE', __FILE__ );
define( 'RAN_AUTHOR_SIGNATURE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'RAN_AUTHOR_SIGNATURE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once RAN_AUTHOR_SIGNATURE_PLUGIN_DIR . 'includes/Signature.php';
require_once RAN_AUTHOR_SIGNATURE_PLUGIN_DIR . 'includes/Blocks.php';
require_once RAN_AUTHOR_SIGNATURE_PLUGIN_DIR . 'includes/Profile.php';
require_once RAN_AUTHOR_SIGNATURE_PLUGIN_DIR . 'includes/Admin.php';

add_action( 'init', array( \RAN\AuthorSignature\Blocks::class, 'register' ) );
\RAN\AuthorSignature\Profile::register();
\RAN\AuthorSignature\Admin::register();
