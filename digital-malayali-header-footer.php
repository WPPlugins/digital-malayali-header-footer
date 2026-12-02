<?php
/**
 * Plugin Name:       Digital Malayali Header & Footer
 * Description:       Mobile-first header and footer builder with ready-made designs, mega menu, off-canvas mobile menu, sticky header, mobile quick-action bar, click tracking and header/footer code. Works with Elementor and any theme.
 * Version:           2.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Digital Malayali
 * Author URI:        https://github.com/digitalmalayali
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       digital-malayali-header-footer
 *
 * @package DigitalMalayaliHeaderFooter
 */

defined( 'ABSPATH' ) || exit;

define( 'DMHF_VERSION', '2.0.0' );
define( 'DMHF_FILE', __FILE__ );
define( 'DMHF_DIR', plugin_dir_path( __FILE__ ) );
define( 'DMHF_URL', plugin_dir_url( __FILE__ ) );

require_once DMHF_DIR . 'includes/class-dmhf-settings.php';
require_once DMHF_DIR . 'includes/class-dmhf-kses.php';
require_once DMHF_DIR . 'includes/class-dmhf-icons.php';
require_once DMHF_DIR . 'includes/class-dmhf-mega-menu.php';
require_once DMHF_DIR . 'includes/class-dmhf-frontend.php';
if ( is_admin() ) {
	require_once DMHF_DIR . 'includes/class-dmhf-admin.php';
}

/**
 * Menu locations and footer widget areas.
 */
function dmhf_register_locations() {
	register_nav_menus(
		array(
			'dmhf_primary'   => __( 'DM Header: Primary Menu', 'digital-malayali-header-footer' ),
			'dmhf_secondary' => __( 'DM Header: Secondary Menu (Split header right side)', 'digital-malayali-header-footer' ),
			'dmhf_mobile'    => __( 'DM Header: Mobile Menu (optional)', 'digital-malayali-header-footer' ),
			'dmhf_footer'    => __( 'DM Header: Footer Menu', 'digital-malayali-header-footer' ),
			'dmhf_legal'     => __( 'DM Header: Footer Legal Menu', 'digital-malayali-header-footer' ),
		)
	);
}
add_action( 'after_setup_theme', 'dmhf_register_locations', 20 );

/**
 * Optional widget areas for the footer columns.
 */
function dmhf_register_sidebars() {
	for ( $i = 1; $i <= 3; $i++ ) {
		register_sidebar(
			array(
				/* translators: %d: footer column number. */
				'name'          => sprintf( __( 'DM Footer Column %d', 'digital-malayali-header-footer' ), $i ),
				'id'            => 'dmhf-footer-' . $i,
				'description'   => __( 'Optional. Replaces the default content of this footer column.', 'digital-malayali-header-footer' ),
				'before_widget' => '<div id="%1$s" class="dmhf-widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h3 class="dmhf-f-title">',
				'after_title'   => '</h3>',
			)
		);
	}
}
add_action( 'widgets_init', 'dmhf_register_sidebars' );

/**
 * Boot.
 */
function dmhf_boot() {
	DMHF_Mega_Menu::init();
	DMHF_Frontend::init();
	if ( is_admin() ) {
		DMHF_Admin::init();
	}
}
add_action( 'plugins_loaded', 'dmhf_boot' );

/**
 * Store defaults on first activation.
 */
function dmhf_activate() {
	if ( false === get_option( DMHF_Settings::OPTION ) ) {
		add_option( DMHF_Settings::OPTION, DMHF_Settings::defaults() );
	}
}
register_activation_hook( __FILE__, 'dmhf_activate' );
