<?php
defined( 'ABSPATH' ) || exit;

/**
 * Settings schema, defaults and sanitization.
 *
 * @package DigitalMalayaliHeaderFooter
 */
class DMHF_Settings {

	const OPTION = 'dmhf_settings';

	private static $cache = null;

	public static function header_styles() {
		return array(
			'classic'     => array( __( 'Classic', 'digital-malayali-header-footer' ), __( 'Logo left, menu and button right', 'digital-malayali-header-footer' ) ),
			'centered'    => array( __( 'Centered', 'digital-malayali-header-footer' ), __( 'Logo centered, menu row below', 'digital-malayali-header-footer' ) ),
			'split'       => array( __( 'Split', 'digital-malayali-header-footer' ), __( 'Menu – Logo – Menu', 'digital-malayali-header-footer' ) ),
			'transparent' => array( __( 'Transparent', 'digital-malayali-header-footer' ), __( 'Over the hero, solid on scroll', 'digital-malayali-header-footer' ) ),
			'topbar'      => array( __( 'Top Bar + Header', 'digital-malayali-header-footer' ), __( 'Contact strip above the header', 'digital-malayali-header-footer' ) ),
			'floating'    => array( __( 'Floating Glass', 'digital-malayali-header-footer' ), __( 'Rounded floating card, blur', 'digital-malayali-header-footer' ) ),
		);
	}

	public static function footer_styles() {
		return array(
			'columns'  => array( __( 'Columns', 'digital-malayali-header-footer' ), __( 'Brand + link, contact, hours columns', 'digital-malayali-header-footer' ) ),
			'cta'      => array( __( 'CTA + Columns', 'digital-malayali-header-footer' ), __( 'Big call-to-action band on top', 'digital-malayali-header-footer' ) ),
			'centered' => array( __( 'Centered', 'digital-malayali-header-footer' ), __( 'Logo, menu, social, centered', 'digital-malayali-header-footer' ) ),
			'simple'   => array( __( 'Simple Row', 'digital-malayali-header-footer' ), __( 'One clean row + copyright', 'digital-malayali-header-footer' ) ),
			'minimal'  => array( __( 'Minimal', 'digital-malayali-header-footer' ), __( 'Copyright line with links only', 'digital-malayali-header-footer' ) ),
		);
	}

