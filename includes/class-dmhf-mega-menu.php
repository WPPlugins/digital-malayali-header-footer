<?php
/**
 * Mega menu: per menu item setting in Appearance > Menus.
 *
 * @package DigitalMalayaliHeaderFooter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mega menu fields and front-end classes.
 */
class DMHF_Mega_Menu {

	const META = '_dmhf_mega_cols';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_nav_menu_item_custom_fields', array( __CLASS__, 'field' ), 10, 4 );
		add_action( 'wp_update_nav_menu_item', array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'nav_menu_css_class', array( __CLASS__, 'css_class' ), 10, 4 );
		add_filter( 'walker_nav_menu_start_el', array( __CLASS__, 'description' ), 10, 4 );
	}

	/**
	 * Column select on each top-level menu item.
	 *
	 * @param int      $item_id Menu item ID.
	 * @param WP_Post  $item    Menu item.
	 * @param int      $depth   Depth.
	 * @param stdClass $args    Args.
	 */
	public static function field( $item_id, $item, $depth, $args ) {
		$val = (int) get_post_meta( $item_id, self::META, true );
		wp_nonce_field( 'dmhf_mega_' . $item_id, 'dmhf_mega_nonce_' . $item_id );
		?>
		<p class="description description-wide dmhf-mega-field">
			<label for="dmhf-mega-<?php echo esc_attr( $item_id ); ?>">
				<?php esc_html_e( 'DM mega menu (top-level items only)', 'digital-malayali-header-footer' ); ?><br>
				<select id="dmhf-mega-<?php echo esc_attr( $item_id ); ?>" name="dmhf_mega_cols[<?php echo esc_attr( $item_id ); ?>]">
					<option value="0" <?php selected( 0, $val ); ?>><?php esc_html_e( 'Off – normal dropdown', 'digital-malayali-header-footer' ); ?></option>
					<?php for ( $c = 2; $c <= 6; $c++ ) : ?>
						<?php /* translators: %d: number of columns. */ ?>
						<option value="<?php echo esc_attr( $c ); ?>" <?php selected( $c, $val ); ?>><?php echo esc_html( sprintf( __( '%d columns', 'digital-malayali-header-footer' ), $c ) ); ?></option>
					<?php endfor; ?>
				</select>
			</label>
			<span class="description"><?php esc_html_e( 'Second-level items become column headings, third-level items become links under them.', 'digital-malayali-header-footer' ); ?></span>
		</p>
		<?php
	}

	/**
	 * Save the column setting.
	 *
	 * @param int $menu_id         Menu ID.
	 * @param int $menu_item_db_id Menu item ID.
	 */
	public static function save( $menu_id, $menu_item_db_id ) {
		$nonce_key = 'dmhf_mega_nonce_' . $menu_item_db_id;
		if ( ! isset( $_POST[ $nonce_key ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $nonce_key ] ) ), 'dmhf_mega_' . $menu_item_db_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$cols = isset( $_POST['dmhf_mega_cols'][ $menu_item_db_id ] ) ? absint( wp_unslash( $_POST['dmhf_mega_cols'][ $menu_item_db_id ] ) ) : 0;
		if ( $cols >= 2 && $cols <= 6 ) {
			update_post_meta( $menu_item_db_id, self::META, $cols );
		} else {
			delete_post_meta( $menu_item_db_id, self::META );
		}
	}

	/**
	 * Add mega classes on the front end (plugin menu locations only).
	 *
	 * @param string[] $classes Classes.
	 * @param WP_Post  $item    Item.
	 * @param stdClass $args    Args.
	 * @param int      $depth   Depth.
	 * @return string[]
	 */
	public static function css_class( $classes, $item, $args, $depth ) {
		if ( 0 !== (int) $depth || empty( $args->theme_location ) || 0 !== strpos( $args->theme_location, 'dmhf_' ) ) {
			return $classes;
		}
		$cols = (int) get_post_meta( $item->ID, self::META, true );
		if ( $cols >= 2 ) {
			$classes[] = 'dmhf-mega';
			$classes[] = 'dmhf-mega-' . $cols;
		}
		return $classes;
	}

	/**
	 * Show the menu item "Description" under links inside mega menus.
	 *
	 * @param string   $output Item output.
	 * @param WP_Post  $item   Item.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Args.
	 * @return string
	 */
	public static function description( $output, $item, $depth, $args ) {
		if ( $depth < 1 || empty( $item->description ) || empty( $args->theme_location ) || 0 !== strpos( $args->theme_location, 'dmhf_' ) ) {
			return $output;
		}
		return str_replace( '</a>', '<span class="dmhf-desc">' . esc_html( $item->description ) . '</span></a>', $output );
	}
}
