<?php
/**
 * Parsing and validation for pasted JusteAvis embed snippets and connection data.
 *
 * @package JusteAvis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'JUSTE_AVIS_CONNECTION_OPTION' ) ) {
	define( 'JUSTE_AVIS_CONNECTION_OPTION', 'juste_avis_connection' );
}

/**
 * Return the configured script origin, without a trailing slash.
 *
 * JUSTE_AVIS_SCRIPT_ORIGIN can be defined in wp-config.php for testing only, without a port.
 *
 * @return string
 */
function juste_avis_script_origin() {
	$origin = defined( 'JUSTE_AVIS_SCRIPT_ORIGIN' ) ? constant( 'JUSTE_AVIS_SCRIPT_ORIGIN' ) : 'https://justeavis.com';

	if ( ! is_string( $origin ) || trim( $origin ) === '' ) {
		return 'https://justeavis.com';
	}

	return rtrim( trim( $origin ), '/' );
}

/**
 * Return the public widget script URL for an element.
 *
 * @param  string $element  Element key: reviews or review-button.
 * @return string
 */
function juste_avis_script_url_for_element( $element ) {
	$origin = juste_avis_script_origin();
	if ( empty( juste_avis_parse_script_origin( $origin ) ) ) {
		return '';
	}

	if ( 'review-button' === $element ) {
		return $origin . '/widget/juste-avis-review-button.js';
	}

	if ( 'reviews' === $element ) {
		return $origin . '/widget/juste-avis-testimonials.js';
	}

	return '';
}

/**
 * Parse a strict URL: no user info, port, query, fragment or unsafe characters.
 *
 * @param  mixed $url  Raw URL.
 * @return array<string, string>|null
 */
function juste_avis_parse_strict_url( $url ) {
	if ( ! is_string( $url ) ) {
		return null;
	}

	$url = trim( $url );

	if ( '' === $url || strlen( $url ) > 2048 ) {
		return null;
	}

	if ( preg_match( '/[\x00-\x20\x7f"\'<>\\\\`]/', $url ) ) {
		return null;
	}

	if ( strpos( $url, '?' ) !== false || strpos( $url, '#' ) !== false ) {
		return null;
	}

	if ( ! preg_match( '~^(https?)://([^/?#]+)(/[^?#]*)?$~i', $url, $url_parts ) ) {
		return null;
	}

	$scheme    = strtolower( $url_parts[1] );
	$authority = $url_parts[2];

	if ( '' === $authority || strpos( $authority, '@' ) !== false || strpos( $authority, ':' ) !== false ) {
		return null;
	}

	$host = strtolower( $authority );

	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || ! juste_avis_is_valid_host( $host ) ) {
		return null;
	}

	return array(
		'scheme' => $scheme,
		'host'   => $host,
		'path'   => isset( $url_parts[3] ) ? $url_parts[3] : '',
	);
}

/**
 * Parse the configured script origin as an exact scheme://host value.
 *
 * @param  mixed $origin  Configured origin.
 * @return array<string, string>|null
 */
function juste_avis_parse_script_origin( $origin ) {
	$parts = juste_avis_parse_strict_url( $origin );

	if ( null === $parts || '' !== $parts['path'] ) {
		return null;
	}

	return $parts;
}

/**
 * Validate a workspace host name.
 *
 * @param  string $host  Host name.
 * @return bool
 */
function juste_avis_is_valid_host( $host ) {
	if ( ! is_string( $host ) || '' === $host || strlen( $host ) > 253 ) {
		return false;
	}

	return preg_match( '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/i', $host ) === 1;
}

/**
 * Validate a widget ULID. JusteAvis issues them in lower case; the case is kept as pasted.
 *
 * @param  mixed $value  Candidate ULID.
 * @return bool
 */
function juste_avis_is_ulid( $value ) {
	return is_string( $value ) && preg_match( '/^[0-9A-HJKMNP-TV-Z]{26}$/iD', $value ) === 1;
}

/**
 * Validate the script URL against the configured script origin and element path.
 *
 * @param  string      $url  Script URL from the pasted code.
 * @param  string      $element  Element key.
 * @param  string|null $origin  Optional script origin override.
 * @return string Empty on success, error code otherwise.
 */
