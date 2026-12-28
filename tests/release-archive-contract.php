<?php
/**
 * Check that files WordPress never uses stay out of the release archive.
 *
 * @package RAN_Author_Signature
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput -- Standalone CLI test; it runs without WordPress and writes only a temporary archive and terminal text.

require_once dirname( __DIR__ ) . '/scripts/build-release.php';

$root    = dirname( __DIR__ );
$files   = ran_author_signature_release_files( $root, ran_author_signature_release_allowlist( $root ) );
$version = ran_author_signature_release_plugin_version( $root );
$unused  = array(
	'README.md',
	'assets/ran-author-signature-ui.json',
	'includes/generated/ran-admin-shell.provenance.json',
	'blocks/author-signature/render.php',
);
$needed  = array(
	'assets/ran-admin-shell-transitions.css',
	'blocks/author-signature/index.js',
	'build/blocks/author-signature/render.php',
);

if ( array() !== array_intersect( $unused, $files ) || array() !== array_diff( $needed, $files ) ) {
	fwrite( STDERR, "The release file list has a file WordPress never uses, or is missing one it needs.\n" );
	exit( 1 );
}

$archive_path = (string) tempnam( sys_get_temp_dir(), 'ran-archive-' );

try {
	foreach ( $unused as $file ) {
		$archive = new ZipArchive();
		$archive->open( $archive_path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
		$archive->addFromString( RAN_AUTHOR_SIGNATURE_RELEASE_SLUG . '/' . $file, 'unused' );
		$archive->close();

		$message = '';

		try {
			ran_author_signature_release_validate_archive( $archive_path, array( $file ), $version );
		} catch ( RuntimeException $exception ) {
			$message = $exception->getMessage();
		}

		if ( ! str_contains( $message, 'WordPress never uses this file' ) ) {
			fwrite( STDERR, 'The archive check accepted ' . $file . ".\n" );
			exit( 1 );
		}
	}
} finally {
	unlink( $archive_path );
}

echo "Release archive contract passed.\n";
