<?php
/**
 * Pure renderer for the two JusteAvis custom elements.
 *
 * @package JusteAvis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validate and sanitize widget attributes against the single attribute definition.
 *
 * Invalid or unknown values are dropped, never clamped or coerced into another type.
 *
 * @param  string $element  Element key.
 * @param  mixed  $attributes  Raw attributes.
 * @return array<string, string|bool>
 */
function juste_avis_sanitize_attributes( $element, $attributes ) {
	if ( ! is_array( $attributes ) ) {
		return array();
	}

	$definitions = juste_avis_attributes();
	$clean       = array();

	foreach ( $definitions as $name => $definition ) {
		if ( ! in_array( $element, $definition['elements'], true ) || ! array_key_exists( $name, $attributes ) ) {
			continue;
		}

		$raw = $attributes[ $name ];
		if ( null === $raw ) {
			continue;
		}

		switch ( $definition['type'] ) {
			case 'enum':
				if ( ! is_string( $raw ) && ! is_int( $raw ) ) {
					continue 2;
				}

				$value = (string) $raw;
				if ( ! in_array( $value, $definition['values'], true ) ) {
					continue 2;
				}

				$clean[ $name ] = $value;
				break;

			case 'integer':
				if ( is_int( $raw ) || is_float( $raw ) ) {
					$value = (string) $raw;
				} elseif ( is_string( $raw ) ) {
					$value = trim( $raw );
				} else {
					continue 2;
				}

				if ( preg_match( '/^[1-9][0-9]*$/', $value ) !== 1 ) {
					continue 2;
				}

				$number = (int) $value;
				if ( $number < $definition['min'] || $number > $definition['max'] ) {
					continue 2;
				}

				$clean[ $name ] = (string) $number;
				break;

			case 'boolean':
				if ( true === $raw || 1 === $raw || '1' === $raw || 'true' === $raw || 'on' === $raw || 'yes' === $raw || '' === $raw ) {
					$clean[ $name ] = true;
				}
				break;

			case 'color':
				if ( ! is_string( $raw ) ) {
					continue 2;
				}

				$value = strtolower( trim( $raw ) );
				if ( preg_match( '/^#[0-9a-f]{6}$/', $value ) !== 1 ) {
					continue 2;
				}

				$clean[ $name ] = $value;
				break;

			case 'text':
				if ( ! is_string( $raw ) ) {
					continue 2;
				}

				$value = trim( $raw );
				if ( '' === $value ) {
					continue 2;
				}

				$clean[ $name ] = $value;
				break;
		}
	}

	return $clean;
}

/**
 * Build the custom element HTML for a valid connection and sanitized attributes.
 *
 * @param  string $element  Element key.
 * @param  mixed  $attributes  Raw attributes.
 * @param  mixed  $connection  Connection array.
 * @return string Empty when the connection or element is invalid.
 */
function juste_avis_build_widget_html( $element, $attributes, $connection ) {
	if ( ! in_array( $element, array( 'reviews', 'review-button' ), true ) ) {
		return '';
	}

	$connection = juste_avis_normalize_connection( $connection );
	if ( null === $connection ) {
		return '';
	}

	$tag   = 'reviews' === $element ? 'juste-avis-testimonials' : 'juste-avis-review-button';
	$attrs = array();

	if ( 'reviews' === $element ) {
		$feed_url = juste_avis_feed_url( $connection );
		if ( '' === $feed_url ) {
			return '';
		}

		$attrs['feed-url']  = $feed_url;
		$attrs['widget-id'] = $connection['widget_id'];
	} else {
		$review_url = juste_avis_write_review_url( $connection );
		if ( '' === $review_url ) {
			return '';
		}

		$attrs['write-review-url'] = $review_url;
	}

	foreach ( juste_avis_sanitize_attributes( $element, $attributes ) as $name => $value ) {
		$attrs[ $name ] = $value;
	}

	$html = '<' . $tag;
	foreach ( $attrs as $name => $value ) {
		if ( true === $value ) {
			$html .= ' ' . $name;
		} else {
			$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
	}

	return $html . '></' . $tag . '>';
}
