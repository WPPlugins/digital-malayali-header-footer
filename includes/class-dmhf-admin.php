<?php
/**
 * Admin settings screen, per-page meta box, import / export.
 *
 * @package DigitalMalayaliHeaderFooter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin settings screen, per-page meta box, import / export.
 */
class DMHF_Admin {

	const SLUG = 'digital-malayali-header-footer';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_dmhf_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_dmhf_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_post_dmhf_reset', array( __CLASS__, 'reset' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'metabox' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( DMHF_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function menu() {
		add_menu_page(
			__( 'Digital Malayali Header & Footer', 'digital-malayali-header-footer' ),
			__( 'DM Header & Footer', 'digital-malayali-header-footer' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'page' ),
			'dashicons-align-wide',
			59
		);
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Settings', 'digital-malayali-header-footer' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'dmhf_group', DMHF_Settings::OPTION, array(
			'type'              => 'array',
			'sanitize_callback' => array( 'DMHF_Settings', 'sanitize' ),
			'default'           => DMHF_Settings::defaults(),
		) );
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'dmhf-admin', DMHF_URL . 'assets/css/admin.css', array(), DMHF_VERSION );
		wp_enqueue_script( 'dmhf-admin', DMHF_URL . 'assets/js/admin.js', array(), DMHF_VERSION, true );
		wp_localize_script( 'dmhf-admin', 'dmhfAdmin', array(
			'home'         => home_url( '/' ),
			'choose'       => __( 'Choose image', 'digital-malayali-header-footer' ),
			'use'          => __( 'Use this image', 'digital-malayali-header-footer' ),
			'confirmReset' => __( 'Reset all Digital Malayali Header & Footer settings to default? This cannot be undone.', 'digital-malayali-header-footer' ),
		) );
	}

	/* ---------------------------------------------------------------------
	 * Field helpers
	 * ------------------------------------------------------------------- */

	private static function name( $k ) {
		return DMHF_Settings::OPTION . '[' . $k . ']';
	}

	private static function row( $label, $control, $desc = '', $show_if = '' ) {
		echo '<div class="dmhf-row"' . ( $show_if ? ' data-show-if="' . esc_attr( $show_if ) . '"' : '' ) . '>';
		echo '<div class="dmhf-row-label"><label>' . esc_html( $label ) . '</label>';
		if ( $desc ) {
			echo '<p>' . wp_kses_post( $desc ) . '</p>';
		}
		echo '</div><div class="dmhf-row-control">';
		DMHF_Kses::out( $control );
		echo '</div></div>';
	}

	private static function toggle( $k, $label, $desc = '', $show_if = '' ) {
		$v = DMHF_Settings::get( $k );
		$c = '<label class="dmhf-switch"><input type="hidden" name="' . esc_attr( self::name( $k ) ) . '" value="0">'
			. '<input type="checkbox" name="' . esc_attr( self::name( $k ) ) . '" data-key="' . esc_attr( $k ) . '" value="1" ' . checked( 1, (int) $v, false ) . '><span></span></label>';
		self::row( $label, $c, $desc, $show_if );
	}

	private static function text( $k, $label, $desc = '', $type = 'text', $show_if = '', $placeholder = '' ) {
		$v = DMHF_Settings::get( $k );
		$c = '<input class="dmhf-input" type="' . esc_attr( $type ) . '" name="' . esc_attr( self::name( $k ) ) . '" data-key="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
		self::row( $label, $c, $desc, $show_if );
	}

	private static function number( $k, $label, $unit = 'px', $desc = '', $show_if = '' ) {
		$v   = DMHF_Settings::get( $k );
		$def = DMHF_Settings::schema()[ $k ];
		$c   = '<div class="dmhf-num"><input class="dmhf-input" type="number" min="' . (int) $def[2][0] . '" max="' . (int) min( 100000, $def[2][1] ) . '" name="' . esc_attr( self::name( $k ) ) . '" value="' . esc_attr( $v ) . '"><span>' . esc_html( $unit ) . '</span></div>';
		self::row( $label, $c, $desc, $show_if );
	}

	private static function textarea( $k, $label, $desc = '', $show_if = '', $rows = 3 ) {
		$v = DMHF_Settings::get( $k );
		$c = '<textarea class="dmhf-input" rows="' . (int) $rows . '" name="' . esc_attr( self::name( $k ) ) . '">' . esc_textarea( $v ) . '</textarea>';
		self::row( $label, $c, $desc, $show_if );
	}

	private static function color( $k, $label, $desc = '', $show_if = '' ) {
		$v = DMHF_Settings::get( $k );
		$c = '<label class="dmhf-color"><input type="color" name="' . esc_attr( self::name( $k ) ) . '" data-key="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '"><code>' . esc_html( $v ) . '</code></label>';
		self::row( $label, $c, $desc, $show_if );
	}

	private static function segmented( $k, $label, $options, $desc = '', $show_if = '' ) {
		$v = DMHF_Settings::get( $k );
		$c = '<div class="dmhf-seg">';
		foreach ( $options as $val => $text ) {
			$c .= '<label><input type="radio" name="' . esc_attr( self::name( $k ) ) . '" data-key="' . esc_attr( $k ) . '" value="' . esc_attr( $val ) . '" ' . checked( $v, $val, false ) . '><span>' . esc_html( $text ) . '</span></label>';
		}
		$c .= '</div>';
		self::row( $label, $c, $desc, $show_if );
	}

	private static function media( $k, $label, $desc = '', $show_if = '' ) {
		$id  = (int) DMHF_Settings::get( $k );
		$src = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		$c   = '<div class="dmhf-media' . ( $src ? ' has-img' : '' ) . '">'
			. '<input type="hidden" name="' . esc_attr( self::name( $k ) ) . '" value="' . esc_attr( $id ) . '">'
			. '<div class="dmhf-media-prev">' . ( $src ? '<img src="' . esc_url( $src ) . '" alt="">' : '<span class="dashicons dashicons-format-image"></span>' ) . '</div>'
			. '<div class="dmhf-media-btns"><button type="button" class="dmhf-b2 dmhf-media-pick">' . esc_html__( 'Choose', 'digital-malayali-header-footer' ) . '</button>'
			. '<button type="button" class="dmhf-b2 dmhf-b2-ghost dmhf-media-clear">' . esc_html__( 'Remove', 'digital-malayali-header-footer' ) . '</button></div></div>';
		self::row( $label, $c, $desc, $show_if );
	}

	private static function code( $k, $label, $desc, $placeholder ) {
		$can = current_user_can( 'unfiltered_html' );
		$c   = '<textarea class="dmhf-input dmhf-code" rows="8" spellcheck="false" name="' . esc_attr( self::name( $k ) ) . '" placeholder="' . esc_attr( $placeholder ) . '" ' . ( $can ? '' : 'disabled' ) . '>' . esc_textarea( DMHF_Settings::get( $k ) ) . '</textarea>';
		echo '<div class="dmhf-code-block"><div class="dmhf-code-head"><strong>' . esc_html( $label ) . '</strong><span>' . esc_html( $desc ) . '</span></div>';
		DMHF_Kses::out( $c );
		echo '</div>';
	}

	/**
	 * Header colour presets.
	 *
	 * @return array
	 */
	private static function header_presets() {
		return array(
			__( 'Light', 'digital-malayali-header-footer' ) => array( 'header_bg' => '#ffffff', 'header_text' => '#111827', 'dropdown_bg' => '#ffffff' ),
			__( 'Dark', 'digital-malayali-header-footer' )  => array( 'header_bg' => '#111827', 'header_text' => '#f9fafb', 'dropdown_bg' => '#1f2937' ),
			__( 'Soft', 'digital-malayali-header-footer' )  => array( 'header_bg' => '#f6f7f9', 'header_text' => '#111827', 'dropdown_bg' => '#ffffff' ),
			__( 'Navy', 'digital-malayali-header-footer' )  => array( 'header_bg' => '#0b1f3a', 'header_text' => '#ffffff', 'dropdown_bg' => '#ffffff' ),
		);
	}

	/**
	 * Footer colour presets.
	 *
	 * @return array
	 */
	private static function footer_presets() {
		return array(
			__( 'Light', 'digital-malayali-header-footer' ) => array( 'footer_bg' => '#f6f7f9', 'footer_text' => '#111827', 'footer_link' => '#6b7280' ),
			__( 'White', 'digital-malayali-header-footer' ) => array( 'footer_bg' => '#ffffff', 'footer_text' => '#111827', 'footer_link' => '#6b7280' ),
			__( 'Dark', 'digital-malayali-header-footer' )  => array( 'footer_bg' => '#111827', 'footer_text' => '#f9fafb', 'footer_link' => '#9ca3af' ),
			__( 'Navy', 'digital-malayali-header-footer' )  => array( 'footer_bg' => '#0b1f3a', 'footer_text' => '#ffffff', 'footer_link' => '#b8c4d6' ),
		);
	}

	/**
	 * Preset buttons.
	 *
	 * @param array $presets Label => colours.
	 */
	private static function presets( $presets ) {
		echo '<div class="dmhf-presets"><span>' . esc_html__( 'Presets', 'digital-malayali-header-footer' ) . '</span>';
		foreach ( $presets as $label => $set ) {
			$first = reset( $set );
			echo '<button type="button" class="dmhf-preset" data-set="' . esc_attr( wp_json_encode( $set ) ) . '"><i data-c="' . esc_attr( $first ) . '"></i>' . esc_html( $label ) . '</button>';
		}
		echo '</div>';
	}

	/**
	 * Select field.
	 *
	 * @param string $k       Key.
	 * @param string $label   Label.
	 * @param array  $options Value => label.
	 * @param string $desc    Help.
	 */
	private static function select( $k, $label, $options, $desc = '' ) {
		$v = DMHF_Settings::get( $k );
		$c = '<select class="dmhf-input" name="' . esc_attr( self::name( $k ) ) . '" data-key="' . esc_attr( $k ) . '">';
		foreach ( $options as $val => $text ) {
			$c .= '<option value="' . esc_attr( $val ) . '" ' . selected( $v, $val, false ) . '>' . esc_html( $text ) . '</option>';
		}
		$c .= '</select>';
		self::row( $label, $c, $desc );
	}

	/**
	 * Header style choices with a "global" option.
	 *
	 * @param string $global_label Label for the empty option.
	 * @return array
	 */
	private static function style_choices( $global_label ) {
		$out = array( '' => $global_label );
		foreach ( DMHF_Settings::header_styles() as $k => $info ) {
			$out[ $k ] = $info[0];
		}
		return $out;
	}

	private static function card_open( $title = '', $sub = '' ) {
		echo '<div class="dmhf-card">';
		if ( $title ) {
			echo '<div class="dmhf-card-head"><h3>' . esc_html( $title ) . '</h3>' . ( $sub ? '<p>' . esc_html( $sub ) . '</p>' : '' ) . '</div>';
		}
	}

	private static function card_close() {
		echo '</div>';
	}

	private static function panel_open( $id, $title, $sub ) {
		echo '<section class="dmhf-panel" data-panel="' . esc_attr( $id ) . '" id="dmhf-p-' . esc_attr( $id ) . '">';
		echo '<header class="dmhf-panel-head"><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( $sub ) . '</p></header>';
	}

	private static function header_mock( $style ) {
		$nav = '<span class="mk-nav"><i></i><i></i><i></i></span>';
		switch ( $style ) {
			case 'centered':
				return '<span class="mk-bar mk-c"><b class="mk-logo"></b></span><span class="mk-bar mk-sub">' . '<span class="mk-nav"><i></i><i></i><i></i><i></i></span></span>';
			case 'split':
				return '<span class="mk-bar"><span class="mk-nav"><i></i><i></i></span><b class="mk-logo"></b><span class="mk-nav"><i></i><i></i></span></span>';
			case 'transparent':
				return '<span class="mk-hero"><span class="mk-bar mk-tr"><b class="mk-logo"></b>' . $nav . '<b class="mk-btn"></b></span></span>';
			case 'topbar':
				return '<span class="mk-top"></span><span class="mk-bar"><b class="mk-logo"></b>' . $nav . '<b class="mk-btn"></b></span>';
			case 'floating':
				return '<span class="mk-float"><span class="mk-bar"><b class="mk-logo"></b>' . $nav . '<b class="mk-btn"></b></span></span>';
			default:
				return '<span class="mk-bar"><b class="mk-logo"></b>' . $nav . '<b class="mk-btn"></b></span>';
		}
	}

	private static function footer_mock( $style ) {
		switch ( $style ) {
			case 'cta':
				return '<span class="mk-f"><span class="mk-cta"></span><span class="mk-cols"><i></i><i></i><i></i><i></i></span></span>';
			case 'centered':
				return '<span class="mk-f mk-fc"><b class="mk-logo"></b><span class="mk-nav"><i></i><i></i><i></i></span><span class="mk-dots"><i></i><i></i><i></i></span></span>';
			case 'simple':
				return '<span class="mk-f mk-fs"><b class="mk-logo"></b><span class="mk-nav"><i></i><i></i><i></i></span><span class="mk-dots"><i></i><i></i></span></span>';
			case 'minimal':
				return '<span class="mk-f mk-fm"><span class="mk-line"></span><span class="mk-nav"><i></i><i></i></span></span>';
			default:
				return '<span class="mk-f"><span class="mk-cols"><i></i><i></i><i></i><i></i></span><span class="mk-line"></span></span>';
		}
	}

	private static function style_picker( $k, $styles, $type ) {
		$v = DMHF_Settings::get( $k );
		echo '<div class="dmhf-styles">';
		foreach ( $styles as $val => $info ) {
			$mock = 'h' === $type ? self::header_mock( $val ) . '<span class="mk-body"><i></i><i></i></span>' : '<span class="mk-body"><i></i><i></i></span>' . self::footer_mock( $val );
			DMHF_Kses::out(
				'<label class="dmhf-style"><input type="radio" name="' . esc_attr( self::name( $k ) ) . '" data-key="' . esc_attr( $k ) . '" value="' . esc_attr( $val ) . '" ' . checked( $v, $val, false ) . '>'
				. '<span class="dmhf-mock dmhf-mock-' . esc_attr( $type ) . '">' . $mock . '</span>'
				. '<span class="dmhf-style-txt"><strong>' . esc_html( $info[0] ) . '</strong><small>' . esc_html( $info[1] ) . '</small></span><span class="dmhf-check"></span></label>'
			);
		}
		echo '</div>';
	}

	private static function menu_status() {
		$locs  = get_registered_nav_menus();
		$set   = get_nav_menu_locations();
		$names = array( 'dmhf_primary', 'dmhf_secondary', 'dmhf_mobile', 'dmhf_footer', 'dmhf_legal' );
		echo '<div class="dmhf-menus">';
		foreach ( $names as $n ) {
			if ( ! isset( $locs[ $n ] ) ) {
				continue;
			}
			$ok   = ! empty( $set[ $n ] ) && wp_get_nav_menu_object( $set[ $n ] );
			$menu = $ok ? wp_get_nav_menu_object( $set[ $n ] )->name : __( 'Not assigned', 'digital-malayali-header-footer' );
			echo '<div class="dmhf-menu-chip ' . ( $ok ? 'is-ok' : '' ) . '"><span class="dot"></span><div><strong>' . esc_html( str_replace( 'DM Header: ', '', $locs[ $n ] ) ) . '</strong><small>' . esc_html( $menu ) . '</small></div></div>';
		}
		echo '</div><p class="dmhf-help"><a class="dmhf-b2" href="' . esc_url( admin_url( 'nav-menus.php?action=locations' ) ) . '">' . esc_html__( 'Manage menu locations', 'digital-malayali-header-footer' ) . '</a> &nbsp; ' . esc_html__( 'Tip: nested menu items become dropdowns on desktop and tap-to-open accordions on mobile.', 'digital-malayali-header-footer' ) . '</p>';
	}

	/* ---------------------------------------------------------------------
	 * Page
	 * ------------------------------------------------------------------- */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = array(
			'general' => array( 'admin-generic', __( 'General', 'digital-malayali-header-footer' ) ),
			'header'  => array( 'align-wide', __( 'Header', 'digital-malayali-header-footer' ) ),
			'mobile'  => array( 'smartphone', __( 'Mobile', 'digital-malayali-header-footer' ) ),
			'footer'  => array( 'align-full-width', __( 'Footer', 'digital-malayali-header-footer' ) ),
			'contact' => array( 'phone', __( 'Contact & Social', 'digital-malayali-header-footer' ) ),
			'code'    => array( 'editor-code', __( 'Code & Tracking', 'digital-malayali-header-footer' ) ),
			'tools'   => array( 'admin-tools', __( 'Tools', 'digital-malayali-header-footer' ) ),
		);

		$msg = '';
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['settings-updated'] ) ) {
			$msg = __( 'Settings saved.', 'digital-malayali-header-footer' );
		} elseif ( isset( $_GET['dmhf_msg'] ) ) {
			$map = array(
				'imported' => __( 'Settings imported.', 'digital-malayali-header-footer' ),
				'reset'    => __( 'Settings reset to defaults.', 'digital-malayali-header-footer' ),
				'badfile'  => __( 'Import failed: the pasted text is not a valid Digital Malayali Header & Footer export.', 'digital-malayali-header-footer' ),
			);
			$key = sanitize_key( $_GET['dmhf_msg'] );
			$msg = isset( $map[ $key ] ) ? $map[ $key ] : '';
		}
		// phpcs:enable

		echo '<div class="wrap dmhf-wrap"><h1 class="screen-reader-text">' . esc_html__( 'Digital Malayali Header & Footer', 'digital-malayali-header-footer' ) . '</h1>';
		if ( $msg ) {
			echo '<div class="dmhf-toast" role="status">' . esc_html( $msg ) . '</div>';
		}
		echo '<div class="dmhf-app">';

		// Sidebar.
		echo '<aside class="dmhf-side"><div class="dmhf-mark"><span class="dmhf-logo-ico"><span class="dashicons dashicons-align-wide"></span></span><div><strong>' . esc_html__( 'Digital Malayali Header & Footer', 'digital-malayali-header-footer' ) . '</strong><small>v' . esc_html( DMHF_VERSION ) . '</small></div></div><nav class="dmhf-tabs">';
		foreach ( $tabs as $id => $t ) {
			echo '<a href="#' . esc_attr( $id ) . '" data-tab="' . esc_attr( $id ) . '"><span class="dashicons dashicons-' . esc_attr( $t[0] ) . '"></span>' . esc_html( $t[1] ) . '</a>';
		}
		echo '</nav><a class="dmhf-side-preview" target="_blank" href="' . esc_url( home_url( '/' ) ) . '"><span class="dashicons dashicons-external"></span>' . esc_html__( 'View site', 'digital-malayali-header-footer' ) . '</a></aside>';

		echo '<main class="dmhf-main"><form method="post" action="options.php" id="dmhf-form">';
		settings_fields( 'dmhf_group' );

		/* ---- General ---- */
		self::panel_open( 'general', __( 'General', 'digital-malayali-header-footer' ), __( 'Switch the builder on and replace your theme / Elementor header and footer.', 'digital-malayali-header-footer' ) );
		self::card_open();
		self::toggle( 'enable_header', __( 'Enable custom header', 'digital-malayali-header-footer' ) );
		self::toggle( 'enable_footer', __( 'Enable custom footer', 'digital-malayali-header-footer' ) );
		self::card_close();
		self::card_open( __( 'Replace theme header & footer', 'digital-malayali-header-footer' ), __( 'Hides the existing header/footer so you do not get two.', 'digital-malayali-header-footer' ) );
		self::toggle( 'hide_theme_header', __( 'Hide theme / Elementor header', 'digital-malayali-header-footer' ) );
		self::text( 'header_selectors', __( 'Header selectors', 'digital-malayali-header-footer' ), __( 'CSS selectors of the old header, comma separated. Defaults cover Hello Elementor, Astra, GeneratePress, OceanWP, block themes and Elementor Pro.', 'digital-malayali-header-footer' ), 'text', 'hide_theme_header:1' );
		self::toggle( 'hide_theme_footer', __( 'Hide theme / Elementor footer', 'digital-malayali-header-footer' ) );
		self::text( 'footer_selectors', __( 'Footer selectors', 'digital-malayali-header-footer' ), '', 'text', 'hide_theme_footer:1' );
		echo '<div class="dmhf-note"><span class="dashicons dashicons-info-outline"></span><div>' . wp_kses_post( __( '<strong>Elementor Pro users:</strong> for best speed, also go to <em>Templates → Theme Builder</em> and remove the Display Conditions of your old Header and Footer templates.', 'digital-malayali-header-footer' ) ) . '</div></div>';
		self::card_close();
		self::card_open( __( 'Layout', 'digital-malayali-header-footer' ) );
		self::number( 'container', __( 'Content width', 'digital-malayali-header-footer' ) );
		self::segmented( 'font', __( 'Font', 'digital-malayali-header-footer' ), array( 'system' => __( 'System font', 'digital-malayali-header-footer' ), 'inherit' => __( 'Use theme font', 'digital-malayali-header-footer' ) ) );
		self::card_close();
		echo '</section>';

		/* ---- Header ---- */
		self::panel_open( 'header', __( 'Header', 'digital-malayali-header-footer' ), __( 'Pick a design, then fine-tune logo, colours and behaviour.', 'digital-malayali-header-footer' ) );
		self::card_open( __( 'Header design', 'digital-malayali-header-footer' ) );
		self::style_picker( 'header_style', DMHF_Settings::header_styles(), 'h' );
		echo '<p class="dmhf-help"><a class="dmhf-b2 dmhf-preview-h" target="_blank" href="#">' . esc_html__( 'Preview selected header on site', 'digital-malayali-header-footer' ) . ' ↗</a></p>';
		self::card_close();

		self::card_open( __( 'Menus', 'digital-malayali-header-footer' ) );
		self::menu_status();
		self::segmented( 'nav_align', __( 'Menu alignment', 'digital-malayali-header-footer' ), array( 'left' => __( 'Left', 'digital-malayali-header-footer' ), 'center' => __( 'Center', 'digital-malayali-header-footer' ), 'right' => __( 'Right', 'digital-malayali-header-footer' ) ), __( 'Classic, Transparent, Top Bar and Floating styles.', 'digital-malayali-header-footer' ) );
		self::card_close();

		self::card_open( __( 'Logo', 'digital-malayali-header-footer' ) );
		self::media( 'logo_id', __( 'Logo', 'digital-malayali-header-footer' ), __( 'Empty = theme logo, then site name.', 'digital-malayali-header-footer' ) );
		self::media( 'logo_mobile_id', __( 'Mobile logo (optional)', 'digital-malayali-header-footer' ), __( 'Smaller or icon logo for phones.', 'digital-malayali-header-footer' ) );
		self::media( 'logo_light_id', __( 'Light logo (optional)', 'digital-malayali-header-footer' ), __( 'Shown on transparent header over dark hero images.', 'digital-malayali-header-footer' ) );
		self::number( 'logo_width', __( 'Logo width – desktop', 'digital-malayali-header-footer' ) );
		self::number( 'logo_width_mobile', __( 'Logo width – mobile', 'digital-malayali-header-footer' ) );
		self::card_close();

		self::card_open( __( 'Colours', 'digital-malayali-header-footer' ) );
		self::presets( self::header_presets() );
		self::color( 'header_bg', __( 'Background', 'digital-malayali-header-footer' ) );
		self::color( 'header_text', __( 'Text & icons', 'digital-malayali-header-footer' ) );
		self::color( 'accent', __( 'Accent / button', 'digital-malayali-header-footer' ), __( 'Used for buttons, hover and active links everywhere.', 'digital-malayali-header-footer' ) );
		self::color( 'dropdown_bg', __( 'Dropdown background', 'digital-malayali-header-footer' ) );
		self::toggle( 'blur', __( 'Glass blur effect', 'digital-malayali-header-footer' ), __( 'Translucent frosted background.', 'digital-malayali-header-footer' ) );
		self::toggle( 'header_border', __( 'Bottom border', 'digital-malayali-header-footer' ) );
		self::card_close();

		self::card_open( __( 'Size & behaviour', 'digital-malayali-header-footer' ) );
		self::number( 'header_height', __( 'Height – desktop', 'digital-malayali-header-footer' ) );
		self::number( 'header_height_mobile', __( 'Height – mobile', 'digital-malayali-header-footer' ) );
		self::toggle( 'sticky', __( 'Sticky header', 'digital-malayali-header-footer' ), __( 'Stays at the top while scrolling.', 'digital-malayali-header-footer' ) );
		self::toggle( 'shrink', __( 'Shrink on scroll', 'digital-malayali-header-footer' ), '', 'sticky:1' );
		self::toggle( 'hide_on_scroll', __( 'Hide on scroll down, show on scroll up', 'digital-malayali-header-footer' ), __( 'More screen space on mobile.', 'digital-malayali-header-footer' ), 'sticky:1' );
		self::card_close();

		self::card_open( __( 'Different header per page type', 'digital-malayali-header-footer' ), __( 'Pick another design for posts, archives, search, 404 or shop pages. Single pages can also choose their own design, menu and footer in the page editor.', 'digital-malayali-header-footer' ) );
		$global = __( 'Same as main design', 'digital-malayali-header-footer' );
		self::select( 'rule_post_h', __( 'Blog posts', 'digital-malayali-header-footer' ), self::style_choices( $global ) );
		self::select( 'rule_archive_h', __( 'Blog, category & archive pages', 'digital-malayali-header-footer' ), self::style_choices( $global ) );
		self::select( 'rule_search_h', __( 'Search results', 'digital-malayali-header-footer' ), self::style_choices( $global ) );
		self::select( 'rule_404_h', __( '404 page', 'digital-malayali-header-footer' ), self::style_choices( $global ) );
		if ( class_exists( 'WooCommerce' ) ) {
			self::select( 'rule_shop_h', __( 'WooCommerce shop, product, cart & checkout', 'digital-malayali-header-footer' ), self::style_choices( $global ) );
		}
		self::card_close();

		self::card_open( __( 'Mega menu', 'digital-malayali-header-footer' ), __( 'Turn any top-level menu item into a full-width mega menu.', 'digital-malayali-header-footer' ) );
		echo '<p class="dmhf-help">' . wp_kses_post(
			sprintf(
				/* translators: %s: URL of the Menus screen. */
				__( 'Go to <a href="%s">Appearance → Menus</a>, open a top-level item and choose “DM mega menu: 2–6 columns”. Second-level items become column headings and third-level items become links. Item “Description” text is shown under links (enable it in Screen Options).', 'digital-malayali-header-footer' ),
				esc_url( admin_url( 'nav-menus.php' ) )
			)
		) . '</p>';
		self::card_close();

		self::card_open( __( 'Transparent header', 'digital-malayali-header-footer' ), __( 'For the Transparent style. You can also switch it on per page from the page editor.', 'digital-malayali-header-footer' ) );
		self::color( 'transparent_text', __( 'Text colour over hero', 'digital-malayali-header-footer' ) );
		self::toggle( 'transparent_home_only', __( 'Only on the home page', 'digital-malayali-header-footer' ), __( 'Other pages use the classic solid header.', 'digital-malayali-header-footer' ), 'header_style:transparent' );
		self::card_close();

		self::card_open( __( 'Header elements', 'digital-malayali-header-footer' ) );
		self::toggle( 'show_search', __( 'Search', 'digital-malayali-header-footer' ) );
		if ( class_exists( 'WooCommerce' ) ) {
			self::toggle( 'search_products', __( 'Search WooCommerce products only', 'digital-malayali-header-footer' ), '', 'show_search:1' );
			self::toggle( 'show_cart', __( 'Cart icon with count', 'digital-malayali-header-footer' ) );
		}
		self::toggle( 'show_cta', __( 'Button', 'digital-malayali-header-footer' ) );
		self::text( 'cta_text', __( 'Button text', 'digital-malayali-header-footer' ), '', 'text', 'show_cta:1' );
		self::text( 'cta_url', __( 'Button link', 'digital-malayali-header-footer' ), __( 'Empty = call your phone number.', 'digital-malayali-header-footer' ), 'url', 'show_cta:1', 'https://' );
		self::toggle( 'cta_new_tab', __( 'Open button link in new tab', 'digital-malayali-header-footer' ), '', 'show_cta:1' );
		self::toggle( 'show_topbar', __( 'Top bar on every style', 'digital-malayali-header-footer' ), __( 'Always on for the “Top Bar + Header” style.', 'digital-malayali-header-footer' ) );
		self::text( 'topbar_text', __( 'Top bar text', 'digital-malayali-header-footer' ), __( 'Offer, announcement or timing. Links allowed.', 'digital-malayali-header-footer' ) );
		self::color( 'topbar_bg', __( 'Top bar background', 'digital-malayali-header-footer' ) );
		self::color( 'topbar_color', __( 'Top bar text colour', 'digital-malayali-header-footer' ) );
		self::card_close();
		echo '</section>';

		/* ---- Mobile ---- */
		self::panel_open( 'mobile', __( 'Mobile', 'digital-malayali-header-footer' ), __( 'Phone and tablet experience: menu, quick actions and tap-friendly controls.', 'digital-malayali-header-footer' ) );
		self::card_open( __( 'Mobile menu', 'digital-malayali-header-footer' ) );
		self::number( 'breakpoint', __( 'Switch to mobile menu below', 'digital-malayali-header-footer' ), 'px', __( '1024 = tablets + phones. Use 768 for phones only.', 'digital-malayali-header-footer' ) );
		self::segmented( 'mobile_menu', __( 'Menu type', 'digital-malayali-header-footer' ), array( 'drawer-right' => __( 'Slide from right', 'digital-malayali-header-footer' ), 'drawer-left' => __( 'Slide from left', 'digital-malayali-header-footer' ), 'fullscreen' => __( 'Full screen', 'digital-malayali-header-footer' ) ) );
		self::toggle( 'mobile_call_icon', __( 'Call icon in header', 'digital-malayali-header-footer' ), __( 'Needs phone number in Contact.', 'digital-malayali-header-footer' ) );
		self::toggle( 'mobile_cta', __( 'Button inside menu', 'digital-malayali-header-footer' ) );
		self::toggle( 'drawer_contact', __( 'Contact details inside menu', 'digital-malayali-header-footer' ) );
		self::toggle( 'drawer_social', __( 'Social icons inside menu', 'digital-malayali-header-footer' ) );
		echo '<p class="dmhf-help">' . esc_html__( 'Optional: assign a separate “DM Header: Mobile Menu”. Otherwise the primary menu is used.', 'digital-malayali-header-footer' ) . '</p>';
		self::card_close();

		self::card_open( __( 'Bottom quick-action bar', 'digital-malayali-header-footer' ), __( 'App-like bar fixed at the bottom of the screen on mobile. Great for calls & leads.', 'digital-malayali-header-footer' ) );
		self::toggle( 'bottom_bar', __( 'Show bottom bar', 'digital-malayali-header-footer' ) );
		self::toggle( 'bb_home', __( 'Home', 'digital-malayali-header-footer' ), '', 'bottom_bar:1' );
		self::toggle( 'bb_call', __( 'Call', 'digital-malayali-header-footer' ), __( 'Needs phone number.', 'digital-malayali-header-footer' ), 'bottom_bar:1' );
		self::toggle( 'bb_whatsapp', __( 'WhatsApp', 'digital-malayali-header-footer' ), __( 'Needs WhatsApp number.', 'digital-malayali-header-footer' ), 'bottom_bar:1' );
		self::toggle( 'bb_map', __( 'Location', 'digital-malayali-header-footer' ), __( 'Needs Google Maps link.', 'digital-malayali-header-footer' ), 'bottom_bar:1' );
		self::toggle( 'bb_menu', __( 'Menu', 'digital-malayali-header-footer' ), '', 'bottom_bar:1' );
		self::card_close();
		echo '</section>';

		/* ---- Footer ---- */
		self::panel_open( 'footer', __( 'Footer', 'digital-malayali-header-footer' ), __( 'Pick a footer design and content.', 'digital-malayali-header-footer' ) );
		self::card_open( __( 'Footer design', 'digital-malayali-header-footer' ) );
		self::style_picker( 'footer_style', DMHF_Settings::footer_styles(), 'f' );
		echo '<p class="dmhf-help"><a class="dmhf-b2 dmhf-preview-f" target="_blank" href="#">' . esc_html__( 'Preview selected footer on site', 'digital-malayali-header-footer' ) . ' ↗</a></p>';
		self::card_close();

		self::card_open( __( 'Call to action band', 'digital-malayali-header-footer' ) );
		self::text( 'footer_cta_title', __( 'Title', 'digital-malayali-header-footer' ), '', 'text', 'footer_style:cta' );
		self::text( 'footer_cta_text', __( 'Text', 'digital-malayali-header-footer' ), '', 'text', 'footer_style:cta' );
		self::text( 'footer_cta_btn', __( 'Button text', 'digital-malayali-header-footer' ), '', 'text', 'footer_style:cta' );
		self::text( 'footer_cta_url', __( 'Button link', 'digital-malayali-header-footer' ), __( 'Empty = call your phone number.', 'digital-malayali-header-footer' ), 'url', 'footer_style:cta', 'https://' );
		echo '<p class="dmhf-help" data-show-if="footer_style:columns|centered|simple|minimal">' . esc_html__( 'Select the “CTA + Columns” design to use this.', 'digital-malayali-header-footer' ) . '</p>';
		self::card_close();

		self::card_open( __( 'Content', 'digital-malayali-header-footer' ) );
		self::media( 'footer_logo_id', __( 'Footer logo (optional)', 'digital-malayali-header-footer' ), __( 'Empty = header logo.', 'digital-malayali-header-footer' ) );
		self::textarea( 'footer_about', __( 'About text', 'digital-malayali-header-footer' ) );
		self::number( 'footer_columns', __( 'Extra columns', 'digital-malayali-header-footer' ), '', __( '1–3 columns next to the brand column.', 'digital-malayali-header-footer' ), 'footer_style:columns|cta' );
		self::text( 'f_col1_title', __( 'Column 1 title', 'digital-malayali-header-footer' ), __( 'Shows the “DM Header: Footer Menu”.', 'digital-malayali-header-footer' ), 'text', 'footer_style:columns|cta' );
		self::text( 'f_col2_title', __( 'Column 2 title', 'digital-malayali-header-footer' ), __( 'Shows contact details.', 'digital-malayali-header-footer' ), 'text', 'footer_style:columns|cta' );
		self::text( 'f_col3_title', __( 'Column 3 title', 'digital-malayali-header-footer' ), __( 'Shows working hours.', 'digital-malayali-header-footer' ), 'text', 'footer_style:columns|cta' );
		echo '<p class="dmhf-help" data-show-if="footer_style:columns|cta">' . wp_kses_post(
			sprintf(
				/* translators: %s: URL of the Widgets screen. */
				__( 'Want your own content in a column? Add widgets to <a href="%s">DM Footer Column 1–3</a>; they replace the default content.', 'digital-malayali-header-footer' ),
				esc_url( admin_url( 'widgets.php' ) )
			)
		) . '</p>';
		self::toggle( 'footer_social', __( 'Social icons', 'digital-malayali-header-footer' ) );
		self::toggle( 'footer_accordion', __( 'Collapsible columns on mobile', 'digital-malayali-header-footer' ), __( 'Short, tidy footer on phones.', 'digital-malayali-header-footer' ) );
		self::text( 'copyright', __( 'Copyright', 'digital-malayali-header-footer' ), __( 'Use {year} and {site}. Links allowed.', 'digital-malayali-header-footer' ) );
		self::toggle( 'back_to_top', __( 'Back-to-top button', 'digital-malayali-header-footer' ) );
		self::card_close();

		self::card_open( __( 'Colours', 'digital-malayali-header-footer' ) );
		self::presets( self::footer_presets() );
		self::color( 'footer_bg', __( 'Background', 'digital-malayali-header-footer' ) );
		self::color( 'footer_text', __( 'Headings & text', 'digital-malayali-header-footer' ) );
		self::color( 'footer_link', __( 'Links & muted text', 'digital-malayali-header-footer' ) );
		self::card_close();
		echo '</section>';

		/* ---- Contact ---- */
		self::panel_open( 'contact', __( 'Contact & Social', 'digital-malayali-header-footer' ), __( 'Entered once, used in top bar, mobile menu, bottom bar and footer.', 'digital-malayali-header-footer' ) );
		self::card_open( __( 'Contact', 'digital-malayali-header-footer' ) );
		self::text( 'phone', __( 'Phone', 'digital-malayali-header-footer' ), '', 'tel', '', '+91 98765 43210' );
		self::text( 'whatsapp', __( 'WhatsApp number', 'digital-malayali-header-footer' ), __( 'With country code, e.g. 919876543210', 'digital-malayali-header-footer' ), 'tel', '', '919876543210' );
		self::text( 'whatsapp_msg', __( 'WhatsApp pre-filled message', 'digital-malayali-header-footer' ) );
		self::text( 'email', __( 'Email', 'digital-malayali-header-footer' ), '', 'email' );
		self::textarea( 'address', __( 'Address', 'digital-malayali-header-footer' ) );
		self::text( 'map_url', __( 'Google Maps link', 'digital-malayali-header-footer' ), '', 'url', '', 'https://www.google.com/maps/place/…' );
		self::textarea( 'hours', __( 'Working hours', 'digital-malayali-header-footer' ) );
		self::card_close();
		self::card_open( __( 'Social profiles', 'digital-malayali-header-footer' ), __( 'Leave empty to hide.', 'digital-malayali-header-footer' ) );
		self::text( 'facebook', 'Facebook', '', 'url', '', 'https://facebook.com/…' );
		self::text( 'instagram', 'Instagram', '', 'url', '', 'https://instagram.com/…' );
		self::text( 'youtube', 'YouTube', '', 'url', '', 'https://youtube.com/@…' );
		self::text( 'x', 'X (Twitter)', '', 'url', '', 'https://x.com/…' );
		self::text( 'linkedin', 'LinkedIn', '', 'url', '', 'https://linkedin.com/…' );
		self::card_close();
		echo '</section>';

		/* ---- Code ---- */
		self::panel_open( 'code', __( 'Code & Tracking', 'digital-malayali-header-footer' ), __( 'Google Analytics, Tag Manager, Meta Pixel, Search Console, chat widgets, custom CSS/JS.', 'digital-malayali-header-footer' ) );
		self::card_open();
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			echo '<div class="dmhf-note is-warn"><span class="dashicons dashicons-lock"></span><div>' . esc_html__( 'Your account cannot save raw HTML/JS (unfiltered_html). Ask a site administrator.', 'digital-malayali-header-footer' ) . '</div></div>';
		}
		self::code( 'code_head', __( 'Header code', 'digital-malayali-header-footer' ), __( 'Inside <head> — GA4, GTM part 1, Pixel, verification meta, CSS', 'digital-malayali-header-footer' ), __( 'Paste your Google tag (gtag.js), Tag Manager, Meta Pixel or verification code here.', 'digital-malayali-header-footer' ) );
		self::code( 'code_body', __( 'Body open code', 'digital-malayali-header-footer' ), __( 'Right after <body> — GTM noscript part 2', 'digital-malayali-header-footer' ), __( 'Paste the Google Tag Manager (noscript) code here.', 'digital-malayali-header-footer' ) );
		self::code( 'code_footer', __( 'Footer code', 'digital-malayali-header-footer' ), __( 'Before </body> — chat widgets, deferred scripts', 'digital-malayali-header-footer' ), __( 'Paste chat widgets or other scripts here.', 'digital-malayali-header-footer' ) );
		echo '<p class="dmhf-help">' . esc_html__( 'Codes load on every front-end page, even where the custom header is off.', 'digital-malayali-header-footer' ) . '</p>';
		self::card_close();

		self::card_open( __( 'Click tracking (GA4 / Google Tag Manager)', 'digital-malayali-header-footer' ), __( 'Counts leads from Call, WhatsApp, Email, Directions and button clicks. Needs Google Analytics 4 or Tag Manager already installed (for example in Header code above). No data is sent anywhere else.', 'digital-malayali-header-footer' ) );
		self::toggle( 'track_clicks', __( 'Track clicks', 'digital-malayali-header-footer' ), __( 'GA4 events: click_call, click_whatsapp, click_email, click_directions, click_cta. Tag Manager: dataLayer event “dmhf_click”.', 'digital-malayali-header-footer' ) );
		self::toggle( 'track_sitewide', __( 'Also track these links inside page content', 'digital-malayali-header-footer' ), __( 'Off = only header, mobile menu, bottom bar and footer.', 'digital-malayali-header-footer' ), 'track_clicks:1' );
		self::card_close();
		echo '</section>';

		// Save bar.
		echo '<div class="dmhf-savebar"><span class="dmhf-dirty">' . esc_html__( 'Unsaved changes', 'digital-malayali-header-footer' ) . '</span><button type="submit" class="dmhf-primary">' . esc_html__( 'Save Changes', 'digital-malayali-header-footer' ) . '</button></div>';
		echo '</form>';

		/* ---- Tools (outside main form) ---- */
		self::panel_open( 'tools', __( 'Tools', 'digital-malayali-header-footer' ), __( 'Back up, move to another site, or start fresh.', 'digital-malayali-header-footer' ) );
		self::card_open( __( 'Export', 'digital-malayali-header-footer' ), __( 'Download all settings as a JSON file.', 'digital-malayali-header-footer' ) );
		echo '<div class="dmhf-pad"><a class="dmhf-b2" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dmhf_export' ), 'dmhf_export' ) ) . '">' . esc_html__( 'Download settings', 'digital-malayali-header-footer' ) . '</a></div>';
		self::card_close();
		self::card_open( __( 'Import', 'digital-malayali-header-footer' ), __( 'Logos are stored as media IDs; re-select them after moving to a new site.', 'digital-malayali-header-footer' ) );
		echo '<form class="dmhf-pad" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'dmhf_import' );
		echo '<input type="hidden" name="action" value="dmhf_import"><textarea class="dmhf-input dmhf-code" name="dmhf_json" rows="6" required placeholder="' . esc_attr__( 'Open the exported .json file in a text editor, copy everything and paste it here.', 'digital-malayali-header-footer' ) . '"></textarea><p><button class="dmhf-b2" type="submit">' . esc_html__( 'Import', 'digital-malayali-header-footer' ) . '</button></p></form>';
		self::card_close();
		self::card_open( __( 'Reset', 'digital-malayali-header-footer' ) );
		echo '<form class="dmhf-pad dmhf-reset-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'dmhf_reset' );
		echo '<input type="hidden" name="action" value="dmhf_reset"><button class="dmhf-b2 dmhf-b2-danger" type="submit">' . esc_html__( 'Reset all settings', 'digital-malayali-header-footer' ) . '</button></form>';
		self::card_close();
		echo '</section>';

		echo '</main></div></div>';
	}

	/* ---------------------------------------------------------------------
	 * Import / export / reset
	 * ------------------------------------------------------------------- */

	private static function back( $msg ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&dmhf_msg=' . $msg . '#tools' ) );
		exit;
	}

	public static function export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'digital-malayali-header-footer' ) );
		}
		check_admin_referer( 'dmhf_export' );
		$data = DMHF_Settings::all();
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=digital-malayali-header-footer-settings-' . gmdate( 'Y-m-d' ) . '.json' );
		echo wp_json_encode( array( 'plugin' => 'digital-malayali-header-footer', 'version' => DMHF_VERSION, 'settings' => $data ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		exit;
	}

	public static function import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'digital-malayali-header-footer' ) );
		}
		check_admin_referer( 'dmhf_import' );
		// The JSON is decoded and every value is sanitized by DMHF_Settings::sanitize() below.
		$raw = isset( $_POST['dmhf_json'] ) ? wp_unslash( $_POST['dmhf_json'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! is_string( $raw ) || strlen( $raw ) > 512000 ) {
			self::back( 'badfile' );
		}
		$json = json_decode( $raw, true );
		if ( ! is_array( $json ) || ( $json['plugin'] ?? '' ) !== 'digital-malayali-header-footer' || ! is_array( $json['settings'] ?? null ) ) {
			self::back( 'badfile' );
		}
		update_option( DMHF_Settings::OPTION, DMHF_Settings::sanitize( $json['settings'] ) );
		self::back( 'imported' );
	}

	public static function reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'digital-malayali-header-footer' ) );
		}
		check_admin_referer( 'dmhf_reset' );
		remove_all_filters( 'sanitize_option_' . DMHF_Settings::OPTION );
		update_option( DMHF_Settings::OPTION, DMHF_Settings::defaults() );
		self::back( 'reset' );
	}

	/* ---------------------------------------------------------------------
	 * Per-page meta box
	 * ------------------------------------------------------------------- */

	public static function metabox() {
		$types = get_post_types( array( 'public' => true ), 'names' );
		unset( $types['attachment'] );
		add_meta_box( 'dmhf_meta', __( 'Digital Malayali Header & Footer', 'digital-malayali-header-footer' ), array( __CLASS__, 'metabox_html' ), array_values( $types ), 'side', 'default' );
	}

	/**
	 * Meta box markup.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function metabox_html( $post ) {
		wp_nonce_field( 'dmhf_meta', 'dmhf_meta_nonce' );

		$hs = (string) get_post_meta( $post->ID, '_dmhf_header_style', true );
		$fs = (string) get_post_meta( $post->ID, '_dmhf_footer_style', true );
		$mn = (int) get_post_meta( $post->ID, '_dmhf_menu', true );

		echo '<p><label for="dmhf-hs"><strong>' . esc_html__( 'Header design', 'digital-malayali-header-footer' ) . '</strong></label><br><select id="dmhf-hs" name="_dmhf_header_style" style="width:100%">';
		echo '<option value="">' . esc_html__( 'Default', 'digital-malayali-header-footer' ) . '</option>';
		foreach ( DMHF_Settings::header_styles() as $k => $info ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $hs, $k, false ) . '>' . esc_html( $info[0] ) . '</option>';
		}
		echo '</select></p>';

		echo '<p><label for="dmhf-menu"><strong>' . esc_html__( 'Header menu', 'digital-malayali-header-footer' ) . '</strong></label><br><select id="dmhf-menu" name="_dmhf_menu" style="width:100%">';
		echo '<option value="0">' . esc_html__( 'Default', 'digital-malayali-header-footer' ) . '</option>';
		foreach ( wp_get_nav_menus() as $menu ) {
			echo '<option value="' . esc_attr( $menu->term_id ) . '" ' . selected( $mn, (int) $menu->term_id, false ) . '>' . esc_html( $menu->name ) . '</option>';
		}
		echo '</select></p>';

		echo '<p><label for="dmhf-fs"><strong>' . esc_html__( 'Footer design', 'digital-malayali-header-footer' ) . '</strong></label><br><select id="dmhf-fs" name="_dmhf_footer_style" style="width:100%">';
		echo '<option value="">' . esc_html__( 'Default', 'digital-malayali-header-footer' ) . '</option>';
		foreach ( DMHF_Settings::footer_styles() as $k => $info ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $fs, $k, false ) . '>' . esc_html( $info[0] ) . '</option>';
		}
		echo '</select></p>';

		$fields = array(
			'_dmhf_transparent' => __( 'Transparent header (over hero)', 'digital-malayali-header-footer' ),
			'_dmhf_hide_header' => __( 'Hide header on this page', 'digital-malayali-header-footer' ),
			'_dmhf_hide_footer' => __( 'Hide footer on this page', 'digital-malayali-header-footer' ),
		);
		foreach ( $fields as $k => $label ) {
			echo '<p><label><input type="checkbox" name="' . esc_attr( $k ) . '" value="1" ' . checked( 1, (int) get_post_meta( $post->ID, $k, true ), false ) . '> ' . esc_html( $label ) . '</label></p>';
		}
	}

	/**
	 * Save meta box.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST['dmhf_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dmhf_meta_nonce'] ) ), 'dmhf_meta' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( array( '_dmhf_hide_header', '_dmhf_hide_footer', '_dmhf_transparent' ) as $k ) {
			if ( ! empty( $_POST[ $k ] ) ) {
				update_post_meta( $post_id, $k, 1 );
			} else {
				delete_post_meta( $post_id, $k );
			}
		}

		$hs = isset( $_POST['_dmhf_header_style'] ) ? sanitize_key( wp_unslash( $_POST['_dmhf_header_style'] ) ) : '';
		$fs = isset( $_POST['_dmhf_footer_style'] ) ? sanitize_key( wp_unslash( $_POST['_dmhf_footer_style'] ) ) : '';
		$mn = isset( $_POST['_dmhf_menu'] ) ? absint( wp_unslash( $_POST['_dmhf_menu'] ) ) : 0;

		$hs = isset( DMHF_Settings::header_styles()[ $hs ] ) ? $hs : '';
		$fs = isset( DMHF_Settings::footer_styles()[ $fs ] ) ? $fs : '';
		$mn = ( $mn && wp_get_nav_menu_object( $mn ) ) ? $mn : 0;

		foreach ( array( '_dmhf_header_style' => $hs, '_dmhf_footer_style' => $fs, '_dmhf_menu' => $mn ) as $k => $v ) {
			if ( $v ) {
				update_post_meta( $post_id, $k, $v );
			} else {
				delete_post_meta( $post_id, $k );
			}
		}
	}
}