	/**
	 * key => array( default, type, [options] )
	 */
	public static function schema() {
		$rule_opts = array_merge( array( '' ), array_keys( self::header_styles() ) );
		return array(
			// General.
			'enable_header'         => array( 1, 'bool' ),
			'enable_footer'         => array( 1, 'bool' ),
			'hide_theme_header'     => array( 1, 'bool' ),
			'hide_theme_footer'     => array( 1, 'bool' ),
			'header_selectors'      => array( '#masthead, #site-header, .site-header, header.wp-block-template-part, .elementor-location-header', 'selectors' ),
			'footer_selectors'      => array( '#colophon, #site-footer, .site-footer, footer.wp-block-template-part, .elementor-location-footer', 'selectors' ),
			'container'             => array( 1240, 'int', array( 900, 2000 ) ),
			'font'                  => array( 'system', 'select', array( 'system', 'inherit' ) ),

			// Header.
			'header_style'          => array( 'classic', 'select', array_keys( self::header_styles() ) ),
			'logo_id'               => array( 0, 'int', array( 0, PHP_INT_MAX ) ),
			'logo_mobile_id'        => array( 0, 'int', array( 0, PHP_INT_MAX ) ),
			'logo_light_id'         => array( 0, 'int', array( 0, PHP_INT_MAX ) ),
			'logo_width'            => array( 150, 'int', array( 40, 400 ) ),
			'logo_width_mobile'     => array( 120, 'int', array( 40, 300 ) ),
			'header_height'         => array( 76, 'int', array( 50, 160 ) ),
			'header_height_mobile'  => array( 62, 'int', array( 48, 120 ) ),
			'nav_align'             => array( 'right', 'select', array( 'left', 'center', 'right' ) ),
			'header_bg'             => array( '#ffffff', 'color' ),
			'header_text'           => array( '#111827', 'color' ),
			'accent'                => array( '#2563eb', 'color' ),
			'dropdown_bg'           => array( '#ffffff', 'color' ),
			'header_border'         => array( 1, 'bool' ),
			'blur'                  => array( 1, 'bool' ),
			'sticky'                => array( 1, 'bool' ),
			'hide_on_scroll'        => array( 0, 'bool' ),
			'shrink'                => array( 1, 'bool' ),
			'transparent_text'      => array( '#ffffff', 'color' ),
			'transparent_home_only' => array( 1, 'bool' ),
			'show_search'           => array( 1, 'bool' ),
			'search_products'       => array( 0, 'bool' ),
			'show_cart'             => array( 0, 'bool' ),
			'show_cta'              => array( 1, 'bool' ),
			'cta_text'              => array( 'Contact Us', 'text' ),
			'cta_url'               => array( '', 'url' ),
			'cta_new_tab'           => array( 0, 'bool' ),
			'show_topbar'           => array( 0, 'bool' ),
			'topbar_text'           => array( '', 'html' ),
			'topbar_bg'             => array( '#111827', 'color' ),
			'topbar_color'          => array( '#f9fafb', 'color' ),

			// Mobile.
			'breakpoint'            => array( 1024, 'int', array( 600, 1400 ) ),
			'mobile_menu'           => array( 'drawer-right', 'select', array( 'drawer-right', 'drawer-left', 'fullscreen' ) ),
			'mobile_call_icon'      => array( 1, 'bool' ),
			'mobile_cta'            => array( 1, 'bool' ),
			'drawer_contact'        => array( 1, 'bool' ),
			'drawer_social'         => array( 1, 'bool' ),
			'bottom_bar'            => array( 1, 'bool' ),
			'bb_home'               => array( 1, 'bool' ),
			'bb_call'               => array( 1, 'bool' ),
			'bb_whatsapp'           => array( 1, 'bool' ),
			'bb_map'                => array( 1, 'bool' ),
			'bb_menu'               => array( 1, 'bool' ),

			// Contact & social.
			'phone'                 => array( '', 'text' ),
			'whatsapp'              => array( '', 'text' ),
			'whatsapp_msg'          => array( '', 'text' ),
			'email'                 => array( '', 'email' ),
			'address'               => array( '', 'textarea' ),
			'map_url'               => array( '', 'url' ),
			'hours'                 => array( '', 'textarea' ),
			'facebook'              => array( '', 'url' ),
			'instagram'             => array( '', 'url' ),
			'youtube'               => array( '', 'url' ),
			'x'                     => array( '', 'url' ),
			'linkedin'              => array( '', 'url' ),

			// Footer.
			'footer_style'          => array( 'columns', 'select', array_keys( self::footer_styles() ) ),
			'footer_logo_id'        => array( 0, 'int', array( 0, PHP_INT_MAX ) ),
			'footer_about'          => array( '', 'textarea' ),
			'footer_columns'        => array( 3, 'int', array( 1, 3 ) ),
			'f_col1_title'          => array( 'Quick Links', 'text' ),
			'f_col2_title'          => array( 'Contact Us', 'text' ),
			'f_col3_title'          => array( 'Working Hours', 'text' ),
			'footer_bg'             => array( '#f6f7f9', 'color' ),
			'footer_text'           => array( '#111827', 'color' ),
			'footer_link'           => array( '#6b7280', 'color' ),
			'footer_cta_title'      => array( 'Ready to get started?', 'text' ),
			'footer_cta_text'       => array( 'Get in touch with us today.', 'text' ),
			'footer_cta_btn'        => array( 'Contact Us', 'text' ),
			'footer_cta_url'        => array( '', 'url' ),
			'footer_social'         => array( 1, 'bool' ),
			'footer_accordion'      => array( 1, 'bool' ),
			'copyright'             => array( '© {year} {site}. All rights reserved.', 'html' ),
			'back_to_top'           => array( 1, 'bool' ),

			// Tracking.
			'track_clicks'          => array( 1, 'bool' ),
			'track_sitewide'        => array( 0, 'bool' ),

			// Header per page type ('' = use the global header design).
			'rule_post_h'           => array( '', 'select', $rule_opts ),
			'rule_archive_h'        => array( '', 'select', $rule_opts ),
			'rule_search_h'         => array( '', 'select', $rule_opts ),
			'rule_404_h'            => array( '', 'select', $rule_opts ),
			'rule_shop_h'           => array( '', 'select', $rule_opts ),

			// Code.
			'code_head'             => array( '', 'code' ),
			'code_body'             => array( '', 'code' ),
			'code_footer'           => array( '', 'code' ),
		);
	}

	public static function defaults() {
		$out = array();
		foreach ( self::schema() as $k => $def ) {
			$out[ $k ] = $def[0];
		}
		return $out;
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Sanitize a full or partial settings array. Missing keys keep their stored value.
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$old   = self::all();
		$out   = array();

		foreach ( self::schema() as $k => $def ) {
			if ( ! array_key_exists( $k, $input ) ) {
				$out[ $k ] = $old[ $k ];
				continue;
			}
			$v = $input[ $k ];
			switch ( $def[1] ) {
				case 'bool':
					$out[ $k ] = empty( $v ) ? 0 : 1;
					break;
				case 'int':
					$v         = (int) $v;
					$out[ $k ] = max( $def[2][0], min( $def[2][1], $v ) );
					break;
				case 'select':
					$out[ $k ] = in_array( $v, $def[2], true ) ? $v : $def[0];
					break;
				case 'color':
					$c         = sanitize_hex_color( $v );
					$out[ $k ] = $c ? $c : $def[0];
					break;
				case 'url':
					$out[ $k ] = esc_url_raw( trim( (string) $v ) );
					break;
				case 'email':
					$out[ $k ] = sanitize_email( $v );
					break;
				case 'textarea':
					$out[ $k ] = sanitize_textarea_field( $v );
					break;
				case 'html':
					$out[ $k ] = wp_kses( (string) $v, array(
						'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
						'strong' => array(),
						'b'      => array(),
						'em'     => array(),
						'span'   => array( 'class' => true ),
						'br'     => array(),
					) );
					break;
				case 'selectors':
					$out[ $k ] = trim( preg_replace( '/[{}<>;@\\\\]/', '', sanitize_text_field( $v ) ) );
					break;
				case 'code':
					// Raw HTML/JS is only accepted from users allowed to post unfiltered HTML.
					$out[ $k ] = current_user_can( 'unfiltered_html' ) ? (string) $v : $old[ $k ];
					break;
				default:
					$out[ $k ] = sanitize_text_field( $v );
			}
		}

		self::flush();
		return $out;
	}
}
