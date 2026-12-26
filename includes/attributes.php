<?php
/**
 * The single definition of the widget attributes the WordPress plugin exposes.
 *
 * Every setting is optional: when it is absent the widget falls back to the saved
 * JusteAvis widget settings (or, for the review button, its own defaults).
 *
 * @package JusteAvis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the plugin attribute definitions.
 *
 * Each definition declares the element(s) it applies to, its value type and,
 * for enum values, the complete allowlist. This array feeds block attributes,
 * shortcode attributes, the editor controls and the renderer.
 *
 * @return array<string, array<string, mixed>>
 */
function juste_avis_attributes() {
	static $definitions = null;

	if ( null !== $definitions ) {
		return $definitions;
	}

	$both   = array( 'reviews', 'review-button' );
	$review = array( 'reviews' );
	$button = array( 'review-button' );

	$languages = array(
		'en',
		'fr',
		'bg',
		'hr',
		'cs',
		'da',
		'nl',
		'et',
		'fi',
		'de',
		'el',
		'hu',
		'ga',
		'it',
		'lv',
		'lt',
		'mt',
		'pl',
		'pt',
		'ro',
		'sk',
		'sl',
		'es',
		'sv',
	);

	$definitions = array(
		'label'              => array(
			'elements' => $button,
			'type'     => 'text',
		),
		'count'              => array(
			'elements' => $review,
			'type'     => 'integer',
			'min'      => 1,
			'max'      => 12,
		),
		'sort'               => array(
			'elements' => $review,
			'type'     => 'enum',
			'values'   => array( 'latest', 'highest_justeavis' ),
		),
		'layout'             => array(
			'elements' => $review,
			'type'     => 'enum',
			'values'   => array( 'list', 'badge', 'strip' ),
		),
		'lang'               => array(
			'elements' => $both,
			'type'     => 'enum',
			'values'   => $languages,
		),
		'auto-detect'        => array(
			'elements' => $review,
			'type'     => 'boolean',
		),
		'light-theme'        => array(
			'elements' => $both,
			'type'     => 'enum',
			'values'   => array( 'classic', 'frost' ),
		),
		'dark-theme'         => array(
			'elements' => $both,
			'type'     => 'enum',
			'values'   => array( 'dusk', 'midnight' ),
		),
		'theme-mode'         => array(
			'elements' => $both,
			'type'     => 'enum',
			'values'   => array( 'light', 'dark', 'auto', 'manual' ),
		),
		'appearance'         => array(
			'elements' => $both,
			'type'     => 'enum',
			'values'   => array( 'light', 'dark' ),
		),
		'light-color-preset' => array(
			'elements' => $both,
			'type'     => 'enum',
			'values'   => array( 'default', 'high_contrast' ),
		),
		'dark-color-preset'  => array(
			'elements' => $both,
			'type'     => 'enum',
			'values'   => array( 'default', 'high_contrast' ),
		),
	);

	$color_tokens = array(
		'surface',
		'panel',
		'inset',
		'border',
		'highlight',
		'shadow',
		'text',
		'muted',
		'accent',
		'accent-text',
		'rating',
		'provenance',
		'provenance-text',
		'cta',
		'cta-text',
	);

	foreach ( $color_tokens as $token ) {
		foreach ( array( 'light-', 'dark-' ) as $scheme ) {
			$definitions[ $scheme . $token ] = array(
				'elements' => $both,
				'type'     => 'color',
			);
		}
	}

	return $definitions;
}
