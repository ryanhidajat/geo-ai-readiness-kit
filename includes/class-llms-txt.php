<?php
/**
 * Dynamic /llms.txt and /llms-full.txt generator.
 *
 * Implements the llmstxt.org specification with transient caching and
 * automatic invalidation on post updates.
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
 * Serves /llms.txt and /llms-full.txt virtual endpoints.
 *
 * @since 1.0.0
 */
class LLMs_Txt {

	private const CACHE_KEY_INDEX = 'geo_ai_kit_llms_txt_cache';
	private const CACHE_KEY_FULL  = 'geo_ai_kit_llms_full_txt_cache';
	private const CACHE_TTL       = HOUR_IN_SECONDS * 6;

	/**
	 * Initializes rewrite rules, query vars, request handling, and cache invalidation.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_serve_llms_txt' ), 1 );

		// Invalidate cache when content changes.
		add_action( 'save_post', array( __CLASS__, 'clear_cache' ) );
		add_action( 'deleted_post', array( __CLASS__, 'clear_cache' ) );
		add_action( 'update_option_' . GEO_AI_KIT_OPTION_KEY, array( __CLASS__, 'clear_cache' ) );
	}

	/**
	 * Registers rewrite rules for /llms.txt and /llms-full.txt.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function add_rewrite_rules(): void {
		add_rewrite_rule( '^llms\.txt$', 'index.php?geo_ai_llms=index', 'top' );
		add_rewrite_rule( '^llms-full\.txt$', 'index.php?geo_ai_llms=full', 'top' );
	}

	/**
	 * Registers custom query var for llms.txt routing.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, string> $vars Existing query vars.
	 * @return array<int, string> Updated query vars.
	 */
	public static function register_query_vars( array $vars ): array {
		$vars[] = 'geo_ai_llms';
		return $vars;
	}

	/**
	 * Serves /llms.txt or /llms-full.txt when requested.
	 *
	 * Also supports plain path fallback even before permalinks are flushed.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function maybe_serve_llms_txt(): void {
		$mode = get_query_var( 'geo_ai_llms' );

		if ( empty( $mode ) && ! empty( $_SERVER['REQUEST_URI'] ) ) {
			$path = wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
			$path = is_string( $path ) ? trim( $path, '/' ) : '';
			$home_path = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );

			if ( '' !== $home_path && 0 === strpos( $path, $home_path . '/' ) ) {
				$path = substr( $path, strlen( $home_path ) + 1 );
			}

			if ( 'llms.txt' === $path ) {
				$mode = 'index';
			} elseif ( 'llms-full.txt' === $path ) {
				$mode = 'full';
			}
		}

		if ( 'index' !== $mode && 'full' !== $mode ) {
			return;
		}

		$settings = geo_ai_kit_get_settings();

		if ( 'index' === $mode && empty( $settings['enable_llms_txt'] ) ) {
			return;
		}
		if ( 'full' === $mode && empty( $settings['enable_llms_full_txt'] ) ) {
			return;
		}

		$output = ( 'full' === $mode ) ? self::generate_full_txt( $settings ) : self::generate_index_txt( $settings );

		status_header( 200 );
		header( 'Content-Type: text/plain; charset=' . get_bloginfo( 'charset' ) );
		header( 'X-Robots-Tag: noindex' );
		header( 'X-GEO-AI-Kit: ' . GEO_AI_KIT_VERSION );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $output;
		exit;
	}

	/**
	 * Generates the concise /llms.txt directory index.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string Generated llms.txt content.
	 */
	public static function generate_index_txt( array $settings ): string {
		$cached = get_transient( self::CACHE_KEY_INDEX );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}

		$site_name = get_bloginfo( 'name' );
		$summary   = ! empty( $settings['site_ai_summary'] ) ? (string) $settings['site_ai_summary'] : get_bloginfo( 'description' );
		$post_types = isset( $settings['post_types'] ) && is_array( $settings['post_types'] ) ? $settings['post_types'] : array( 'post', 'page' );
		$limit     = max( 1, min( 200, (int) ( $settings['max_llms_items'] ?? 50 ) ) );
		$use_md    = ! empty( $settings['link_to_markdown_mirror'] ) && ! empty( $settings['enable_markdown_mirror'] );

