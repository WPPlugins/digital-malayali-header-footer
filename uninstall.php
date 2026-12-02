<?php
/**
 * Remove all plugin data on uninstall.
 *
 * @package DigitalMalayaliHeaderFooter
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete options and meta for the current site.
 */
function dmhf_uninstall_site() {
	delete_option( 'dmhf_settings' );
	$keys = array( '_dmhf_hide_header', '_dmhf_hide_footer', '_dmhf_transparent', '_dmhf_header_style', '_dmhf_footer_style', '_dmhf_menu', '_dmhf_mega_cols' );
	foreach ( $keys as $key ) {
		delete_post_meta_by_key( $key );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $dmhf_site_id ) {
		switch_to_blog( $dmhf_site_id );
		dmhf_uninstall_site();
		restore_current_blog();
	}
} else {
	dmhf_uninstall_site();
}