function juste_avis_validate_script_url( $url, $element, $origin = null ) {
	$parts = juste_avis_parse_strict_url( $url );
	if ( null === $parts ) {
		return 'invalid_script_url';
	}

	$origin_parts = juste_avis_parse_script_origin( null === $origin ? juste_avis_script_origin() : $origin );
	if ( null === $origin_parts ) {
		return 'invalid_script_url';
	}

	if ( $parts['scheme'] !== $origin_parts['scheme'] || $parts['host'] !== $origin_parts['host'] ) {
		return 'wrong_script_host';
	}

	$expected_path = 'review-button' === $element ? '/widget/juste-avis-review-button.js' : '/widget/juste-avis-testimonials.js';

	if ( $parts['path'] !== $expected_path ) {
		return 'invalid_script_path';
	}

	return '';
}

/**
 * Extract quoted HTML attributes from a tag's attribute string.
 *
 * @param  string $attribute_text  Attribute string.
 * @return array<string, string>|null Null when an attribute is duplicated.
 */
function juste_avis_parse_tag_attributes( $attribute_text ) {
	$attributes = array();

	if ( ! preg_match_all( '/([a-zA-Z0-9_-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/', $attribute_text, $matches, PREG_SET_ORDER ) ) {
		return $attributes;
	}

	foreach ( $matches as $match ) {
		$name  = strtolower( $match[1] );
		$value = isset( $match[2] ) && '' !== $match[2] ? $match[2] : ( isset( $match[3] ) ? $match[3] : '' );

		if ( array_key_exists( $name, $attributes ) ) {
			return null;
		}

		$attributes[ $name ] = $value;
	}

	return $attributes;
}

/**
 * Make a parser error result.
 *
 * @param  string $code  Error code.
 * @return array<string, mixed>
 */
function juste_avis_connection_error( $code ) {
	return array(
		'ok'    => false,
		'error' => $code,
	);
}

/**
 * Parse and validate an embed snippet copied from the JusteAvis widget editor.
 *
 * Accepts either the testimonials widget snippet (linked or standalone) or the
 * review button snippet. Only the parsed workspace host and widget ID are kept.
 *
 * @param  mixed       $snippet  Raw pasted embed code.
 * @param  string|null $origin  Optional script origin override.
 * @return array<string, mixed>
 */
