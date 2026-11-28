<?php
/**
 * Remove this site's saved field configuration on uninstall.
 *
 * @package BrightDeskCheckoutFieldEditor
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

( static function (): void {
	if ( ! is_multisite() ) {
		delete_option( 'brightdesk_checkout_fields_lite' );
		return;
	}

	$offset = 0;
	do {
		$sites = get_sites(
			array(
				'fields' => 'ids',
				'number' => 100,
				'offset' => $offset,
			)
		);
		foreach ( $sites as $site ) {
			delete_blog_option( $site, 'brightdesk_checkout_fields_lite' );
		}
		$count   = count( $sites );
		$offset += $count;
	} while ( 100 === $count );
} )();
