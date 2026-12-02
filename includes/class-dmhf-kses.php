<?php
/**
 * Allowed HTML for escaping the plugin's own markup on output.
 *
 * @package DigitalMalayaliHeaderFooter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Kses rules.
 */
class DMHF_Kses {

	/**
	 * Cached rules.
	 *
	 * @var array|null
	 */
	private static $rules = null;

	/**
	 * Allowed tags and attributes for header, footer and admin markup.
	 *
	 * @return array
	 */
	public static function rules() {
		if ( null !== self::$rules ) {
			return self::$rules;
		}

		$common = array(
			'id'               => true,
			'class'            => true,
			'role'             => true,
			'hidden'           => true,
			'inert'            => true,
			'tabindex'         => true,
			'title'            => true,
			'aria-label'       => true,
			'aria-hidden'      => true,
			'aria-expanded'    => true,
			'aria-controls'    => true,
			'aria-modal'       => true,
			'aria-haspopup'    => true,
			'aria-current'     => true,
			'aria-describedby' => true,
			'data-*'           => true,
		);

		$tags = array( 'div', 'span', 'nav', 'header', 'footer', 'section', 'aside', 'main', 'ul', 'ol', 'li', 'p', 'strong', 'b', 'em', 'i', 'small', 'code', 'br', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );
		$out  = array();
		foreach ( $tags as $t ) {
			$out[ $t ] = $common;
		}

		$out['a']        = array_merge( $common, array( 'href' => true, 'target' => true, 'rel' => true ) );
		$out['img']      = array_merge( $common, array( 'src' => true, 'srcset' => true, 'sizes' => true, 'alt' => true, 'width' => true, 'height' => true, 'loading' => true, 'decoding' => true, 'fetchpriority' => true ) );
		$out['button']   = array_merge( $common, array( 'type' => true, 'disabled' => true, 'name' => true, 'value' => true ) );
		$out['form']     = array_merge( $common, array( 'action' => true, 'method' => true, 'enctype' => true ) );
		$out['input']    = array_merge( $common, array( 'type' => true, 'name' => true, 'value' => true, 'placeholder' => true, 'checked' => true, 'disabled' => true, 'required' => true, 'min' => true, 'max' => true, 'step' => true, 'autocomplete' => true, 'accept' => true ) );
		$out['textarea'] = array_merge( $common, array( 'name' => true, 'rows' => true, 'placeholder' => true, 'disabled' => true, 'spellcheck' => true ) );
		$out['select']   = array_merge( $common, array( 'name' => true, 'disabled' => true ) );
		$out['option']   = array( 'value' => true, 'selected' => true );
		$out['label']    = array_merge( $common, array( 'for' => true ) );

		// Inline SVG icons.
		$out['svg']    = array(
			'class'           => true,
			'width'           => true,
			'height'          => true,
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
			'focusable'       => true,
			'xmlns'           => true,
		);
		$shape         = array( 'd' => true, 'cx' => true, 'cy' => true, 'r' => true, 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'fill' => true, 'stroke' => true );
		$out['path']   = $shape;
		$out['circle'] = $shape;
		$out['rect']   = $shape;

		self::$rules = $out;
		return $out;
	}

	/**
	 * Echo plugin markup through wp_kses.
	 *
	 * @param string $html Markup built by the plugin.
	 */
	public static function out( $html ) {
		echo wp_kses( $html, self::rules() );
	}
}
