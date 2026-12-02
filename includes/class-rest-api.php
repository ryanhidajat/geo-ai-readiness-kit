<?php
/**
 * REST API Endpoints for AI Agent Discovery & Diagnostics.
 *
 * @package GeoAIReadinessKit
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace GeoAIReadinessKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers public AI readiness manifest and admin stats endpoints.
 *
 * @since 1.0.0
 */
class REST_API {

	/**
	 * Registers REST routes on rest_api_init.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Defines /wp-json/geo-ai/v1/manifest and /wp-json/geo-ai/v1/stats.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function register_routes(): void {
		register_rest_route(
			'geo-ai/v1',
			'/manifest',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_manifest' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'geo-ai/v1',
			'/stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_stats' ),
				'permission_callback' => static function (): bool {
					return current_user_can( 'manage_options' );
				},
			)
		);
	}

	/**
	 * Returns public machine-readable AI readiness manifest for agents.
	 *
	 * @since 1.0.0
	 *
	 * @return \WP_REST_Response Manifest response.
	 */
	public static function get_manifest(): \WP_REST_Response {
		$settings = geo_ai_kit_get_settings();

		return rest_ensure_response(
			array(
				'plugin'     => 'geo-ai-readiness-kit',
				'version'    => GEO_AI_KIT_VERSION,
				'site_name'  => get_bloginfo( 'name' ),
				'site_url'   => home_url( '/' ),
				'summary'    => ! empty( $settings['site_ai_summary'] ) ? $settings['site_ai_summary'] : get_bloginfo( 'description' ),
				'endpoints'  => array(
					'llms_txt'          => ! empty( $settings['enable_llms_txt'] ) ? home_url( '/llms.txt' ) : null,
					'llms_full_txt'     => ! empty( $settings['enable_llms_full_txt'] ) ? home_url( '/llms-full.txt' ) : null,
					'markdown_query'    => ! empty( $settings['enable_markdown_mirror'] ) ? '?output_format=markdown' : null,
					'accept_negotiate'  => ! empty( $settings['enable_accept_header'] ),
				),
				'post_types' => $settings['post_types'],
			)
		);
	}

	/**
	 * Returns AI crawler visit statistics for authenticated administrators.
	 *
	 * @since 1.0.0
	 *
	 * @return \WP_REST_Response Stats response.
	 */
	public static function get_stats(): \WP_REST_Response {
		return rest_ensure_response( Bot_Tracker::get_stats() );
	}
}