function juste_avis_parse_embed_snippet( $snippet, $origin = null ) {
	if ( ! is_string( $snippet ) ) {
		return juste_avis_connection_error( 'empty' );
	}

	// Text copied from a rendered page or a word processor carries HTML entities or curly quotes.
	$snippet = html_entity_decode( $snippet, ENT_QUOTES, 'UTF-8' );
	$snippet = str_replace( array( '“', '”', '„', '‘', '’' ), array( '"', '"', '"', "'", "'" ), $snippet );
	$snippet = trim( $snippet );
	if ( '' === $snippet ) {
		return juste_avis_connection_error( 'empty' );
	}

	$testimonials_matches = array();
	$button_matches       = array();
	preg_match_all( '/<juste-avis-testimonials\b([^>]*)>/i', $snippet, $testimonials_matches, PREG_SET_ORDER );
	preg_match_all( '/<juste-avis-review-button\b([^>]*)>/i', $snippet, $button_matches, PREG_SET_ORDER );

	$element = '';
	$tag     = '';
	if ( count( $testimonials_matches ) === 1 && count( $button_matches ) === 0 ) {
		$element = 'reviews';
		$tag     = $testimonials_matches[0][1];
	} elseif ( count( $button_matches ) === 1 && count( $testimonials_matches ) === 0 ) {
		$element = 'review-button';
		$tag     = $button_matches[0][1];
	} elseif ( count( $testimonials_matches ) === 0 && count( $button_matches ) === 0 ) {
		return juste_avis_connection_error( 'missing_element' );
	} else {
		return juste_avis_connection_error( 'multiple_elements' );
	}

	$script_tags = array();
	if ( preg_match_all( '/<script\b[^>]*>/i', $snippet, $script_tags, PREG_SET_ORDER ) !== 1 ) {
		return juste_avis_connection_error( 'missing_script' );
	}

	$src_matches = array();
	if ( ! preg_match( '/\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $script_tags[0][0], $src_matches ) ) {
		return juste_avis_connection_error( 'invalid_script_url' );
	}

	$script_src = isset( $src_matches[1] ) && '' !== $src_matches[1] ? $src_matches[1] : ( isset( $src_matches[2] ) ? $src_matches[2] : '' );
	$script_err = juste_avis_validate_script_url( $script_src, $element, $origin );
	if ( '' !== $script_err ) {
		return juste_avis_connection_error( $script_err );
	}

	$attributes = juste_avis_parse_tag_attributes( $tag );
	if ( null === $attributes ) {
		return juste_avis_connection_error( 'invalid_attributes' );
	}

	if ( 'reviews' === $element ) {
		if ( ! isset( $attributes['feed-url'] ) || trim( $attributes['feed-url'] ) === '' ) {
			return juste_avis_connection_error( 'missing_feed_url' );
		}

		$feed_parts = juste_avis_parse_strict_url( $attributes['feed-url'] );
		if ( null === $feed_parts || 'https' !== $feed_parts['scheme'] ) {
			return juste_avis_connection_error( 'invalid_feed_url' );
		}

		if ( preg_match( '/^\/api\/v1\/widgets\/([0-9A-HJKMNP-TV-Z]{26})\/testimonials$/iD', $feed_parts['path'], $feed_path_match ) !== 1 ) {
			return juste_avis_connection_error( 'invalid_feed_path' );
		}

		$feed_widget_id = $feed_path_match[1];

		if ( array_key_exists( 'widget-id', $attributes ) ) {
			if ( ! juste_avis_is_ulid( $attributes['widget-id'] ) ) {
				return juste_avis_connection_error( 'invalid_widget_id' );
			}

			if ( 0 !== strcasecmp( $attributes['widget-id'], $feed_widget_id ) ) {
				return juste_avis_connection_error( 'widget_id_mismatch' );
			}
		}

		return array(
			'ok'         => true,
			'connection' => array(
				'host'      => $feed_parts['host'],
				'widget_id' => $feed_widget_id,
			),
		);
	}

	if ( ! isset( $attributes['write-review-url'] ) || trim( $attributes['write-review-url'] ) === '' ) {
		return juste_avis_connection_error( 'missing_write_review_url' );
	}

	$review_parts = juste_avis_parse_strict_url( $attributes['write-review-url'] );
	if ( null === $review_parts || 'https' !== $review_parts['scheme'] ) {
		return juste_avis_connection_error( 'invalid_write_review_url' );
	}

	if ( preg_match( '/^\/w\/([0-9A-HJKMNP-TV-Z]{26})$/iD', $review_parts['path'], $review_path_match ) !== 1 ) {
		return juste_avis_connection_error( 'invalid_write_review_path' );
	}

	return array(
		'ok'         => true,
		'connection' => array(
			'host'      => $review_parts['host'],
			'widget_id' => $review_path_match[1],
		),
	);
}

/**
 * Normalize and validate a stored connection array.
 *
 * @param  mixed $connection  Candidate connection.
 * @return array<string, string>|null
 */
function juste_avis_normalize_connection( $connection ) {
	if ( ! is_array( $connection ) || ! isset( $connection['host'], $connection['widget_id'] ) ) {
		return null;
	}

	if ( ! is_string( $connection['host'] ) || ! is_string( $connection['widget_id'] ) ) {
		return null;
	}

	$host = strtolower( trim( $connection['host'] ) );
	if ( ! juste_avis_is_valid_host( $host ) || ! juste_avis_is_ulid( $connection['widget_id'] ) ) {
		return null;
	}

	return array(
		'host'      => $host,
		'widget_id' => $connection['widget_id'],
	);
}

/**
 * Build the widget feed URL from a stored connection.
 *
 * @param  mixed $connection  Connection array.
 * @return string Empty when the connection is invalid.
 */
function juste_avis_feed_url( $connection ) {
	$connection = juste_avis_normalize_connection( $connection );
	if ( null === $connection ) {
		return '';
	}

	return 'https://' . $connection['host'] . '/api/v1/widgets/' . $connection['widget_id'] . '/testimonials';
}

/**
 * Build the write-review landing URL from a stored connection.
 *
 * @param  mixed $connection  Connection array.
 * @return string Empty when the connection is invalid.
 */
function juste_avis_write_review_url( $connection ) {
	$connection = juste_avis_normalize_connection( $connection );
	if ( null === $connection ) {
		return '';
	}

	return 'https://' . $connection['host'] . '/w/' . $connection['widget_id'];
}
