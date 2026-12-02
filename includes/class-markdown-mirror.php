<?php
/**
 * Clean Markdown Mirror & Discovery Layer.
 *
 * Serves singular posts/pages as text/markdown via ?output_format=markdown
 * or HTTP Accept: text/markdown content negotiation, aligned with WordPress/ai.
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
 * Handles Markdown rendering, negotiation, and HTML autodiscovery tags.
 *
 * @since 1.0.0
 */
class Markdown_Mirror {

	/**
	 * Registers hooks for discovery links and template redirect negotiation.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'wp_head', array( __CLASS__, 'render_discovery_links' ), 5 );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_serve_markdown' ), 1 );
	}

	/**
	 * Outputs machine-readable discovery tags in document head.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function render_discovery_links(): void {
		$settings = geo_ai_kit_get_settings();
		if ( empty( $settings['enable_discovery_tags'] ) ) {
			return;
		}

		if ( ! empty( $settings['enable_llms_txt'] ) ) {
			echo '<link rel="llms-txt" href="' . esc_url( home_url( '/llms.txt' ) ) . "\" />\n";
		}

		if ( ! empty( $settings['enable_markdown_mirror'] ) && is_singular() && ! post_password_required() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post && self::is_allowed_post_type( $post->post_type, $settings ) ) {
				$markdown_url = add_query_arg( 'output_format', 'markdown', get_permalink( $post ) );
				echo '<link rel="alternate" type="text/markdown" title="' . esc_attr( get_the_title( $post ) ) . ' (Markdown)" href="' . esc_url( $markdown_url ) . "\" />\n";
			}
		}
	}

	/**
	 * Intercepts singular requests requesting Markdown via query param or Accept header.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function maybe_serve_markdown(): void {
		$settings = geo_ai_kit_get_settings();
		if ( empty( $settings['enable_markdown_mirror'] ) ) {
			return;
		}

		if ( ! is_singular() || post_password_required() ) {
			return;
		}

		$is_query_param = isset( $_GET['output_format'] ) && 'markdown' === sanitize_key( wp_unslash( $_GET['output_format'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$prefers_md     = false;

		if ( ! empty( $settings['enable_accept_header'] ) && ! empty( $_SERVER['HTTP_ACCEPT'] ) ) {
			$accept     = sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) );
			$prefers_md = self::accept_header_prefers_markdown( $accept );
		}

		if ( ! $is_query_param && ! $prefers_md ) {
			return;
		}

		$post = get_queried_object();
		if ( ! ( $post instanceof \WP_Post ) || 'publish' !== $post->post_status ) {
			return;
		}

		if ( ! self::is_allowed_post_type( $post->post_type, $settings ) ) {
			return;
		}

		$markdown = self::render_post_markdown( $post );

		status_header( 200 );
		header( 'Content-Type: text/markdown; charset=' . get_bloginfo( 'charset' ) );
		header( 'X-Robots-Tag: noindex' );
		header( 'X-GEO-AI-Kit: ' . GEO_AI_KIT_VERSION );
		header( 'Vary: Accept' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $markdown;
		exit;
	}

	/**
	 * Builds a structured Markdown document for a single post.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_Post $post The post object to render.
	 * @return string Structured Markdown output.
	 */
	public static function render_post_markdown( \WP_Post $post ): string {
		$title   = wp_strip_all_tags( get_the_title( $post ) );
		$url     = get_permalink( $post );
		$date    = get_the_date( 'Y-m-d', $post );
		$updated = get_the_modified_date( 'Y-m-d', $post );
		$author  = get_the_author_meta( 'display_name', (int) $post->post_author );

		$raw_html = apply_filters( 'the_content', $post->post_content );
		$body_md  = self::html_to_markdown( (string) $raw_html );

		$lines   = array();
		$lines[] = '# ' . $title;
		$lines[] = '';
		$lines[] = '- **URL:** ' . $url;
		$lines[] = '- **Published:** ' . $date;
		$lines[] = '- **Modified:** ' . $updated;
		$lines[] = '- **Author:** ' . $author;

		$categories = get_the_category( $post->ID );
		if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
			$cat_names = wp_list_pluck( $categories, 'name' );
			$lines[]   = '- **Categories:** ' . implode( ', ', $cat_names );
		}

		$lines[] = '';
		$lines[] = '---';
		$lines[] = '';
		$lines[] = $body_md;

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Converts WordPress block/post HTML into clean, readable Markdown.
	 *
	 * @since 1.0.0
	 *
	 * @param string $html Input HTML string.
	 * @return string Clean Markdown string.
	 */
	public static function html_to_markdown( string $html ): string {
		// Remove script and style blocks completely.
		$md = preg_replace( '/<(script|style|noscript)[^>]*>.*?<\/\1>/si', '', $html );
		if ( null === $md ) {
			$md = $html;
		}

		// Code blocks (<pre><code>...</code></pre>).
		$md = preg_replace_callback(
			'/<pre[^>]*>\s*<code[^>]*>(.*?)<\/code>\s*<\/pre>/si',
			static function ( array $matches ): string {
				$code = html_entity_decode( wp_strip_all_tags( $matches[1] ), ENT_QUOTES, 'UTF-8' );
				return "\n```\n" . trim( $code ) . "\n```\n\n";
			},
			$md
		);

		// Inline code.
		$md = preg_replace( '/<code[^>]*>(.*?)<\/code>/si', '`$1`', (string) $md );

		// Headings h1-h6.
		for ( $level = 6; $level >= 1; $level-- ) {
			$hashes = str_repeat( '#', $level );
			$md     = preg_replace(
				'/<h' . $level . '[^>]*>(.*?)<\/h' . $level . '>/si',
				"\n{$hashes} $1\n\n",
				(string) $md
			);
		}

		// Images with alt text.
		$md = preg_replace_callback(
			'/<img[^>]+>/i',
			static function ( array $matches ): string {
				$tag = $matches[0];
				$src = '';
				$alt = '';
				if ( preg_match( '/src=["\']([^"\']+)["\']/i', $tag, $m ) ) {
					$src = $m[1];
				}
				if ( preg_match( '/alt=["\']([^"\']*)["\']/i', $tag, $m ) ) {
					$alt = $m[1];
				}
				return '' !== $src ? "![{$alt}]({$src})" : '';
			},
			(string) $md
		);

		// Links.
		$md = preg_replace( '/<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/si', '[$2]($1)', (string) $md );

		// Bold & Italic.
		$md = preg_replace( '/<(strong|b)[^>]*>(.*?)<\/\1>/si', '**$2**', (string) $md );
		$md = preg_replace( '/<(em|i)[^>]*>(.*?)<\/\1>/si', '*$2*', (string) $md );

		// Blockquotes.
		$md = preg_replace_callback(
			'/<blockquote[^>]*>(.*?)<\/blockquote>/si',
			static function ( array $matches ): string {
				$inner = trim( wp_strip_all_tags( $matches[1] ) );
				$lines = preg_split( '/\r\n|\r|\n/', $inner );
				if ( ! is_array( $lines ) ) {
					return "> {$inner}\n\n";
				}
				$quoted = array_map(
					static function ( string $line ): string {
						return '> ' . trim( $line );
					},
					array_filter( $lines, static fn( string $l ): bool => '' !== trim( $l ) )
				);
				return "\n" . implode( "\n", $quoted ) . "\n\n";
			},
			(string) $md
		);

		// List items & horizontal rules.
		$md = preg_replace( '/<li[^>]*>(.*?)<\/li>/si', "- $1\n", (string) $md );
		$md = preg_replace( '/<hr[^>]*\/?>/i', "\n---\n\n", (string) $md );
		$md = preg_replace( '/<br[^>]*\/?>/i', "  \n", (string) $md );
		$md = preg_replace( '/<\/(p|div|ul|ol|section|article|figure)>/i', "\n\n", (string) $md );

		// Strip remaining HTML tags and decode entities.
		$md = wp_strip_all_tags( (string) $md, false );
		$md = html_entity_decode( $md, ENT_QUOTES, 'UTF-8' );

		// Normalize excessive blank lines.
		$md = preg_replace( "/\n{3,}/", "\n\n", $md );

		return trim( (string) $md );
	}

	/**
	 * Checks whether the Accept header explicitly prefers text/markdown over text/html.
	 *
	 * @since 1.0.0
	 *
	 * @param string $accept Raw HTTP Accept header.
	 * @return bool True if markdown is preferred.
	 */
	private static function accept_header_prefers_markdown( string $accept ): bool {
		$lower = strtolower( $accept );
		if ( false === strpos( $lower, 'text/markdown' ) && false === strpos( $lower, 'text/x-markdown' ) ) {
			return false;
		}

		// If text/html is not requested at all, honor markdown.
		if ( false === strpos( $lower, 'text/html' ) ) {
			return true;
		}

		// Compare first appearance / quality values simply.
		$md_pos   = strpos( $lower, 'text/markdown' );
		$xmd_pos  = strpos( $lower, 'text/x-markdown' );
		$html_pos = strpos( $lower, 'text/html' );

		$best_md_pos = ( false !== $md_pos ) ? $md_pos : $xmd_pos;
		return ( false !== $best_md_pos && false !== $html_pos && $best_md_pos < $html_pos );
	}

	/**
	 * Checks if a post type is enabled in settings.
	 *
	 * @since 1.0.0
	 *
	 * @param string               $post_type Post type slug.
	 * @param array<string, mixed> $settings  Plugin settings.
	 * @return bool True if allowed.
	 */
	private static function is_allowed_post_type( string $post_type, array $settings ): bool {
		$allowed = isset( $settings['post_types'] ) && is_array( $settings['post_types'] ) ? $settings['post_types'] : array( 'post', 'page' );
		return in_array( $post_type, $allowed, true );
	}
}
