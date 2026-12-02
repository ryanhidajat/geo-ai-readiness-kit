<?php
/**
 * Plugin Name:       GEO & AI-Agent Readiness Kit
 * Plugin URI:        https://github.com/ryanhidajat/geo-ai-readiness-kit
 * Description:       Make your WordPress site AI-ready for ChatGPT, Claude, Perplexity, and autonomous agents. Auto-generates /llms.txt & /llms-full.txt, serves clean Markdown mirrors (?output_format=markdown & Accept header negotiation), and tracks AI crawler visits.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Dewitech
 * Author URI:        https://kertakoffie.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       geo-ai-agent-readiness-kit
 *
 * @package GeoAIReadinessKit
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GEO_AI_KIT_VERSION', '1.0.0' );
define( 'GEO_AI_KIT_FILE', __FILE__ );
define( 'GEO_AI_KIT_PATH', plugin_dir_path( __FILE__ ) );
define( 'GEO_AI_KIT_URL', plugin_dir_url( __FILE__ ) );
define( 'GEO_AI_KIT_OPTION_KEY', 'geo_ai_kit_settings' );

require_once GEO_AI_KIT_PATH . 'includes/class-markdown-mirror.php';
require_once GEO_AI_KIT_PATH . 'includes/class-llms-txt.php';
require_once GEO_AI_KIT_PATH . 'includes/class-bot-tracker.php';
require_once GEO_AI_KIT_PATH . 'includes/class-rest-api.php';
require_once GEO_AI_KIT_PATH . 'includes/class-settings.php';

/**
 * Returns plugin settings merged with defaults.
 *
 * @since 1.0.0
 *
 * @return array<string, mixed> Plugin settings array.
 */
function geo_ai_kit_get_settings(): array {
	$defaults = array(
		'enable_llms_txt'         => 1,
		'enable_llms_full_txt'    => 1,
		'enable_markdown_mirror'  => 1,
		'enable_accept_header'    => 1,
		'enable_bot_tracker'      => 1,
		'enable_discovery_tags'   => 1,
		'site_ai_summary'         => '',
		'post_types'              => array( 'post', 'page' ),
		'max_llms_items'          => 50,
		'max_llms_full_items'     => 20,
		'link_to_markdown_mirror' => 1,
	);

	$saved = get_option( GEO_AI_KIT_OPTION_KEY, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	return wp_parse_args( $saved, $defaults );
}

/**
 * Boots all plugin modules.
 *
 * @since 1.0.0
 *
 * @return void
 */
function geo_ai_kit_init(): void {
	\GeoAIReadinessKit\Markdown_Mirror::init();
	\GeoAIReadinessKit\LLMs_Txt::init();
	\GeoAIReadinessKit\Bot_Tracker::init();
	\GeoAIReadinessKit\REST_API::init();

	if ( is_admin() ) {
		\GeoAIReadinessKit\Settings::init();
	}
}
add_action( 'plugins_loaded', 'geo_ai_kit_init' );

/**
 * Runs activation tasks: creates DB table, registers rewrite rules, flushes permalinks.
 *
 * @since 1.0.0
 *
 * @return void
 */
function geo_ai_kit_activate(): void {
	\GeoAIReadinessKit\Bot_Tracker::create_table();
	\GeoAIReadinessKit\LLMs_Txt::add_rewrite_rules();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'geo_ai_kit_activate' );

/**
 * Runs deactivation tasks: clears transients and flushes rewrite rules.
 *
 * @since 1.0.0
 *
 * @return void
 */
function geo_ai_kit_deactivate(): void {
	\GeoAIReadinessKit\LLMs_Txt::clear_cache();
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'geo_ai_kit_deactivate' );
