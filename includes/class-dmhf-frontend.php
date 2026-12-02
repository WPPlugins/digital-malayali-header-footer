<?php
/**
 * Front-end rendering.
 *
 * @package DigitalMalayaliHeaderFooter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end rendering.
 */
class DMHF_Frontend {

	private static $s            = array();
	private static $show_header  = false;
	private static $show_footer  = false;
	private static $transparent  = false;
	private static $header_done  = false;
	private static $menu_override = 0;

	public static function init() {
		add_action( 'wp', array( __CLASS__, 'setup' ) );

		// Code injection runs on every front-end page.
		add_action( 'wp_head', array( __CLASS__, 'code_head' ), 1 );
		add_action( 'wp_body_open', array( __CLASS__, 'code_body' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'code_footer' ), 99 );

		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'cart_fragment' ) );
	}

	/* ---------------------------------------------------------------------
	 * Setup
	 * ------------------------------------------------------------------- */

	/**
	 * Decide what to show on the current request.
	 */
	public static function setup() {
		if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() ) {
			return;
		}

		self::$s = DMHF_Settings::all();
		$s       = &self::$s;
		$hstyles = DMHF_Settings::header_styles();
		$fstyles = DMHF_Settings::footer_styles();
		$id      = is_singular() ? get_queried_object_id() : 0;

		// Header design by page type.
		$rule = '';
		if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() ) ) {
			$rule = $s['rule_shop_h'];
		} elseif ( is_404() ) {
			$rule = $s['rule_404_h'];
		} elseif ( is_search() ) {
			$rule = $s['rule_search_h'];
		} elseif ( is_archive() || is_home() ) {
			$rule = $s['rule_archive_h'];
		} elseif ( is_singular( 'post' ) ) {
			$rule = $s['rule_post_h'];
		}
		if ( $rule && isset( $hstyles[ $rule ] ) ) {
			$s['header_style'] = $rule;
		}

		// Per-page overrides from the editor box.
		if ( $id ) {
			$ph = (string) get_post_meta( $id, '_dmhf_header_style', true );
			$pf = (string) get_post_meta( $id, '_dmhf_footer_style', true );
			if ( $ph && isset( $hstyles[ $ph ] ) ) {
				$s['header_style'] = $ph;
			}
			if ( $pf && isset( $fstyles[ $pf ] ) ) {
				$s['footer_style'] = $pf;
			}
			self::$menu_override = (int) get_post_meta( $id, '_dmhf_menu', true );
		}

		// Admin-only style preview: ?dmhf_hs=split&dmhf_fs=cta.
		if ( current_user_can( 'manage_options' ) ) {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only preview for admins.
			$qh = isset( $_GET['dmhf_hs'] ) ? sanitize_key( wp_unslash( $_GET['dmhf_hs'] ) ) : '';
			$qf = isset( $_GET['dmhf_fs'] ) ? sanitize_key( wp_unslash( $_GET['dmhf_fs'] ) ) : '';
			// phpcs:enable
			if ( $qh && isset( $hstyles[ $qh ] ) ) {
				$s['header_style']  = $qh;
				$s['enable_header'] = 1;
			}
			if ( $qf && isset( $fstyles[ $qf ] ) ) {
				$s['footer_style']  = $qf;
				$s['enable_footer'] = 1;
			}
		}

		self::$show_header = $s['enable_header'] && ! ( $id && get_post_meta( $id, '_dmhf_hide_header', true ) );
		self::$show_footer = $s['enable_footer'] && ! ( $id && get_post_meta( $id, '_dmhf_hide_footer', true ) );

		self::$transparent = ( 'transparent' === $s['header_style'] && ( ! $s['transparent_home_only'] || is_front_page() || ( $id && get_post_meta( $id, '_dmhf_header_style', true ) ) ) )
			|| ( $id && get_post_meta( $id, '_dmhf_transparent', true ) );

		self::$show_header = (bool) apply_filters( 'dmhf_show_header', self::$show_header );
		self::$show_footer = (bool) apply_filters( 'dmhf_show_footer', self::$show_footer );

		if ( ! self::$show_header && ! self::$show_footer ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );

		if ( self::$show_header ) {
			add_action( 'wp_body_open', array( __CLASS__, 'render_header' ), 5 );
			add_action( 'wp_footer', array( __CLASS__, 'render_header_fallback' ), 1 );
			add_action( 'wp_footer', array( __CLASS__, 'render_overlays' ), 4 );
		}
		if ( self::$show_footer ) {
			add_action( 'wp_footer', array( __CLASS__, 'render_footer' ), 2 );
		}

		// Hello Elementor theme: switch off its own header/footer entirely.
		if ( self::$show_header && self::$show_footer && $s['hide_theme_header'] && $s['hide_theme_footer'] ) {
			add_filter( 'hello_elementor_header_footer', '__return_false' );
		}
	}

	/**
	 * Body classes.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		$classes[] = 'dmhf-active';
		if ( self::$show_header && self::$s['bottom_bar'] ) {
			$classes[] = 'dmhf-has-bottombar';
		}
		if ( self::$transparent && self::$show_header ) {
			$classes[] = 'dmhf-transparent-header';
		}
		return $classes;
	}

	/**
	 * Styles and script.
	 */
	public static function assets() {
		$s = self::$s;
		wp_enqueue_style( 'digital-malayali-header-footer', DMHF_URL . 'assets/css/frontend.css', array(), DMHF_VERSION );
		wp_add_inline_style( 'digital-malayali-header-footer', self::inline_css() );

		wp_enqueue_script(
			'digital-malayali-header-footer',
			DMHF_URL . 'assets/js/frontend.js',
			array(),
			DMHF_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'digital-malayali-header-footer',
			'dmhfCfg',
			array(
				'bp'       => (int) $s['breakpoint'],
				'chev'     => DMHF_Icons::get( 'chevron', 18 ),
				'toggle'   => __( 'Toggle submenu', 'digital-malayali-header-footer' ),
				'track'    => (int) $s['track_clicks'],
				'sitewide' => (int) $s['track_sitewide'],
			)
		);
	}

	private static function inline_css() {
		$s    = self::$s;
		$bp   = (int) $s['breakpoint'];
		$font = 'system' === $s['font']
			? '-apple-system,BlinkMacSystemFont,"SF Pro Text","Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif'
			: 'inherit';

		$css  = ':root{';
		$css .= '--dmhf-font:' . $font . ';';
		$css .= '--dmhf-container:' . (int) $s['container'] . 'px;';
		$css .= '--dmhf-bg:' . $s['header_bg'] . ';';
		$css .= '--dmhf-text:' . $s['header_text'] . ';';
		$css .= '--dmhf-accent:' . $s['accent'] . ';';
		$css .= '--dmhf-dd-bg:' . $s['dropdown_bg'] . ';';
		$css .= '--dmhf-tt:' . $s['transparent_text'] . ';';
		$css .= '--dmhf-h:' . (int) $s['header_height'] . 'px;';
		$css .= '--dmhf-hm:' . (int) $s['header_height_mobile'] . 'px;';
		$css .= '--dmhf-logo-w:' . (int) $s['logo_width'] . 'px;';
		$css .= '--dmhf-logo-wm:' . (int) $s['logo_width_mobile'] . 'px;';
		$css .= '--dmhf-tb-bg:' . $s['topbar_bg'] . ';';
		$css .= '--dmhf-tb-c:' . $s['topbar_color'] . ';';
		$css .= '--dmhf-f-bg:' . $s['footer_bg'] . ';';
		$css .= '--dmhf-f-text:' . $s['footer_text'] . ';';
		$css .= '--dmhf-f-link:' . $s['footer_link'] . ';';
		$css .= '}';

		// Hide theme / Elementor header + footer.
		if ( self::$show_header && $s['hide_theme_header'] && $s['header_selectors'] ) {
			$css .= self::not_ours( $s['header_selectors'] ) . '{display:none!important}';
		}
		if ( self::$show_footer && $s['hide_theme_footer'] && $s['footer_selectors'] ) {
			$css .= self::not_ours( $s['footer_selectors'] ) . '{display:none!important}';
		}

		// Mobile layout (breakpoint is a setting, so these rules are generated).
		$css .= '@media (max-width:' . $bp . 'px){'
			. '.dmhf-desktop-only{display:none!important}'
			. '.dmhf-icon-btn.dmhf-mobile-only{display:inline-flex}'
			. '.dmhf-bar{height:var(--dmhf-hm);gap:6px}'
			. '.has-shrink.is-scrolled .dmhf-bar{height:calc(var(--dmhf-hm) * .9)}'
			. '.dmhf-hs-centered .dmhf-bar,.dmhf-hs-split .dmhf-bar{display:flex}'
			. '.dmhf-actions{margin-left:auto;gap:2px}'
			. '.dmhf-brand img{width:var(--dmhf-logo-wm);max-height:calc(var(--dmhf-hm) - 14px)}'
			. '.has-mobile-logo .dmhf-logo-mobile{display:block}.has-mobile-logo .dmhf-logo-main{display:none}'
			. '.dmhf-header .dmhf-container{padding:0 8px 0 16px}'
			. '.dmhf-hs-floating{padding:8px 8px 0}'
			. '.dmhf-hs-floating .dmhf-header{border-radius:16px}'
			. '.dmhf-topbar .dmhf-tb-hide-m{display:none}'
			. '.dmhf-topbar .dmhf-container{justify-content:center;min-height:34px;text-align:center;font-size:12.5px}'
			. '.dmhf-icon-btn{width:44px;height:44px}'
			. 'body.dmhf-has-bottombar{padding-bottom:calc(66px + env(safe-area-inset-bottom))}'
			. '.dmhf-bottombar{display:flex}'
			. 'body.dmhf-has-bottombar .dmhf-backtotop{bottom:calc(80px + env(safe-area-inset-bottom))}'
			. '}'
			. '@media (min-width:' . ( $bp + 1 ) . 'px){.dmhf-drawer{display:none}}';

		return $css;
	}

	/**
	 * Make sure the "hide theme header" selectors never hit our own markup.
	 */
	private static function not_ours( $selectors ) {
		$parts = array_filter( array_map( 'trim', explode( ',', $selectors ) ) );
		foreach ( $parts as &$p ) {
			$p .= ':not([class*="dmhf-"])';
		}
		return implode( ',', $parts );
	}

	/* ---------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------- */

	private static function tel( $n ) {
		return preg_replace( '/[^0-9+]/', '', (string) $n );
	}

	private static function wa_url() {
		$n = preg_replace( '/[^0-9]/', '', (string) self::$s['whatsapp'] );
		if ( ! $n ) {
			return '';
		}
		$url = 'https://wa.me/' . $n;
		if ( self::$s['whatsapp_msg'] ) {
			$url .= '?text=' . rawurlencode( self::$s['whatsapp_msg'] );
		}
		return $url;
	}

	private static function img( $id, $class, $width ) {
		return wp_get_attachment_image( $id, 'full', false, array(
			'class'         => $class,
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'decoding'      => 'async',
			'alt'           => get_bloginfo( 'name' ),
		) );
	}

	private static function logo( $context = 'header' ) {
		$s       = self::$s;
		$name    = get_bloginfo( 'name' );
		$main_id = (int) $s['logo_id'];
		if ( ! $main_id ) {
			$main_id = (int) get_theme_mod( 'custom_logo' );
		}
		if ( 'footer' === $context && $s['footer_logo_id'] ) {
			$main_id = (int) $s['footer_logo_id'];
		}

		$classes = array( 'dmhf-brand' );
		$inner   = '';

		if ( $main_id ) {
			$inner .= self::img( $main_id, 'dmhf-logo-main', $s['logo_width'] );
		} else {
			$inner .= '<span class="dmhf-site-title">' . esc_html( $name ) . '</span>';
		}

		if ( 'header' === $context ) {
			if ( $s['logo_mobile_id'] ) {
				$inner    .= self::img( (int) $s['logo_mobile_id'], 'dmhf-logo-mobile', $s['logo_width_mobile'] );
				$classes[] = 'has-mobile-logo';
			}
			if ( self::$transparent && $s['logo_light_id'] ) {
				$inner    .= self::img( (int) $s['logo_light_id'], 'dmhf-logo-light', $s['logo_width'] );
				$classes[] = 'has-light';
			}
		}

		$label = ( 'header' === $context ) ? ' aria-label="' . esc_attr( $name ) . ' – ' . esc_attr__( 'Home', 'digital-malayali-header-footer' ) . '"' : '';
		return '<a class="' . esc_attr( implode( ' ', $classes ) ) . '" href="' . esc_url( home_url( '/' ) ) . '" rel="home"' . $label . '>' . $inner . '</a>';
	}

	private static function menu( $location, $fallback = '', $depth = 3, $pages_fallback = true ) {
		if ( self::$menu_override && in_array( $location, array( 'dmhf_primary', 'dmhf_mobile' ), true ) && wp_get_nav_menu_object( self::$menu_override ) ) {
			return wp_nav_menu(
				array(
					'menu'           => self::$menu_override,
					'theme_location' => 'dmhf_primary',
					'container'      => false,
					'menu_class'     => 'dmhf-menu',
					'depth'          => $depth,
					'echo'           => false,
					'fallback_cb'    => false,
				)
			);
		}
		$use = '';
		if ( has_nav_menu( $location ) ) {
			$use = $location;
		} elseif ( $fallback && has_nav_menu( $fallback ) ) {
			$use = $fallback;
		}
		if ( $use ) {
			return wp_nav_menu( array(
				'theme_location' => $use,
				'container'      => false,
				'menu_class'     => 'dmhf-menu',
				'menu_id'        => '',
				'depth'          => $depth,
				'echo'           => false,
				'fallback_cb'    => false,
			) );
		}
		if ( ! $pages_fallback ) {
			return '';
		}
		$pages = wp_list_pages( array(
			'depth'       => 1,
			'title_li'    => '',
			'echo'        => 0,
			'number'      => 6,
			'sort_column' => 'menu_order,post_title',
		) );
		if ( $pages ) {
			return '<ul class="dmhf-menu">' . $pages . '</ul>';
		}
		if ( current_user_can( 'edit_theme_options' ) ) {
			return '<ul class="dmhf-menu"><li><a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">' . esc_html__( 'Assign a menu', 'digital-malayali-header-footer' ) . '</a></li></ul>';
		}
		return '';
	}

	private static $split_half = 0;

	/**
	 * Primary menu, only first (1) or second (2) half of the top-level items.
	 */
	private static function split_nav( $half ) {
		$cls = 1 === $half ? 'dmhf-nav-left' : 'dmhf-nav-right';
		if ( ! has_nav_menu( 'dmhf_primary' ) ) {
			return 1 === $half ? self::nav( 'dmhf_primary', $cls ) : '';
		}
		self::$split_half = $half;
		add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'filter_half' ), 10, 2 );
		$html = self::nav( 'dmhf_primary', $cls );
		remove_filter( 'wp_nav_menu_objects', array( __CLASS__, 'filter_half' ), 10 );
		return $html;
	}

	public static function filter_half( $items, $args ) {
		$top = array();
		foreach ( $items as $it ) {
			if ( ! $it->menu_item_parent ) {
				$top[] = (int) $it->ID;
			}
		}
		$cut  = (int) ceil( count( $top ) / 2 );
		$keep = 1 === self::$split_half ? array_slice( $top, 0, $cut ) : array_slice( $top, $cut );
		$keep = array_flip( $keep );
		$byid = array();
		foreach ( $items as $it ) {
			$byid[ (int) $it->ID ] = $it;
		}
		$out = array();
		foreach ( $items as $it ) {
			$root = $it;
			while ( $root->menu_item_parent && isset( $byid[ (int) $root->menu_item_parent ] ) ) {
				$root = $byid[ (int) $root->menu_item_parent ];
			}
			if ( isset( $keep[ (int) $root->ID ] ) ) {
				$out[] = $it;
			}
		}
		return $out;
	}

	private static function nav( $location, $class = '', $fallback = '' ) {
		$m = self::menu( $location, $fallback );
		if ( ! $m ) {
			return '';
		}
		return '<nav class="dmhf-nav dmhf-desktop-only ' . esc_attr( $class ) . '" aria-label="' . esc_attr__( 'Main menu', 'digital-malayali-header-footer' ) . '">' . $m . '</nav>';
	}

	private static function socials( $class = 'dmhf-social' ) {
		$nets = array(
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'youtube'   => 'YouTube',
			'x'         => 'X',
			'linkedin'  => 'LinkedIn',
		);
		$out = '';
		foreach ( $nets as $k => $label ) {
			if ( ! empty( self::$s[ $k ] ) ) {
				$out .= '<a href="' . esc_url( self::$s[ $k ] ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $label ) . '">' . DMHF_Icons::get( $k, 18 ) . '</a>';
			}
		}
		return $out ? '<div class="' . esc_attr( $class ) . '">' . $out . '</div>' : '';
	}

	private static function has_socials() {
		foreach ( array( 'facebook', 'instagram', 'youtube', 'x', 'linkedin' ) as $k ) {
			if ( ! empty( self::$s[ $k ] ) ) {
				return true;
			}
		}
		return false;
	}

	private static function has_cart() {
		return self::$s['show_cart'] && class_exists( 'WooCommerce' ) && function_exists( 'wc_get_cart_url' );
	}

	private static function cart_count_html() {
		$count = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
		return '<span class="dmhf-cart-count' . ( $count ? '' : ' is-empty' ) . '">' . $count . '</span>';
	}

	public static function cart_fragment( $fragments ) {
		$fragments['span.dmhf-cart-count'] = self::cart_count_html();
		return $fragments;
	}

	private static function search_button( $class = '' ) {
		return '<button type="button" class="dmhf-icon-btn dmhf-search-btn ' . esc_attr( $class ) . '" data-dmhf-toggle="search" aria-controls="dmhf-search" aria-expanded="false" aria-label="' . esc_attr__( 'Search', 'digital-malayali-header-footer' ) . '">' . DMHF_Icons::get( 'search' ) . '</button>';
	}

	private static function cta( $class = '' ) {
		$s = self::$s;
		if ( ! $s['show_cta'] || ! $s['cta_text'] ) {
			return '';
		}
		$url = $s['cta_url'] ? $s['cta_url'] : ( $s['phone'] ? 'tel:' . self::tel( $s['phone'] ) : '' );
		if ( ! $url ) {
			return '';
		}
		$target = $s['cta_new_tab'] ? ' target="_blank" rel="noopener"' : '';
		return '<a class="dmhf-btn ' . esc_attr( $class ) . '" href="' . esc_url( $url, array( 'http', 'https', 'tel', 'mailto' ) ) . '"' . $target . '>' . esc_html( $s['cta_text'] ) . '</a>';
	}

	/**
	 * @param string $search 'all' | 'mobile' | 'none'
	 */
	private static function actions( $search = 'all' ) {
		$s = self::$s;
		$o = '<div class="dmhf-actions">';
		if ( $s['show_search'] && 'none' !== $search ) {
			$o .= self::search_button( 'mobile' === $search ? 'dmhf-mobile-only' : '' );
		}
		if ( self::has_cart() ) {
			$o .= '<a class="dmhf-icon-btn dmhf-cart" href="' . esc_url( wc_get_cart_url() ) . '" aria-label="' . esc_attr__( 'Cart', 'digital-malayali-header-footer' ) . '">' . DMHF_Icons::get( 'bag' ) . self::cart_count_html() . '</a>';
		}
		if ( $s['mobile_call_icon'] && $s['phone'] ) {
			$o .= '<a class="dmhf-icon-btn dmhf-mobile-only dmhf-call" href="tel:' . esc_attr( self::tel( $s['phone'] ) ) . '" aria-label="' . esc_attr__( 'Call us', 'digital-malayali-header-footer' ) . '">' . DMHF_Icons::get( 'phone' ) . '</a>';
		}
		$o .= self::cta( 'dmhf-desktop-only' );
		$o .= '<button type="button" class="dmhf-icon-btn dmhf-burger dmhf-mobile-only" data-dmhf-toggle="drawer" aria-controls="dmhf-drawer" aria-expanded="false" aria-label="' . esc_attr__( 'Open menu', 'digital-malayali-header-footer' ) . '">' . DMHF_Icons::get( 'menu', 24 ) . '</button>';
		$o .= '</div>';
		return $o;
	}

	private static function topbar() {
		$s = self::$s;
		$o = '<div class="dmhf-topbar"><div class="dmhf-container">';
		$o .= '<div class="dmhf-tb-left">';
		if ( $s['topbar_text'] ) {
			$o .= '<span class="dmhf-tb-text">' . wp_kses_post( $s['topbar_text'] ) . '</span>';
		}
		$o .= '</div><div class="dmhf-tb-right">';
		if ( $s['phone'] ) {
			$o .= '<a class="' . ( $s['topbar_text'] ? 'dmhf-tb-hide-m' : '' ) . '" href="tel:' . esc_attr( self::tel( $s['phone'] ) ) . '">' . DMHF_Icons::get( 'phone', 15 ) . esc_html( $s['phone'] ) . '</a>';
		}
		if ( $s['email'] ) {
			$o .= '<a class="dmhf-tb-hide-m" href="mailto:' . esc_attr( antispambot( $s['email'] ) ) . '">' . DMHF_Icons::get( 'mail', 15 ) . esc_html( antispambot( $s['email'] ) ) . '</a>';
		}
		$o .= self::socials( 'dmhf-social dmhf-social-sm dmhf-tb-hide-m' );
		$o .= '</div></div></div>';
		return $o;
	}

	/* ---------------------------------------------------------------------
	 * Header
	 * ------------------------------------------------------------------- */

	private static function header_markup() {
		$s     = self::$s;
		$style = $s['header_style'];
		if ( 'transparent' === $style && ! self::$transparent ) {
			$style = 'classic';
		}

		$wrap = array( 'dmhf-header-wrap', 'dmhf-hs-' . $style, 'dmhf-align-' . $s['nav_align'] );
		if ( $s['sticky'] ) {
			$wrap[] = 'is-sticky';
			if ( $s['hide_on_scroll'] ) {
				$wrap[] = 'has-hide';
			}
		}
		if ( self::$transparent ) {
			$wrap[] = 'is-transparent';
		}
		if ( $s['shrink'] && $s['sticky'] ) {
			$wrap[] = 'has-shrink';
		}
		if ( $s['blur'] ) {
			$wrap[] = 'has-blur';
		}
		if ( $s['header_border'] ) {
			$wrap[] = 'has-border';
		}

		$o  = '<a class="dmhf-skip" href="#content">' . esc_html__( 'Skip to content', 'digital-malayali-header-footer' ) . '</a>';
		$o .= '<div id="dmhf-header-wrap" class="' . esc_attr( implode( ' ', $wrap ) ) . '">';

		if ( 'topbar' === $style || $s['show_topbar'] ) {
			$o .= self::topbar();
		}

		$bar   = '';
		$after = '';

		switch ( $style ) {
			case 'centered':
				$bar .= '<div class="dmhf-left dmhf-desktop-only">' . ( $s['show_search'] ? self::search_button() : '' );
				if ( $s['phone'] ) {
					$bar .= '<a class="dmhf-phone-link" href="tel:' . esc_attr( self::tel( $s['phone'] ) ) . '">' . DMHF_Icons::get( 'phone', 18 ) . '<span>' . esc_html( $s['phone'] ) . '</span></a>';
				}
				$bar  .= '</div>';
				$bar  .= self::logo();
				$bar  .= self::actions( 'mobile' );
				$after = '<div class="dmhf-row2 dmhf-desktop-only"><div class="dmhf-container">' . self::nav( 'dmhf_primary', 'dmhf-nav-center' ) . '</div></div>';
				break;

			case 'split':
				if ( has_nav_menu( 'dmhf_secondary' ) ) {
					$left  = self::nav( 'dmhf_primary', 'dmhf-nav-left' );
					$right = self::nav( 'dmhf_secondary', 'dmhf-nav-right' );
				} else {
					// No secondary menu: split the primary menu in two halves automatically.
					$left  = self::split_nav( 1 );
					$right = self::split_nav( 2 );
				}
				$bar .= $left;
				$bar .= self::logo();
				$bar .= '<div class="dmhf-right">' . $right . self::actions() . '</div>';
				break;

			default: // classic, transparent, topbar, floating.
				$bar .= self::logo();
				$bar .= self::nav( 'dmhf_primary' );
				$bar .= self::actions();
		}

		$o .= '<header class="dmhf-header" role="banner"><div class="dmhf-container dmhf-bar">' . $bar . '</div>' . $after . '</header></div>';

		if ( $s['sticky'] && ! self::$transparent ) {
			$o .= '<div class="dmhf-spacer" aria-hidden="true"></div>';
		}

		return $o;
	}

	public static function render_header() {
		if ( self::$header_done ) {
			return;
		}
		self::$header_done = true;
		DMHF_Kses::out( self::header_markup() );
	}

	/**
	 * Old themes without wp_body_open(): print the header in the footer, JS moves it to the top.
	 */
	public static function render_header_fallback() {
		if ( self::$header_done ) {
			return;
		}
		self::$header_done = true;
		DMHF_Kses::out( '<div id="dmhf-fallback" hidden>' . self::header_markup() . '</div>' );
	}

	/**
	 * Drawer, search overlay, mobile bottom bar.
	 */
	public static function render_overlays() {
		$s = self::$s;

		// Drawer menu.
		$menu = self::menu( 'dmhf_mobile', 'dmhf_primary' );
		if ( 'split' === $s['header_style'] && ! has_nav_menu( 'dmhf_mobile' ) ) {
			$menu .= self::menu( 'dmhf_secondary', '', 3, false );
		}

		$o  = '<div id="dmhf-drawer" class="dmhf-drawer dmhf-drawer--' . esc_attr( $s['mobile_menu'] ) . '" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Menu', 'digital-malayali-header-footer' ) . '" aria-hidden="true" inert>';
		$o .= '<div class="dmhf-drawer__overlay" data-dmhf-close="drawer"></div>';
		$o .= '<div class="dmhf-drawer__panel">';
		$o .= '<div class="dmhf-drawer__head">' . self::logo( 'drawer' ) . '<button type="button" class="dmhf-icon-btn dmhf-drawer__close" data-dmhf-close="drawer" aria-label="' . esc_attr__( 'Close menu', 'digital-malayali-header-footer' ) . '">' . DMHF_Icons::get( 'close', 24 ) . '</button></div>';
		$o .= '<div class="dmhf-drawer__body">';

		if ( $s['show_search'] ) {
			$o .= '<div class="dmhf-drawer-search">' . self::search_form( 'dmhf-ds' ) . '</div>';
		}

		$o .= '<nav class="dmhf-drawer-nav" aria-label="' . esc_attr__( 'Mobile menu', 'digital-malayali-header-footer' ) . '">' . $menu . '</nav>';

		if ( $s['drawer_contact'] && ( $s['phone'] || $s['email'] || $s['whatsapp'] || $s['address'] ) ) {
			$o .= '<ul class="dmhf-contact-list">';
			if ( $s['phone'] ) {
				$o .= '<li><a href="tel:' . esc_attr( self::tel( $s['phone'] ) ) . '">' . DMHF_Icons::get( 'phone', 20 ) . '<span>' . esc_html( $s['phone'] ) . '</span></a></li>';
			}
			if ( self::wa_url() ) {
				$o .= '<li><a href="' . esc_url( self::wa_url() ) . '" target="_blank" rel="noopener">' . DMHF_Icons::get( 'whatsapp', 20 ) . '<span>' . esc_html__( 'Chat on WhatsApp', 'digital-malayali-header-footer' ) . '</span></a></li>';
			}
			if ( $s['email'] ) {
				$o .= '<li><a href="mailto:' . esc_attr( antispambot( $s['email'] ) ) . '">' . DMHF_Icons::get( 'mail', 20 ) . '<span>' . esc_html( antispambot( $s['email'] ) ) . '</span></a></li>';
			}
			if ( $s['address'] ) {
				$addr = nl2br( esc_html( $s['address'] ) );
				$o   .= '<li>' . ( $s['map_url'] ? '<a href="' . esc_url( $s['map_url'] ) . '" target="_blank" rel="noopener">' : '<span class="dmhf-cl-item">' ) . DMHF_Icons::get( 'pin', 20 ) . '<span>' . $addr . '</span>' . ( $s['map_url'] ? '</a>' : '</span>' ) . '</li>';
			}
			$o .= '</ul>';
		}

		$o .= '</div>'; // body

		$foot = '';
		if ( $s['mobile_cta'] ) {
			$foot .= self::cta();
		}
		if ( $s['drawer_social'] ) {
			$foot .= self::socials();
		}
		if ( $foot ) {
			$o .= '<div class="dmhf-drawer__foot">' . $foot . '</div>';
		}
		$o .= '</div></div>';

		// Search overlay.
		if ( $s['show_search'] ) {
			$o .= '<div id="dmhf-search" class="dmhf-search" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Search', 'digital-malayali-header-footer' ) . '" aria-hidden="true" inert>';
			$o .= '<button type="button" class="dmhf-icon-btn dmhf-search__close" data-dmhf-close="search" aria-label="' . esc_attr__( 'Close search', 'digital-malayali-header-footer' ) . '">' . DMHF_Icons::get( 'close', 26 ) . '</button>';
			$o .= self::search_form( 'dmhf-so', true );
			$o .= '</div>';
		}

		// Mobile bottom bar.
		if ( $s['bottom_bar'] ) {
			$items = '';
			if ( $s['bb_home'] ) {
				$items .= '<a class="dmhf-bb-item' . ( is_front_page() ? ' is-active' : '' ) . '" href="' . esc_url( home_url( '/' ) ) . '">' . DMHF_Icons::get( 'home' ) . '<span>' . esc_html__( 'Home', 'digital-malayali-header-footer' ) . '</span></a>';
			}
			if ( $s['bb_call'] && $s['phone'] ) {
				$items .= '<a class="dmhf-bb-item" href="tel:' . esc_attr( self::tel( $s['phone'] ) ) . '">' . DMHF_Icons::get( 'phone' ) . '<span>' . esc_html__( 'Call', 'digital-malayali-header-footer' ) . '</span></a>';
			}
			if ( $s['bb_whatsapp'] && self::wa_url() ) {
				$items .= '<a class="dmhf-bb-item is-wa" href="' . esc_url( self::wa_url() ) . '" target="_blank" rel="noopener">' . DMHF_Icons::get( 'whatsapp' ) . '<span>WhatsApp</span></a>';
			}
			if ( $s['bb_map'] && $s['map_url'] ) {
				$items .= '<a class="dmhf-bb-item" href="' . esc_url( $s['map_url'] ) . '" target="_blank" rel="noopener">' . DMHF_Icons::get( 'pin' ) . '<span>' . esc_html__( 'Location', 'digital-malayali-header-footer' ) . '</span></a>';
			}
			if ( $s['bb_menu'] ) {
				$items .= '<button type="button" class="dmhf-bb-item" data-dmhf-toggle="drawer" aria-controls="dmhf-drawer" aria-expanded="false">' . DMHF_Icons::get( 'menu' ) . '<span>' . esc_html__( 'Menu', 'digital-malayali-header-footer' ) . '</span></button>';
			}
			if ( $items ) {
				$o .= '<nav class="dmhf-bottombar" aria-label="' . esc_attr__( 'Quick actions', 'digital-malayali-header-footer' ) . '">' . $items . '</nav>';
			}
		}

		DMHF_Kses::out( $o );
	}

	private static function search_form( $id, $big = false ) {
		$o  = '<form role="search" method="get" class="dmhf-search-form' . ( $big ? ' is-big' : '' ) . '" action="' . esc_url( home_url( '/' ) ) . '">';
		$o .= '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html__( 'Search for:', 'digital-malayali-header-footer' ) . '</label>';
		$o .= DMHF_Icons::get( 'search', $big ? 26 : 20 );
		$o .= '<input id="' . esc_attr( $id ) . '" type="search" name="s" placeholder="' . esc_attr__( 'Search…', 'digital-malayali-header-footer' ) . '" value="' . esc_attr( get_search_query() ) . '" autocomplete="off">';
		if ( self::$s['search_products'] && class_exists( 'WooCommerce' ) ) {
			$o .= '<input type="hidden" name="post_type" value="product">';
		}
		$o .= '<button type="submit" class="dmhf-search-go" aria-label="' . esc_attr__( 'Search', 'digital-malayali-header-footer' ) . '">' . DMHF_Icons::get( 'arrow', 20 ) . '</button>';
		$o .= '</form>';
		return $o;
	}

	/* ---------------------------------------------------------------------
	 * Footer
	 * ------------------------------------------------------------------- */

	private static function footer_inline_menu( $loc ) {
		$m = self::menu( $loc, '', 1, false );
		return $m ? '<nav class="dmhf-f-inline" aria-label="' . esc_attr__( 'Footer links', 'digital-malayali-header-footer' ) . '">' . $m . '</nav>' : '';
	}

	private static function copyright() {
		$txt = str_replace(
			array( '{year}', '{site}' ),
			array( date_i18n( 'Y' ), get_bloginfo( 'name' ) ),
			self::$s['copyright']
		);
		return '<div class="dmhf-copy">' . wp_kses_post( $txt ) . '</div>';
	}

	private static function acc_col( $title, $body ) {
		$s = self::$s;
		if ( '' === trim( $body ) ) {
			return '';
		}
		$head = $s['footer_accordion']
			? '<h3 class="dmhf-f-title"><button type="button" class="dmhf-acc-btn" aria-expanded="false">' . esc_html( $title ) . DMHF_Icons::get( 'chevron', 18 ) . '</button></h3>'
			: '<h3 class="dmhf-f-title">' . esc_html( $title ) . '</h3>';
		return '<div class="dmhf-f-col"' . ( $s['footer_accordion'] ? ' data-acc' : '' ) . '>' . $head . '<div class="dmhf-f-col-body">' . $body . '</div></div>';
	}

	private static function contact_block() {
		$s = self::$s;
		$o = '';
		if ( $s['address'] ) {
			$addr = nl2br( esc_html( $s['address'] ) );
			$o   .= '<li>' . DMHF_Icons::get( 'pin', 18 ) . ( $s['map_url'] ? '<a href="' . esc_url( $s['map_url'] ) . '" target="_blank" rel="noopener">' . $addr . '</a>' : '<span>' . $addr . '</span>' ) . '</li>';
		}
		if ( $s['phone'] ) {
			$o .= '<li>' . DMHF_Icons::get( 'phone', 18 ) . '<a href="tel:' . esc_attr( self::tel( $s['phone'] ) ) . '">' . esc_html( $s['phone'] ) . '</a></li>';
		}
		if ( self::wa_url() ) {
			$o .= '<li>' . DMHF_Icons::get( 'whatsapp', 18 ) . '<a href="' . esc_url( self::wa_url() ) . '" target="_blank" rel="noopener">WhatsApp</a></li>';
		}
		if ( $s['email'] ) {
			$o .= '<li>' . DMHF_Icons::get( 'mail', 18 ) . '<a href="mailto:' . esc_attr( antispambot( $s['email'] ) ) . '">' . esc_html( antispambot( $s['email'] ) ) . '</a></li>';
		}
		return $o ? '<ul class="dmhf-f-contact">' . $o . '</ul>' : '';
	}

	private static function widget_area( $i ) {
		if ( ! is_active_sidebar( 'dmhf-footer-' . $i ) ) {
			return '';
		}
		ob_start();
		dynamic_sidebar( 'dmhf-footer-' . $i );
		return '<div class="dmhf-f-col dmhf-f-widgets">' . ob_get_clean() . '</div>';
	}

	private static function columns() {
		$s    = self::$s;
		$cols = array();

		// Brand column.
		$brand  = '<div class="dmhf-f-col dmhf-f-brand">' . self::logo( 'footer' );
		$brand .= $s['footer_about'] ? '<p class="dmhf-f-about">' . nl2br( esc_html( $s['footer_about'] ) ) . '</p>' : '';
		$brand .= $s['footer_social'] ? self::socials() : '';
		$brand .= '</div>';

		for ( $i = 1; $i <= (int) $s['footer_columns']; $i++ ) {
			$w = self::widget_area( $i );
			if ( $w ) {
				$cols[] = $w;
				continue;
			}
			if ( 1 === $i ) {
				$m = self::menu( 'dmhf_footer', '', 1 );
				$c = self::acc_col( $s['f_col1_title'], $m );
			} elseif ( 2 === $i ) {
				$c = self::acc_col( $s['f_col2_title'], self::contact_block() );
			} else {
				$c = $s['hours'] ? self::acc_col( $s['f_col3_title'], '<p class="dmhf-f-hours">' . DMHF_Icons::get( 'clock', 18 ) . '<span>' . nl2br( esc_html( $s['hours'] ) ) . '</span></p>' ) : '';
			}
			if ( $c ) {
				$cols[] = $c;
			}
		}

		$o  = '<div class="dmhf-f-main"><div class="dmhf-container"><div class="dmhf-f-grid dmhf-fcols-' . max( 1, count( $cols ) ) . '">';
		$o .= $brand . implode( '', $cols );
		$o .= '</div></div></div>';
		return $o;
	}

	private static function bottom( $menu_loc = 'dmhf_legal', $social = false ) {
		$o  = '<div class="dmhf-f-bottom"><div class="dmhf-container">';
		$o .= self::copyright();
		$o .= '<div class="dmhf-f-bottom-r">' . self::footer_inline_menu( $menu_loc ) . ( $social ? self::socials() : '' ) . '</div>';
		$o .= '</div></div>';
		return $o;
	}

	public static function render_footer() {
		$s     = self::$s;
		$style = $s['footer_style'];

		$cls = array( 'dmhf-footer', 'dmhf-fs-' . $style );
		if ( $s['footer_accordion'] ) {
			$cls[] = 'has-acc';
		}

		$o = '<footer class="' . esc_attr( implode( ' ', $cls ) ) . '" role="contentinfo">';

		switch ( $style ) {
			case 'cta':
				$url = $s['footer_cta_url'] ? $s['footer_cta_url'] : ( $s['phone'] ? 'tel:' . self::tel( $s['phone'] ) : '' );
				$o  .= '<div class="dmhf-f-cta"><div class="dmhf-container"><div class="dmhf-f-cta-inner">';
				$o  .= '<div><h2>' . esc_html( $s['footer_cta_title'] ) . '</h2>' . ( $s['footer_cta_text'] ? '<p>' . esc_html( $s['footer_cta_text'] ) . '</p>' : '' ) . '</div>';
				if ( $s['footer_cta_btn'] && $url ) {
					$o .= '<a class="dmhf-btn dmhf-btn-lg" href="' . esc_url( $url, array( 'http', 'https', 'tel', 'mailto' ) ) . '">' . esc_html( $s['footer_cta_btn'] ) . DMHF_Icons::get( 'arrow', 18 ) . '</a>';
				}
				$o .= '</div></div></div>';
				$o .= self::columns() . self::bottom();
				break;

			case 'centered':
				$o .= '<div class="dmhf-f-main"><div class="dmhf-container dmhf-f-center">';
				$o .= self::logo( 'footer' );
				$o .= $s['footer_about'] ? '<p class="dmhf-f-about">' . esc_html( $s['footer_about'] ) . '</p>' : '';
				$o .= self::footer_inline_menu( 'dmhf_footer' );
				$o .= $s['footer_social'] ? self::socials() : '';
				$o .= '</div></div>';
				$o .= self::bottom();
				break;

			case 'simple':
				$o .= '<div class="dmhf-f-main dmhf-f-simple"><div class="dmhf-container dmhf-f-simple-row">';
				$o .= self::logo( 'footer' ) . self::footer_inline_menu( 'dmhf_footer' ) . ( $s['footer_social'] ? self::socials() : '' );
				$o .= '</div></div>';
				$o .= self::bottom();
				break;

			case 'minimal':
				$o .= self::bottom( 'dmhf_footer', (bool) $s['footer_social'] );
				break;

			default: // columns.
				$o .= self::columns() . self::bottom();
		}

		$o .= '</footer>';

		if ( $s['back_to_top'] ) {
			$o .= '<button type="button" class="dmhf-backtotop" aria-label="' . esc_attr__( 'Back to top', 'digital-malayali-header-footer' ) . '">' . DMHF_Icons::get( 'arrow-up', 20 ) . '</button>';
		}

		DMHF_Kses::out( $o );
	}

	/* ---------------------------------------------------------------------
	 * Code injection
	 * ------------------------------------------------------------------- */

	public static function code_head() {
		self::print_code( 'code_head' );
	}

	public static function code_body() {
		self::print_code( 'code_body' );
	}

	public static function code_footer() {
		self::print_code( 'code_footer' );
	}

	private static function print_code( $key ) {
		if ( is_admin() ) {
			return;
		}
		$code = DMHF_Settings::get( $key );
		if ( $code && apply_filters( 'dmhf_print_code', true, $key ) ) {
			// Raw code is intentional: it can only be saved by users with the unfiltered_html capability.
			echo "\n" . $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}
