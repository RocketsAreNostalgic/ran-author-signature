<?php
/**
 * Verify the exact runtime contents and metadata of a RAN Author Signature archive.
 *
 * Usage: php scripts/verify-release.php [archive-path]
 *
 * @package RAN_Author_Signature
 */

// phpcs:disable WordPress.WP.AlternativeFunctions -- Standalone CLI process; output is terminal text and native local filesystem operations do not require WordPress.

declare(strict_types = 1);

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

require_once __DIR__ . '/build-release.php';

$plugin_root = dirname( __DIR__ );

try {
	if ( ! class_exists( 'ZipArchive' ) ) {
		throw new RuntimeException( 'The PHP ZipArchive extension is required to verify release archives.' );
	}

	$version   = ran_author_signature_release_plugin_version( $plugin_root );
	$allowlist = ran_author_signature_release_allowlist( $plugin_root );
	$files     = ran_author_signature_release_files( $plugin_root, $allowlist );
	ran_author_signature_release_validate_versions( $plugin_root, $version );

	$archive_path = $argv[1] ?? $plugin_root . '/dist/' . RAN_AUTHOR_SIGNATURE_RELEASE_SLUG . '-' . $version . '.zip';

	if ( ! is_readable( $archive_path ) ) {
		throw new RuntimeException( 'A readable release ZIP is required.' );
	}

	ran_author_signature_release_validate_archive( $archive_path, $files, $version );
	fwrite( STDOUT, "Release archive structure and metadata are valid.\n" );
} catch ( Throwable $exception ) {
	fwrite( STDERR, $exception->getMessage() . PHP_EOL );
	exit( 1 );
}
