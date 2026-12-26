<?php
/**
 * Remove every author's saved sign-off, name and choice of image.
 *
 * The images stay in the Media Library, because authors may use them elsewhere.
 * WordPress runs this once when the plugin is deleted, so a network needs every site cleared here.
 *
 * @package RAN_Author_Signature
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$ran_author_signature_site_ids = is_multisite()
	? get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	)
	: array( get_current_blog_id() );

foreach ( $ran_author_signature_site_ids as $ran_author_signature_site_id ) {
	delete_metadata( 'user', 0, $wpdb->get_blog_prefix( $ran_author_signature_site_id ) . 'ran_author_signature', '', true );
}
