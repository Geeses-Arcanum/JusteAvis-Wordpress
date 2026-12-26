<?php
/**
 * Settings page and connection storage.
 *
 * @package JusteAvis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the Settings > JusteAvis page.
 *
 * @return void
 */
function juste_avis_add_settings_page() {
	add_options_page(
		__( 'JusteAvis', 'juste-avis' ),
		__( 'JusteAvis', 'juste-avis' ),
		'manage_options',
		'juste-avis',
		'juste_avis_render_settings_page'
	);
}

/**
 * Register the connection setting and its single textarea field.
 *
 * @return void
 */
function juste_avis_register_settings() {
	register_setting(
		'juste_avis_settings',
		JUSTE_AVIS_CONNECTION_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'juste_avis_sanitize_connection_setting',
			'default'           => array(),
		)
	);

	add_settings_section(
		'juste_avis_connection',
		__( 'Widget connection', 'juste-avis' ),
		'juste_avis_render_connection_section',
		'juste_avis_settings'
	);

	add_settings_field(
		'juste_avis_embed_code',
		__( 'Embed code', 'juste-avis' ),
		'juste_avis_render_embed_code_field',
		'juste_avis_settings',
		'juste_avis_connection',
		array(
			'label_for' => 'juste-avis-embed-code',
		)
	);
}

/**
 * Map parser error codes to a clear settings-page message.
 *
 * @param  string $code  Parser error code.
 * @return string
 */
function juste_avis_connection_error_message( $code ) {
	switch ( $code ) {
		case 'widget_id_mismatch':
		case 'invalid_widget_id':
		case 'missing_feed_url':
		case 'invalid_feed_url':
		case 'invalid_feed_path':
		case 'missing_write_review_url':
		case 'invalid_write_review_url':
		case 'invalid_write_review_path':
			return __( 'The workspace address or widget ID in this embed code is not valid. Paste the complete snippet copied from the JusteAvis widget editor.', 'juste-avis' );
		case 'wrong_script_host':
		case 'invalid_script_path':
		case 'invalid_script_url':
		case 'missing_script':
		case 'missing_element':
		case 'multiple_elements':
		case 'invalid_attributes':
		default:
			return __( 'This is not a valid JusteAvis embed code. Paste the complete snippet copied from the JusteAvis widget editor.', 'juste-avis' );
	}
}

/**
 * Validate and sanitize the pasted embed code before storing the connection.
 *
 * A bad paste keeps the existing connection and records a clear error notice.
 *
 * @param  mixed $value  Submitted setting value.
 * @return array<string, string>|false
 */
function juste_avis_sanitize_connection_setting( $value ) {
	$old_value = get_option( JUSTE_AVIS_CONNECTION_OPTION, false );
	$old       = juste_avis_normalize_connection( $old_value );
	$fallback  = null === $old ? false : $old;

	// WordPress sanitizes twice when it first creates the option: the second pass gets this result.
	$parsed_before = juste_avis_normalize_connection( $value );
	if ( null !== $parsed_before ) {
		return $parsed_before;
	}

	if ( ! is_array( $value ) || ! isset( $value['embed_code'] ) || ! is_string( $value['embed_code'] ) ) {
		return $fallback;
	}

	$embed_code = trim( $value['embed_code'] );
	if ( '' === $embed_code ) {
		add_settings_error(
			JUSTE_AVIS_CONNECTION_OPTION,
			'juste_avis_empty_embed_code',
			__( 'Paste an embed code to connect or change the widget.', 'juste-avis' ),
			'error'
		);

		return $fallback;
	}

	$parsed = juste_avis_parse_embed_snippet( $embed_code );
	if ( empty( $parsed['ok'] ) ) {
		add_settings_error(
			JUSTE_AVIS_CONNECTION_OPTION,
			'juste_avis_invalid_embed_code',
			juste_avis_connection_error_message( $parsed['error'] ),
			'error'
		);

		return $fallback;
	}

	add_settings_error(
		JUSTE_AVIS_CONNECTION_OPTION,
		'juste_avis_connection_saved',
		__( 'JusteAvis connection saved.', 'juste-avis' ),
		'success'
	);

	return $parsed['connection'];
}

/**
 * Render the connection section description.
 *
 * @return void
 */
function juste_avis_render_connection_section() {
	echo '<p>' . esc_html__( 'Paste the embed code copied from the JusteAvis widget editor. Both the testimonials widget snippet and the review button snippet are accepted. Only the workspace host and widget ID are stored.', 'juste-avis' ) . '</p>';
}

/**
 * Render the embed code textarea.
 *
 * @param  array<string, mixed> $args  Field arguments.
 * @return void
 */
function juste_avis_render_embed_code_field( $args = array() ) {
	$field_id = isset( $args['label_for'] ) ? $args['label_for'] : 'juste-avis-embed-code';
	?>
	<textarea id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( JUSTE_AVIS_CONNECTION_OPTION ); ?>[embed_code]" rows="5" class="large-text code" aria-describedby="juste-avis-embed-code-description"></textarea>
	<p class="description" id="juste-avis-embed-code-description"><?php esc_html_e( 'The connection is the default for every JusteAvis block and shortcode. A block can override it with its own embed code.', 'juste-avis' ); ?></p>
	<?php
}

/**
 * Render the Settings > JusteAvis page.
 *
 * @return void
 */
function juste_avis_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$connection = juste_avis_normalize_connection( get_option( JUSTE_AVIS_CONNECTION_OPTION, array() ) );
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<p><?php esc_html_e( 'Connect this site to JusteAvis by pasting an embed code from the JusteAvis widget editor.', 'juste-avis' ); ?></p>
		<?php if ( null !== $connection ) { ?>
			<p>
			<?php
			/* translators: %s: JusteAvis workspace host name. */
			echo esc_html( sprintf( __( 'Connected workspace: %s', 'juste-avis' ), $connection['host'] ) );
			?>
			</p>
			<p>
			<?php
			/* translators: %s: JusteAvis widget identifier. */
			echo esc_html( sprintf( __( 'Widget ID: %s', 'juste-avis' ), $connection['widget_id'] ) );
			?>
			</p>
		<?php } else { ?>
			<p><?php esc_html_e( 'No JusteAvis connection is saved yet.', 'juste-avis' ); ?></p>
		<?php } ?>
		<form method="post" action="options.php">
			<?php
			settings_fields( 'juste_avis_settings' );
			do_settings_sections( 'juste_avis_settings' );
			submit_button( __( 'Save connection', 'juste-avis' ) );
			?>
		</form>
	</div>
	<?php
}

add_action( 'admin_menu', 'juste_avis_add_settings_page' );
add_action( 'admin_init', 'juste_avis_register_settings' );
