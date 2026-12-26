<?php
/**
 * Plugin Name: JusteAvis Testimonials
 * Plugin URI: https://justeavis.com/
 * Description: Embed JusteAvis testimonial widgets and review buttons as blocks or shortcodes.
 * Version: 0.1.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: JusteAvis
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: juste-avis
 *
 * @package JusteAvis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'JUSTE_AVIS_SCRIPT_ORIGIN' ) ) {
	define( 'JUSTE_AVIS_SCRIPT_ORIGIN', 'https://justeavis.com' );
}

define( 'JUSTE_AVIS_PLUGIN_VERSION', '0.1.0' );
define( 'JUSTE_AVIS_PLUGIN_FILE', __FILE__ );
define( 'JUSTE_AVIS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once __DIR__ . '/includes/connection.php';
require_once __DIR__ . '/includes/attributes.php';
require_once __DIR__ . '/includes/renderer.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/blocks.php';
