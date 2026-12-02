<?php
/**
 * Lightweight AI Bot & Crawler Tracker.
 *
 * Logs visits from major LLM/AI bots (GPTBot, ClaudeBot, PerplexityBot, etc.)
 * into a dedicated lean table without external scripts or cookies.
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
 * Detects and records AI crawler visits.
 *
 * @since 1.0.0
 */
class Bot_Tracker {

	/**
	 * Known AI crawler user-agent signatures mapped to friendly labels.
	 *
	 * @var array<string, string>
	 */
	private const KNOWN_BOTS = array(
		'GPTBot'              => 'OpenAI (GPTBot)',
		'OAI-SearchBot'       => 'OpenAI Search (OAI-SearchBot)',
		'ChatGPT-User'        => 'ChatGPT User Agent',
		'ClaudeBot'           => 'Anthropic (ClaudeBot)',
		'Claude-Web'          => 'Anthropic (Claude-Web)',
		'anthropic-ai'        => 'Anthropic AI',
		'PerplexityBot'       => 'Perplexity (PerplexityBot)',
		'Perplexity-User'     => 'Perplexity User',
		'Google-Extended'     => 'Google Gemini (Google-Extended)',
		'Applebot-Extended'   => 'Apple Intelligence (Applebot)',
		'Meta-ExternalAgent'  => 'Meta AI',
		'Bytespider'          => 'ByteDance (Bytespider)',
		'CCBot'               => 'Common Crawl (CCBot)',
		'cohere-ai'           => 'Cohere AI',
		'Diffbot'             => 'Diffbot',
	);

	/**
	 * Registers request tracking hook.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_log_visit' ), 0 );
	}

	/**
	 * Returns the database table name.
	 *
	 * @since 1.0.0
	 *
	 * @return string Full table name with WordPress prefix.
	 */
	public static function get_table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'geo_ai_bot_logs';
	}

	/**
	 * Creates the custom bot logs table via dbDelta.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function create_table(): void {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			bot_name varchar(100) NOT NULL,
			user_agent varchar(255) NOT NULL,
			request_path varchar(255) NOT NULL,
			is_markdown tinyint(1) NOT NULL DEFAULT 0,
			hit_count bigint(20) unsigned NOT NULL DEFAULT 1,
			last_seen datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY bot_path_md (bot_name, request_path(150), is_markdown),
			KEY last_seen (last_seen)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Detects if the current request comes from a known AI crawler and logs it.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function maybe_log_visit(): void {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		$settings = geo_ai_kit_get_settings();
		if ( empty( $settings['enable_bot_tracker'] ) ) {
			return;
		}

		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( '' === $ua ) {
			return;
		}

		$detected_bot = self::match_bot( $ua );
		if ( null === $detected_bot ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path        = wp_parse_url( $request_uri, PHP_URL_PATH );
		$path        = is_string( $path ) && '' !== $path ? substr( $path, 0, 255 ) : '/';

		$is_md_param = isset( $_GET['output_format'] ) && 'markdown' === sanitize_key( wp_unslash( $_GET['output_format'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$is_llms     = ( false !== strpos( $path, 'llms.txt' ) || false !== strpos( $path, 'llms-full.txt' ) );
		$is_markdown = ( $is_md_param || $is_llms ) ? 1 : 0;

		self::record_hit( $detected_bot, substr( $ua, 0, 255 ), $path, $is_markdown );
	}

	/**
	 * Matches a User-Agent string against known AI crawlers.
	 *
	 * @since 1.0.0
	 *
	 * @param string $user_agent Raw User-Agent string.
	 * @return string|null Matched bot label or null if not an AI bot.
	 */
	public static function match_bot( string $user_agent ): ?string {
		foreach ( self::KNOWN_BOTS as $signature => $label ) {
			if ( false !== stripos( $user_agent, $signature ) ) {
				return $label;
			}
		}
		return null;
	}

	/**
	 * Upserts a bot visit hit into the database table.
	 *
	 * @since 1.0.0
	 *
	 * @param string $bot_name     Friendly bot name.
	 * @param string $user_agent   Truncated user-agent string.
	 * @param string $request_path Requested URL path.
	 * @param int    $is_markdown  1 if served as Markdown/llms.txt, 0 otherwise.
	 * @return void
	 */
	private static function record_hit( string $bot_name, string $user_agent, string $request_path, int $is_markdown ): void {
		global $wpdb;

		$table = self::get_table_name();
		$now   = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (bot_name, user_agent, request_path, is_markdown, hit_count, last_seen)
				 VALUES (%s, %s, %s, %d, 1, %s)
				 ON DUPLICATE KEY UPDATE
				 hit_count = hit_count + 1,
				 user_agent = VALUES(user_agent),
				 last_seen = VALUES(last_seen)',
				$table,
				$bot_name,
				$user_agent,
				$request_path,
				$is_markdown,
				$now
			)
		);
	}

	/**
	 * Returns aggregated bot visit statistics for the admin dashboard.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, mixed> Summary stats, top bots, and recent paths.
	 */
	public static function get_stats(): array {
		global $wpdb;

		$table = self::get_table_name();

		// Ensure table exists before querying.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
		if ( $exists !== $table ) {
			return array(
				'total_hits'     => 0,
				'markdown_hits'  => 0,
				'unique_bots'    => 0,
				'top_bots'       => array(),
				'recent_entries' => array(),
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$totals = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT COALESCE(SUM(hit_count), 0) AS total_hits,
				        COALESCE(SUM(CASE WHEN is_markdown = 1 THEN hit_count ELSE 0 END), 0) AS markdown_hits,
				        COUNT(DISTINCT bot_name) AS unique_bots
				 FROM %i',
				$table
			),
			ARRAY_A
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$top_bots = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT bot_name, SUM(hit_count) AS hits, MAX(last_seen) AS last_seen
				 FROM %i
				 GROUP BY bot_name
				 ORDER BY hits DESC
				 LIMIT 15',
				$table
			),
			ARRAY_A
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$recent_entries = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT bot_name, request_path, is_markdown, hit_count, last_seen
				 FROM %i
				 ORDER BY last_seen DESC
				 LIMIT 30',
				$table
			),
			ARRAY_A
		);

		return array(
			'total_hits'     => (int) ( $totals['total_hits'] ?? 0 ),
			'markdown_hits'  => (int) ( $totals['markdown_hits'] ?? 0 ),
			'unique_bots'    => (int) ( $totals['unique_bots'] ?? 0 ),
			'top_bots'       => is_array( $top_bots ) ? $top_bots : array(),
			'recent_entries' => is_array( $recent_entries ) ? $recent_entries : array(),
		);
	}

	/**
	 * Truncates all recorded bot logs.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function clear_logs(): void {
		global $wpdb;
		$table = self::get_table_name();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', $table ) );
	}
}
