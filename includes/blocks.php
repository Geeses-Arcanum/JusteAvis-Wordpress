<?php
/**
 * Blocks, shortcodes, script registration and the shared WordPress render path.
 *
 * @package JusteAvis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the saved connection, or null when none is configured.
 *
 * @return array<string, string>|null
 */
function juste_avis_get_saved_connection() {
	return juste_avis_normalize_connection( get_option( JUSTE_AVIS_CONNECTION_OPTION, array() ) );
}

/**
 * Register the two public widget scripts and the block editor script once.
 *
 * @return void
 */
function juste_avis_register_scripts() {
	if ( ! wp_script_is( 'juste-avis-testimonials', 'registered' ) ) {
		$reviews_url = juste_avis_script_url_for_element( 'reviews' );
		if ( '' !== $reviews_url ) {
			wp_register_script(
				'juste-avis-testimonials',
				$reviews_url,
				array(),
				JUSTE_AVIS_PLUGIN_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	if ( ! wp_script_is( 'juste-avis-review-button', 'registered' ) ) {
		$button_url = juste_avis_script_url_for_element( 'review-button' );
		if ( '' !== $button_url ) {
			wp_register_script(
				'juste-avis-review-button',
				$button_url,
				array(),
				JUSTE_AVIS_PLUGIN_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	if ( ! wp_script_is( 'juste-avis-editor', 'registered' ) ) {
		wp_register_script(
			'juste-avis-editor',
			plugins_url( 'assets/editor.js', JUSTE_AVIS_PLUGIN_FILE ),
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			JUSTE_AVIS_PLUGIN_VERSION,
			true
		);
	}
}

/**
 * Build the block attributes from the single PHP attribute definition.
 *
 * @param  string $element  Element key.
 * @return array<string, array<string, mixed>>
 */
function juste_avis_block_attributes( $element ) {
	$attributes = array(
		'embedCode' => array(
			'type' => 'string',
		),
	);

	foreach ( juste_avis_attributes() as $name => $definition ) {
		if ( ! in_array( $element, $definition['elements'], true ) ) {
			continue;
		}

		if ( 'boolean' === $definition['type'] ) {
			$attributes[ $name ] = array(
				'type'    => 'boolean',
				'default' => false,
			);
		} elseif ( 'integer' === $definition['type'] ) {
			$attributes[ $name ] = array(
				'type' => 'number',
			);
		} else {
			$attributes[ $name ] = array(
				'type' => 'string',
			);
		}
	}

	return $attributes;
}

/**
 * Register the two server-rendered blocks.
 *
 * @return void
 */
function juste_avis_register_blocks() {
	register_block_type(
		dirname( __DIR__ ) . '/blocks/reviews',
		array(
			'attributes'      => juste_avis_block_attributes( 'reviews' ),
			'render_callback' => 'juste_avis_render_reviews_block',
		)
	);

	register_block_type(
		dirname( __DIR__ ) . '/blocks/review-button',
		array(
			'attributes'      => juste_avis_block_attributes( 'review-button' ),
			'render_callback' => 'juste_avis_render_review_button_block',
		)
	);
}

/**
 * Register the two shortcodes.
 *
 * @return void
 */
function juste_avis_register_shortcodes() {
	add_shortcode( 'juste_avis_reviews', 'juste_avis_reviews_shortcode' );
	add_shortcode( 'juste_avis_review_button', 'juste_avis_review_button_shortcode' );
}

/**
 * Register assets, blocks and shortcodes.
 *
 * @return void
 */
function juste_avis_register_assets_and_blocks() {
	juste_avis_register_scripts();
	juste_avis_register_blocks();
	juste_avis_register_shortcodes();
}

/**
 * Tell the block editor whether the page is inside a REST block preview request.
 *
 * @return bool
 */
function juste_avis_is_rest_request() {
	return defined( 'REST_REQUEST' ) && REST_REQUEST;
}

/**
 * Enqueue the widget script for an element on the front end.
 *
 * @param  string $element  Element key.
 * @return void
 */
function juste_avis_enqueue_script_for_element( $element ) {
	if ( juste_avis_is_rest_request() ) {
		return;
	}

	if ( 'reviews' === $element ) {
		wp_enqueue_script( 'juste-avis-testimonials' );
	} elseif ( 'review-button' === $element ) {
		wp_enqueue_script( 'juste-avis-review-button' );
	}
}

/**
 * Resolve the connection for a block, honoring its embed code override.
 *
 * @param  array<string, mixed> $attributes  Block attributes.
 * @return array<string, mixed>|null Null when no connection can be used; error key for editor notice.
 */
function juste_avis_resolve_block_connection( $attributes ) {
	$connection = juste_avis_get_saved_connection();
	$override   = isset( $attributes['embedCode'] ) && is_string( $attributes['embedCode'] ) ? trim( $attributes['embedCode'] ) : '';

	if ( '' === $override ) {
		return array(
			'connection' => $connection,
			'error'      => '',
		);
	}

	$parsed = juste_avis_parse_embed_snippet( $override );
	if ( empty( $parsed['ok'] ) ) {
		return array(
			'connection' => null,
			'error'      => isset( $parsed['error'] ) ? (string) $parsed['error'] : 'invalid_embed_code',
		);
	}

	return array(
		'connection' => $parsed['connection'],
		'error'      => '',
	);
}

/**
 * Render a block element from the shared renderer.
 *
 * @param  string               $element  Element key.
 * @param  array<string, mixed> $attributes  Block attributes.
 * @return string
 */
function juste_avis_render_block_element( $element, $attributes ) {
	$resolved = juste_avis_resolve_block_connection( $attributes );

	if ( '' !== $resolved['error'] ) {
		if ( juste_avis_is_rest_request() && current_user_can( 'edit_posts' ) ) {
			return '<p class="juste-avis-notice">' . esc_html__( 'The embed code in this block is not a valid JusteAvis snippet. Update or clear the embed code override.', 'juste-avis' ) . '</p>';
		}

		return '';
	}

	$html = juste_avis_build_widget_html( $element, $attributes, $resolved['connection'] );
	if ( '' === $html ) {
		return '';
	}

	juste_avis_enqueue_script_for_element( $element );

	// A block-level wrapper lets the theme place the block in its content column.
	return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
}

/**
 * Render the testimonials block.
 *
 * @param  array<string, mixed> $attributes  Block attributes.
 * @return string
 */
function juste_avis_render_reviews_block( $attributes ) {
	return juste_avis_render_block_element( 'reviews', $attributes );
}

/**
 * Render the review button block.
 *
 * @param  array<string, mixed> $attributes  Block attributes.
 * @return string
 */
function juste_avis_render_review_button_block( $attributes ) {
	return juste_avis_render_block_element( 'review-button', $attributes );
}

/**
 * Render a shortcode from the shared renderer and the saved connection.
 *
 * @param  string               $element  Element key.
 * @param  array<string, mixed> $attributes  Shortcode attributes.
 * @param  string               $tag  Shortcode tag.
 * @return string
 */
function juste_avis_render_shortcode_element( $element, $attributes, $tag ) {
	$connection = juste_avis_get_saved_connection();
	if ( null === $connection ) {
		return '';
	}

	$defaults = array();
	foreach ( juste_avis_attributes() as $name => $definition ) {
		if ( in_array( $element, $definition['elements'], true ) ) {
			$defaults[ $name ] = null;
		}
	}

	$atts = shortcode_atts( $defaults, is_array( $attributes ) ? $attributes : array(), $tag );
	$html = juste_avis_build_widget_html( $element, $atts, $connection );

	if ( '' === $html ) {
		return '';
	}

	juste_avis_enqueue_script_for_element( $element );

	return $html;
}

/**
 * Render the [juste_avis_reviews] shortcode.
 *
 * @param  array<string, mixed> $attributes  Shortcode attributes.
 * @return string
 */
function juste_avis_reviews_shortcode( $attributes = array() ) {
	return juste_avis_render_shortcode_element( 'reviews', $attributes, 'juste_avis_reviews' );
}

/**
 * Render the [juste_avis_review_button] shortcode.
 *
 * @param  array<string, mixed> $attributes  Shortcode attributes.
 * @return string
 */
function juste_avis_review_button_shortcode( $attributes = array() ) {
	return juste_avis_render_shortcode_element( 'review-button', $attributes, 'juste_avis_review_button' );
}

/**
 * Build the localized data passed to the block editor script.
 *
 * @return array<string, mixed>
 */
function juste_avis_editor_data() {
	$connection = juste_avis_get_saved_connection();

	return array(
		'attributes'    => juste_avis_attributes(),
		'scripts'       => array(
			'reviews'       => juste_avis_script_url_for_element( 'reviews' ),
			'review-button' => juste_avis_script_url_for_element( 'review-button' ),
		),
		'hasConnection' => null !== $connection,
		'settingsUrl'   => admin_url( 'options-general.php?page=juste-avis' ),
	);
}

/**
 * Add the localized attribute definition to the block editor script.
 *
 * @return void
 */
function juste_avis_enqueue_editor_assets() {
	wp_set_script_translations( 'juste-avis-editor', 'juste-avis' );
	wp_add_inline_script(
		'juste-avis-editor',
		'window.justeAvisWordPress = ' . wp_json_encode( juste_avis_editor_data(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
		'before'
	);
	wp_enqueue_script( 'juste-avis-editor' );
}

add_action( 'init', 'juste_avis_register_assets_and_blocks' );
add_action( 'enqueue_block_editor_assets', 'juste_avis_enqueue_editor_assets' );