		$lines   = array();
		$lines[] = '# ' . $site_name;
		$lines[] = '';

		if ( '' !== trim( $summary ) ) {
			$lines[] = '> ' . trim( $summary );
			$lines[] = '';
		}

		$lines[] = 'Site URL: ' . home_url( '/' );
		if ( ! empty( $settings['enable_llms_full_txt'] ) ) {
			$lines[] = 'Full Context: ' . home_url( '/llms-full.txt' );
		}
		$lines[] = '';

		foreach ( $post_types as $post_type ) {
			$pt_obj = get_post_type_object( $post_type );
			if ( ! $pt_obj || ! $pt_obj->public ) {
				continue;
			}

			$query = new \WP_Query(
				array(
					'post_type'              => $post_type,
					'post_status'            => 'publish',
					'posts_per_page'         => $limit,
					'orderby'                => 'date',
					'order'                  => 'DESC',
					'has_password'           => false,
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);

			if ( ! $query->have_posts() ) {
				continue;
			}

			$lines[] = '## ' . $pt_obj->labels->name;
			$lines[] = '';

			foreach ( $query->posts as $post ) {
				if ( ! ( $post instanceof \WP_Post ) ) {
					continue;
				}
				$title   = wp_strip_all_tags( get_the_title( $post ) );
				$url     = get_permalink( $post );
				if ( $use_md ) {
					$url = add_query_arg( 'output_format', 'markdown', $url );
				}
				$excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 24, '...' );
				$excerpt = preg_replace( '/\s+/', ' ', trim( $excerpt ) );

				$entry = "- [{$title}]({$url})";
				if ( ! empty( $excerpt ) ) {
					$entry .= ': ' . $excerpt;
				}
				$lines[] = $entry;
			}

			$lines[] = '';
		}

		$output = implode( "\n", $lines );
		set_transient( self::CACHE_KEY_INDEX, $output, self::CACHE_TTL );

		return $output;
	}

	/**
	 * Generates /llms-full.txt containing full Markdown content of recent posts.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string Generated llms-full.txt content.
	 */
	public static function generate_full_txt( array $settings ): string {
		$cached = get_transient( self::CACHE_KEY_FULL );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}

		$site_name  = get_bloginfo( 'name' );
		$summary    = ! empty( $settings['site_ai_summary'] ) ? (string) $settings['site_ai_summary'] : get_bloginfo( 'description' );
		$post_types = isset( $settings['post_types'] ) && is_array( $settings['post_types'] ) ? $settings['post_types'] : array( 'post', 'page' );
		$limit      = max( 1, min( 50, (int) ( $settings['max_llms_full_items'] ?? 20 ) ) );

		$lines   = array();
		$lines[] = '# ' . $site_name . ' — Full Context';
		$lines[] = '';
		if ( '' !== trim( $summary ) ) {
			$lines[] = '> ' . trim( $summary );
			$lines[] = '';
		}
		$lines[] = '---';
		$lines[] = '';

		$query = new \WP_Query(
			array(
				'post_type'      => $post_types,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'has_password'   => false,
				'no_found_rows'  => true,
			)
		);

		foreach ( $query->posts as $post ) {
			if ( ! ( $post instanceof \WP_Post ) ) {
				continue;
			}
			$lines[] = Markdown_Mirror::render_post_markdown( $post );
			$lines[] = '---';
			$lines[] = '';
		}

		$output = implode( "\n", $lines );
		set_transient( self::CACHE_KEY_FULL, $output, self::CACHE_TTL );

		return $output;
	}

	/**
	 * Clears cached llms.txt and llms-full.txt transients.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function clear_cache(): void {
		delete_transient( self::CACHE_KEY_INDEX );
		delete_transient( self::CACHE_KEY_FULL );
	}
}
