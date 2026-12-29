<?php
/**
 * Admin UI for Digitrix Site Rescue: Tools page, notice and dashboard widget.
 *
 * @package DigitrixWpRescue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the Digitrix Site Rescue admin page and alerts administrators to new fatals.
 */
class DWR_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var DWR_Admin|null
	 */
	private static $instance = null;

	/**
	 * How recent an error must be to trigger an alert, in seconds (24h).
	 *
	 * @var int
	 */
	const RECENT_WINDOW = DAY_IN_SECONDS;

	/**
	 * Get the singleton instance.
	 *
	 * @return DWR_Admin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor: register hooks.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_recent_error_notice' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register the Tools submenu page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_management_page(
			__( 'Digitrix Site Rescue', 'digitrix-site-rescue' ),
			__( 'Digitrix Site Rescue', 'digitrix-site-rescue' ),
			'manage_options',
			'dwr-rescue',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue admin styles on the Digitrix Site Rescue page and dashboard only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( 'tools_page_dwr-rescue' !== $hook && 'index.php' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'dwr-admin', DWR_PLUGIN_URL . 'assets/css/admin.css', array(), DWR_VERSION );
	}

	/**
	 * Handle the settings save and clear-log actions posted to this page.
	 *
	 * Both actions require manage_options and a valid nonce.
	 *
	 * @return void
	 */
	public function handle_actions() {
		if ( ! isset( $_POST['dwr_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce is verified inside each branch before any change.
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['dwr_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above.

		if ( 'save_settings' === $action ) {
			check_admin_referer( 'dwr_save_settings' );

			$enabled  = isset( $_POST['dwr_logging_enabled'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by check_admin_referer above.
			$settings = get_option( DWR_Logger::SETTINGS_OPTION, array() );
			if ( ! is_array( $settings ) ) {
				$settings = array();
			}
			$settings['logging_enabled'] = $enabled;
			update_option( DWR_Logger::SETTINGS_OPTION, $settings );

			add_settings_error( 'dwr', 'dwr_saved', __( 'Settings saved.', 'digitrix-site-rescue' ), 'updated' );
		}

		if ( 'clear_log' === $action ) {
			check_admin_referer( 'dwr_clear_log' );
			DWR_Logger::clear_log();
			add_settings_error( 'dwr', 'dwr_cleared', __( 'Error log cleared.', 'digitrix-site-rescue' ), 'updated' );
		}
	}

	/**
	 * Get log entries recorded within the recent window.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function get_recent_entries() {
		$cutoff  = time() - self::RECENT_WINDOW;
		$recent  = array();
		$entries = DWR_Logger::get_entries();

		foreach ( $entries as $entry ) {
			if ( isset( $entry['time'] ) && (int) $entry['time'] >= $cutoff ) {
				$recent[] = $entry;
			}
		}

		return $recent;
	}

	/**
	 * Show an admin notice to administrators when a fatal was logged
	 * in the last 24 hours. Never shown to lower-privilege users.
	 *
	 * @return void
	 */
	public function maybe_show_recent_error_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'tools_page_dwr-rescue' === $screen->id ) {
			return; // Already on the Digitrix Site Rescue page.
		}

		$recent = $this->get_recent_entries();
		if ( empty( $recent ) ) {
			return;
		}

		$latest = $recent[ count( $recent ) - 1 ];
		$url    = admin_url( 'tools.php?page=dwr-rescue' );
		?>
		<div class="notice notice-error">
			<p>
				<strong><?php echo esc_html__( 'Digitrix Site Rescue:', 'digitrix-site-rescue' ); ?></strong>
				<?php
				printf(
					/* translators: 1: number of recent fatal errors, 2: source of the latest error. */
					esc_html__( '%1$d critical (fatal) error(s) were logged in the last 24 hours. Latest source: %2$s.', 'digitrix-site-rescue' ),
					count( $recent ),
					esc_html( isset( $latest['source'] ) ? (string) $latest['source'] : '' )
				);
				?>
				<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html__( 'View details in Digitrix Site Rescue', 'digitrix-site-rescue' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Register the dashboard widget for administrators.
	 *
	 * @return void
	 */
	public function register_dashboard_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'dwr_dashboard_widget',
			__( 'Digitrix Site Rescue — Critical Errors', 'digitrix-site-rescue' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	/**
	 * Render the dashboard widget.
	 *
	 * @return void
	 */
	public function render_dashboard_widget() {
		$recent = $this->get_recent_entries();

		if ( empty( $recent ) ) {
			echo '<p>' . esc_html__( 'No critical errors logged in the last 24 hours. Good news.', 'digitrix-site-rescue' ) . '</p>';
			return;
		}

		$latest = $recent[ count( $recent ) - 1 ];
		printf(
			'<p><strong>%s</strong> %s</p>',
			esc_html(
				sprintf(
					/* translators: %d: number of recent fatal errors. */
					__( '%d critical error(s) in the last 24 hours.', 'digitrix-site-rescue' ),
					count( $recent )
				)
			),
			esc_html( isset( $latest['message'] ) ? (string) $latest['message'] : '' )
		);
		printf(
			'<p><a href="%1$s">%2$s</a></p>',
			esc_url( admin_url( 'tools.php?page=dwr-rescue' ) ),
			esc_html__( 'Open Digitrix Site Rescue for details', 'digitrix-site-rescue' )
		);
	}

	/**
	 * Render the main Digitrix Site Rescue page: error log, health checklist,
	 * speed info and settings.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'digitrix-site-rescue' ) );
		}

		$entries         = array_reverse( DWR_Logger::get_entries() );
		$checks          = DWR_Health::get_checks();
		$speed_info      = DWR_Health::get_speed_info();
		$logging_enabled = DWR_Logger::is_logging_enabled();
		?>
		<div class="wrap dwr-wrap">
			<h1><?php echo esc_html__( 'Digitrix Site Rescue — Critical Error Log & Health Guard', 'digitrix-site-rescue' ); ?></h1>

			<?php settings_errors( 'dwr' ); ?>

			<h2><?php echo esc_html__( 'Recent critical errors', 'digitrix-site-rescue' ); ?></h2>
			<p>
				<?php echo esc_html__( 'These are fatal PHP errors that stopped a page from loading — the errors behind the "There has been a critical error on this website" message. Digitrix Site Rescue keeps the last 50.', 'digitrix-site-rescue' ); ?>
			</p>

			<?php if ( empty( $entries ) ) : ?>
				<p><?php echo esc_html__( 'No critical errors have been logged yet.', 'digitrix-site-rescue' ); ?></p>
			<?php else : ?>
				<table class="widefat striped dwr-log-table">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'When', 'digitrix-site-rescue' ); ?></th>
							<th><?php echo esc_html__( 'What happened', 'digitrix-site-rescue' ); ?></th>
							<th><?php echo esc_html__( 'Source', 'digitrix-site-rescue' ); ?></th>
							<th><?php echo esc_html__( 'File & line', 'digitrix-site-rescue' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $entries as $entry ) : ?>
							<tr>
								<td>
									<?php
									echo esc_html(
										isset( $entry['time'] )
											? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['time'] )
											: ''
									);
									?>
								</td>
								<td>
									<strong><?php echo esc_html( DWR_Logger::error_type_label( isset( $entry['type'] ) ? (int) $entry['type'] : 0 ) ); ?></strong>
									<br /><?php echo esc_html( isset( $entry['message'] ) ? (string) $entry['message'] : '' ); ?>
								</td>
								<td><?php echo esc_html( isset( $entry['source'] ) ? (string) $entry['source'] : '' ); ?></td>
								<td>
									<code><?php echo esc_html( isset( $entry['file'] ) ? (string) $entry['file'] : '' ); ?></code>
									<?php if ( ! empty( $entry['line'] ) ) : ?>
										<br />
										<?php
										printf(
											/* translators: %d: line number in the file. */
											esc_html__( 'Line %d', 'digitrix-site-rescue' ),
											(int) $entry['line']
										);
										?>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<form method="post" class="dwr-clear-form">
					<?php wp_nonce_field( 'dwr_clear_log' ); ?>
					<input type="hidden" name="dwr_action" value="clear_log" />
					<?php submit_button( __( 'Clear error log', 'digitrix-site-rescue' ), 'delete', 'submit', false ); ?>
				</form>
			<?php endif; ?>

			<h2><?php echo esc_html__( 'Site health checklist', 'digitrix-site-rescue' ); ?></h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php echo esc_html__( 'Check', 'digitrix-site-rescue' ); ?></th>
						<th><?php echo esc_html__( 'Status', 'digitrix-site-rescue' ); ?></th>
						<th><?php echo esc_html__( 'Your site', 'digitrix-site-rescue' ); ?></th>
						<th><?php echo esc_html__( 'What it means', 'digitrix-site-rescue' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $checks as $check ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $check['label'] ); ?></strong></td>
							<td>
								<span class="dwr-badge dwr-badge-<?php echo esc_attr( $check['status'] ); ?>">
									<?php echo 'pass' === $check['status'] ? esc_html__( 'Pass', 'digitrix-site-rescue' ) : esc_html__( 'Check this', 'digitrix-site-rescue' ); ?>
								</span>
							</td>
							<td><?php echo esc_html( $check['detail'] ); ?></td>
							<td><?php echo esc_html( $check['help'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<h2><?php echo esc_html__( 'Speed quick info', 'digitrix-site-rescue' ); ?></h2>
			<p><?php echo esc_html__( 'Facts about this site only — Digitrix Site Rescue does not invent speed scores. Use a tool such as PageSpeed Insights for measured timings.', 'digitrix-site-rescue' ); ?></p>
			<table class="widefat striped dwr-speed-table">
				<tbody>
					<?php foreach ( $speed_info as $row ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
							<td><?php echo esc_html( $row['detail'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p>
				<?php echo esc_html__( 'General guidance: every active plugin adds some code to load. If a plugin is unused, deactivating it is a safe, factual way to reduce load — there is no fixed "safe number" of plugins.', 'digitrix-site-rescue' ); ?>
			</p>

			<h2><?php echo esc_html__( 'Settings', 'digitrix-site-rescue' ); ?></h2>
			<form method="post">
				<?php wp_nonce_field( 'dwr_save_settings' ); ?>
				<input type="hidden" name="dwr_action" value="save_settings" />
				<label>
					<input type="checkbox" name="dwr_logging_enabled" value="1" <?php checked( $logging_enabled ); ?> />
					<?php echo esc_html__( 'Enable critical error logging', 'digitrix-site-rescue' ); ?>
				</label>
				<?php submit_button( __( 'Save settings', 'digitrix-site-rescue' ) ); ?>
			</form>
		</div>
		<?php
	}
}
