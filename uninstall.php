<?php
/**
 * Uninstall cleanup for JusteAvis Testimonials.
 *
 * @package JusteAvis
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	$juste_avis_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $juste_avis_site_ids as $juste_avis_site_id ) {
		delete_blog_option( $juste_avis_site_id, 'juste_avis_connection' );
	}
} else {
	delete_option( 'juste_avis_connection' );
}
