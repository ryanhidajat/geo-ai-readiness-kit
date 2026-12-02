<?php
/**
 * Uninstall handler for GEO & AI-Agent Readiness Kit.
 *
 * @package GeoAIReadinessKit
 * @since 1.0.0
 */

declare( strict_types=1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

delete_option( 'geo_ai_kit_settings' );
delete_transient( 'geo_ai_kit_llms_txt_cache' );
delete_transient( 'geo_ai_kit_llms_full_txt_cache' );

$table_name = $wpdb->prefix . 'geo_ai_bot_logs';
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );
