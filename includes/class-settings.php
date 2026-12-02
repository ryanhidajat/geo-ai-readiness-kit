<?php
/**
 * Admin Settings & AI Bot Analytics Dashboard.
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
 * Renders Settings > GEO & AI Readiness page and handles form actions.
 *
 * @since 1.0.0
 */
class Settings {

	private const PAGE_SLUG = 'geo-ai-readiness-kit';

	/**
	 * Registers admin menu, settings, styles, and action handlers.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GEO_AI_KIT_FILE ), array( __CLASS__, 'add_settings_link' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'add_plugin_row_meta' ), 10, 2 );
	}

	/**
	 * Adds Settings submenu page.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function add_menu_page(): void {
		add_options_page(
			__( 'GEO & AI-Agent Readiness Kit', 'geo-ai-agent-readiness-kit' ),
			__( 'GEO & AI Readiness', 'geo-ai-agent-readiness-kit' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Adds a quick Settings link on the Plugins screen.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, string> $links Existing plugin action links.
	 * @return array<int, string> Updated action links.
	 */
	public static function add_settings_link( array $links ): array {
		$url = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'geo-ai-agent-readiness-kit' ) . '</a>' );
		return $links;
	}

	/**
	 * Adds GitHub and author website links to the plugin row meta on the Plugins screen.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, string> $links Existing plugin meta links.
	 * @param string             $file  Plugin basename file path.
	 * @return array<int, string> Updated meta links.
	 */
	public static function add_plugin_row_meta( array $links, string $file ): array {
		if ( plugin_basename( GEO_AI_KIT_FILE ) !== $file ) {
			return $links;
		}

		$links[] = '<a href="https://github.com/ryanhidajat" target="_blank" rel="noopener noreferrer">' . esc_html__( 'GitHub Profile', 'geo-ai-agent-readiness-kit' ) . '</a>';
		$links[] = '<a href="https://kertakoffie.com" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Kerta Koffie', 'geo-ai-agent-readiness-kit' ) . '</a>';

		return $links;
	}

	/**
	 * Enqueues admin stylesheet only on the plugin settings screen.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( string $hook_suffix ): void {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}
		wp_enqueue_style(
			'geo-ai-kit-admin',
			GEO_AI_KIT_URL . 'assets/admin.css',
			array(),
			GEO_AI_KIT_VERSION
		);
	}

	/**
	 * Registers option group and sanitization callback.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function register_settings(): void {
		register_setting(
			'geo_ai_kit_options_group',
			GEO_AI_KIT_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Sanitizes submitted settings values.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $input Raw submitted form input.
	 * @return array<string, mixed> Sanitized settings array.
	 */
	public static function sanitize_settings( $input ): array {
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$post_types = array();
		if ( ! empty( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			foreach ( $input['post_types'] as $pt ) {
				$pt = sanitize_key( $pt );
				if ( post_type_exists( $pt ) ) {
					$post_types[] = $pt;
				}
			}
		}
		if ( empty( $post_types ) ) {
			$post_types = array( 'post', 'page' );
		}

		return array(
			'enable_llms_txt'         => empty( $input['enable_llms_txt'] ) ? 0 : 1,
			'enable_llms_full_txt'    => empty( $input['enable_llms_full_txt'] ) ? 0 : 1,
			'enable_markdown_mirror'  => empty( $input['enable_markdown_mirror'] ) ? 0 : 1,
			'enable_accept_header'    => empty( $input['enable_accept_header'] ) ? 0 : 1,
			'enable_bot_tracker'      => empty( $input['enable_bot_tracker'] ) ? 0 : 1,
			'enable_discovery_tags'   => empty( $input['enable_discovery_tags'] ) ? 0 : 1,
			'link_to_markdown_mirror' => empty( $input['link_to_markdown_mirror'] ) ? 0 : 1,
			'site_ai_summary'         => isset( $input['site_ai_summary'] ) ? sanitize_textarea_field( $input['site_ai_summary'] ) : '',
			'post_types'              => $post_types,
			'max_llms_items'          => max( 1, min( 200, (int) ( $input['max_llms_items'] ?? 50 ) ) ),
			'max_llms_full_items'     => max( 1, min( 50, (int) ( $input['max_llms_full_items'] ?? 20 ) ) ),
		);
	}

	/**
	 * Handles admin POST actions (clear cache, reset bot logs, flush rewrites).
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function handle_actions(): void {
		if ( ! current_user_can( 'manage_options' ) || empty( $_POST['geo_ai_action'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['geo_ai_action'] ) );
		check_admin_referer( 'geo_ai_kit_action_' . $action );

		$tab = 'general';

		if ( 'clear_cache' === $action ) {
			LLMs_Txt::clear_cache();
			flush_rewrite_rules();
			add_settings_error( 'geo_ai_kit_messages', 'cache_cleared', __( 'llms.txt cache cleared and rewrite rules flushed.', 'geo-ai-agent-readiness-kit' ), 'updated' );
		} elseif ( 'clear_logs' === $action ) {
			Bot_Tracker::clear_logs();
			$tab = 'analytics';
			add_settings_error( 'geo_ai_kit_messages', 'logs_cleared', __( 'AI bot visit logs have been reset.', 'geo-ai-agent-readiness-kit' ), 'updated' );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'             => self::PAGE_SLUG,
					'tab'              => $tab,
					'settings-updated' => 'true',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Renders the tabbed admin settings & analytics page.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		$settings   = geo_ai_kit_get_settings();
		$base_url   = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
		?>
		<div class="wrap geo-ai-wrap">
			<h1><?php esc_html_e( 'GEO & AI-Agent Readiness Kit', 'geo-ai-agent-readiness-kit' ); ?> <span class="geo-ai-badge">v<?php echo esc_html( GEO_AI_KIT_VERSION ); ?></span></h1>
			<p class="geo-ai-subtitle"><?php esc_html_e( 'Prepare your WordPress site for ChatGPT, Claude, Perplexity, and autonomous AI agents with /llms.txt, Markdown mirrors, and crawler analytics.', 'geo-ai-agent-readiness-kit' ); ?></p>

			<?php settings_errors( 'geo_ai_kit_messages' ); ?>

			<h2 class="nav-tab-wrapper">
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'general', $base_url ) ); ?>" class="nav-tab <?php echo 'general' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'General & Endpoints', 'geo-ai-agent-readiness-kit' ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'analytics', $base_url ) ); ?>" class="nav-tab <?php echo 'analytics' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'AI Bot Analytics', 'geo-ai-agent-readiness-kit' ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'preview', $base_url ) ); ?>" class="nav-tab <?php echo 'preview' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Live llms.txt Preview', 'geo-ai-agent-readiness-kit' ); ?></a>
			</h2>

			<?php
			if ( 'analytics' === $active_tab ) {
				self::render_analytics_tab();
			} elseif ( 'preview' === $active_tab ) {
				self::render_preview_tab( $settings );
			} else {
				self::render_general_tab( $settings );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Renders the General Settings & Endpoints tab.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $settings Current plugin settings.
	 * @return void
	 */
	private static function render_general_tab( array $settings ): void {
		$public_post_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $public_post_types['attachment'] );

		$llms_url      = home_url( '/llms.txt' );
		$llms_full_url = home_url( '/llms-full.txt' );
		$manifest_url  = rest_url( 'geo-ai/v1/manifest' );
		?>
		<div class="geo-ai-cards">
			<div class="geo-ai-card">
				<h3><?php esc_html_e( 'Active AI Endpoints', 'geo-ai-agent-readiness-kit' ); ?></h3>
				<ul class="geo-ai-endpoints">
					<li><strong>llms.txt:</strong> <a href="<?php echo esc_url( $llms_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $llms_url ); ?></a></li>
					<li><strong>llms-full.txt:</strong> <a href="<?php echo esc_url( $llms_full_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $llms_full_url ); ?></a></li>
					<li><strong>Agent Manifest:</strong> <a href="<?php echo esc_url( $manifest_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $manifest_url ); ?></a></li>
					<li><strong>Markdown Mirror:</strong> <code>?output_format=markdown</code> <?php esc_html_e( 'on any post/page URL', 'geo-ai-agent-readiness-kit' ); ?></li>
				</ul>
				<form method="post" style="margin-top: 12px;">
					<?php wp_nonce_field( 'geo_ai_kit_action_clear_cache' ); ?>
					<input type="hidden" name="geo_ai_action" value="clear_cache" />
					<button type="submit" class="button button-secondary"><?php esc_html_e( 'Clear Cache & Flush Rewrite Rules', 'geo-ai-agent-readiness-kit' ); ?></button>
				</form>
			</div>
		</div>

		<form method="post" action="options.php" class="geo-ai-form">
			<?php settings_fields( 'geo_ai_kit_options_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Core Modules', 'geo-ai-agent-readiness-kit' ); ?></th>
					<td>
						<fieldset>
							<label><input type="checkbox" name="<?php echo esc_attr( GEO_AI_KIT_OPTION_KEY ); ?>[enable_llms_txt]" value="1" <?php checked( 1, $settings['enable_llms_txt'] ); ?> /> <?php esc_html_e( 'Enable /llms.txt directory index', 'geo-ai-agent-readiness-kit' ); ?></label><br />
							<label><input type="checkbox" name="<?php echo esc_attr( GEO_AI_KIT_OPTION_KEY ); ?>[enable_llms_full_txt]" value="1" <?php checked( 1, $settings['enable_llms_full_txt'] ); ?> /> <?php esc_html_e( 'Enable /llms-full.txt full Markdown export', 'geo-ai-agent-readiness-kit' ); ?></label><br />
							<label><input type="checkbox" name="<?php echo esc_attr( GEO_AI_KIT_OPTION_KEY ); ?>[enable_markdown_mirror]" value="1" <?php checked( 1, $settings['enable_markdown_mirror'] ); ?> /> <?php esc_html_e( 'Enable Markdown mirror (?output_format=markdown)', 'geo-ai-agent-readiness-kit' ); ?></label><br />
							<label><input type="checkbox" name="<?php echo esc_attr( GEO_AI_KIT_OPTION_KEY ); ?>[enable_accept_header]" value="1" <?php checked( 1, $settings['enable_accept_header'] ); ?> /> <?php esc_html_e( 'Serve Markdown automatically when Accept: text/markdown header is sent', 'geo-ai-agent-readiness-kit' ); ?></label><br />
							<label><input type="checkbox" name="<?php echo esc_attr( GEO_AI_KIT_OPTION_KEY ); ?>[enable_discovery_tags]" value="1" <?php checked( 1, $settings['enable_discovery_tags'] ); ?> /> <?php esc_html_e( 'Emit <link rel="alternate" type="text/markdown"> & llms-txt discovery tags in <head>', 'geo-ai-agent-readiness-kit' ); ?></label><br />
							<label><input type="checkbox" name="<?php echo esc_attr( GEO_AI_KIT_OPTION_KEY ); ?>[enable_bot_tracker]" value="1" <?php checked( 1, $settings['enable_bot_tracker'] ); ?> /> <?php esc_html_e( 'Track AI crawler visits (GPTBot, ClaudeBot, PerplexityBot, etc.)', 'geo-ai-agent-readiness-kit' ); ?></label>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="geo_ai_summary"><?php esc_html_e( 'Site Summary for AI Agents', 'geo-ai-agent-readiness-kit' ); ?></label></th>
					<td>
						<textarea id="geo_ai_summary" name="<?php echo esc_attr( GEO_AI_KIT_OPTION_KEY ); ?>[site_ai_summary]" rows="3" class="large-text" placeholder="<?php echo esc_attr( get_bloginfo( 'description' ) ); ?>"><?php echo esc_textarea( (string) $settings['site_ai_summary'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Appears at the top of /llms.txt as a blockquote summary. Leave blank to use your WordPress tagline.', 'geo-ai-agent-readiness-kit' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Included Post Types', 'geo-ai-agent-readiness-kit' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( $public_post_types as $pt_slug => $pt_obj ) : ?>
								<label style="margin-right: 16px;">
									<input type="checkbox" name="<?php echo esc_attr( GEO_AI_KIT_OPTION_KEY ); ?>[post_types][]" value="<?php echo esc_attr( $pt_slug ); ?>" <?php checked( in_array( $pt_slug, (array) $settings['post_types'], true ) ); ?> />
									<?php echo esc_html( $pt_obj->labels->name ); ?> (<code><?php echo esc_html( $pt_slug ); ?></code>)
								</label>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'llms.txt Link Format', 'geo-ai-agent-readiness-kit' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( GEO_AI_KIT_OPTION_KEY ); ?>[link_to_markdown_mirror]" value="1" <?php checked( 1, $settings['link_to_markdown_mirror'] ); ?> />
							<?php esc_html_e( 'Point /llms.txt links directly to ?output_format=markdown URLs (recommended for token efficiency)', 'geo-ai-agent-readiness-kit' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="max_llms_items"><?php esc_html_e( 'Max Items per Post Type', 'geo-ai-agent-readiness-kit' ); ?></label></th>
					<td>
						<input id="max_llms_items" type="number" min="1" max="200" name="<?php echo esc_attr( GEO_AI_KIT_OPTION_KEY ); ?>[max_llms_items]" value="<?php echo esc_attr( (string) $settings['max_llms_items'] ); ?>" class="small-text" />
						<span class="description"><?php esc_html_e( 'for /llms.txt (1–200)', 'geo-ai-agent-readiness-kit' ); ?></span>
						&nbsp;&nbsp;
						<input id="max_llms_full_items" type="number" min="1" max="50" name="<?php echo esc_attr( GEO_AI_KIT_OPTION_KEY ); ?>[max_llms_full_items]" value="<?php echo esc_attr( (string) $settings['max_llms_full_items'] ); ?>" class="small-text" />
						<span class="description"><?php esc_html_e( 'total posts for /llms-full.txt (1–50)', 'geo-ai-agent-readiness-kit' ); ?></span>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save Settings', 'geo-ai-agent-readiness-kit' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Renders the AI Bot Analytics tab.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private static function render_analytics_tab(): void {
		$stats = Bot_Tracker::get_stats();
		?>
		<div class="geo-ai-kpi-grid">
			<div class="geo-ai-kpi">
				<span class="geo-ai-kpi-label"><?php esc_html_e( 'Total AI Bot Hits', 'geo-ai-agent-readiness-kit' ); ?></span>
				<strong class="geo-ai-kpi-value"><?php echo esc_html( number_format_i18n( $stats['total_hits'] ) ); ?></strong>
			</div>
			<div class="geo-ai-kpi">
				<span class="geo-ai-kpi-label"><?php esc_html_e( 'Markdown / llms.txt Hits', 'geo-ai-agent-readiness-kit' ); ?></span>
				<strong class="geo-ai-kpi-value"><?php echo esc_html( number_format_i18n( $stats['markdown_hits'] ) ); ?></strong>
			</div>
			<div class="geo-ai-kpi">
				<span class="geo-ai-kpi-label"><?php esc_html_e( 'Unique AI Crawlers Seen', 'geo-ai-agent-readiness-kit' ); ?></span>
				<strong class="geo-ai-kpi-value"><?php echo esc_html( number_format_i18n( $stats['unique_bots'] ) ); ?></strong>
			</div>
		</div>

		<h2><?php esc_html_e( 'Top AI Crawlers', 'geo-ai-agent-readiness-kit' ); ?></h2>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'AI Crawler', 'geo-ai-agent-readiness-kit' ); ?></th>
					<th><?php esc_html_e( 'Total Hits', 'geo-ai-agent-readiness-kit' ); ?></th>
					<th><?php esc_html_e( 'Last Seen', 'geo-ai-agent-readiness-kit' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $stats['top_bots'] ) ) : ?>
					<tr>
						<td colspan="3">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: URL to /llms.txt */
									__( 'No AI crawler visits recorded yet. You can test with: curl -A "GPTBot" %s', 'geo-ai-agent-readiness-kit' ),
									home_url( '/llms.txt' )
								)
							);
							?>
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $stats['top_bots'] as $row ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $row['bot_name'] ); ?></strong></td>
							<td><?php echo esc_html( number_format_i18n( (int) $row['hits'] ) ); ?></td>
							<td><?php echo esc_html( $row['last_seen'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<h2 style="margin-top: 24px;"><?php esc_html_e( 'Recently Crawled Paths', 'geo-ai-agent-readiness-kit' ); ?></h2>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Bot', 'geo-ai-agent-readiness-kit' ); ?></th>
					<th><?php esc_html_e( 'Path', 'geo-ai-agent-readiness-kit' ); ?></th>
					<th><?php esc_html_e( 'Format', 'geo-ai-agent-readiness-kit' ); ?></th>
					<th><?php esc_html_e( 'Hits', 'geo-ai-agent-readiness-kit' ); ?></th>
					<th><?php esc_html_e( 'Last Seen', 'geo-ai-agent-readiness-kit' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $stats['recent_entries'] ) ) : ?>
					<tr><td colspan="5"><?php esc_html_e( 'No entries yet.', 'geo-ai-agent-readiness-kit' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $stats['recent_entries'] as $entry ) : ?>
						<tr>
							<td><?php echo esc_html( $entry['bot_name'] ); ?></td>
							<td><code><?php echo esc_html( $entry['request_path'] ); ?></code></td>
							<td>
								<?php if ( ! empty( $entry['is_markdown'] ) ) : ?>
									<span class="geo-ai-pill geo-ai-pill-md"><?php esc_html_e( 'Markdown', 'geo-ai-agent-readiness-kit' ); ?></span>
								<?php else : ?>
									<span class="geo-ai-pill"><?php esc_html_e( 'HTML', 'geo-ai-agent-readiness-kit' ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( number_format_i18n( (int) $entry['hit_count'] ) ); ?></td>
							<td><?php echo esc_html( $entry['last_seen'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<form method="post" style="margin-top: 16px;">
			<?php wp_nonce_field( 'geo_ai_kit_action_clear_logs' ); ?>
			<input type="hidden" name="geo_ai_action" value="clear_logs" />
			<button type="submit" class="button button-link-delete" onclick="return confirm('<?php esc_attr_e( 'Reset all AI crawler logs?', 'geo-ai-agent-readiness-kit' ); ?>');"><?php esc_html_e( 'Reset AI Bot Logs', 'geo-ai-agent-readiness-kit' ); ?></button>
		</form>
		<?php
	}

	/**
	 * Renders live preview of the generated /llms.txt output.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $settings Current plugin settings.
	 * @return void
	 */
	private static function render_preview_tab( array $settings ): void {
		$preview = LLMs_Txt::generate_index_txt( $settings );
		?>
		<div class="geo-ai-card" style="margin-top: 16px;">
			<h3><?php esc_html_e( 'Generated /llms.txt Output', 'geo-ai-agent-readiness-kit' ); ?></h3>
			<pre class="geo-ai-preview"><?php echo esc_html( $preview ); ?></pre>
		</div>
		<?php
	}
}
