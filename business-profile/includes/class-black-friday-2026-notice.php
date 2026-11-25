<?php
/** One-time, site-wide Black Friday 2026 promotion. */
defined( 'ABSPATH' ) || exit;

class bpfwpBlackFriday2026Notice {
	// EST (UTC-5), independent of the WordPress site's configured timezone.
	const START   = 1795669260; // November 26, 2026 at 00:01:00 EST.
	const END     = 1796101200; // December 1, 2026 at 00:00:00 EST (exclusive).
	const HIDDEN  = 'bpfwp-bf2026-hidden';
	const SNOOZED = 'bpfwp-bf2026-snoozed';
	const ACTION  = 'bpfwp_bf2026_dismiss';

	public function __construct() {
		add_action( 'admin_notices', array( $this, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'dismiss' ) );
	}

	protected function now() {
		return time();
	}

	private function in_window() {
		$now = $this->now();
		return $now >= self::START && $now < self::END;
	}

	private function free_audience() {
		// Use the local license contract so missing paid implementations do not look like Free.
		$contract = bpfwpPremiumHelperCompatibility::contract();
		if ( 2 === ( $contract['permission_level'] ?? 1 ) && 'trial' !== ( $contract['status'] ?? '' ) ) {
			return false;
		}
		// Trial alone is eligible. A saved key or paid history may indicate an existing buyer.
		return ! bpfwpPremiumHelperCompatibility::has_license_history();
	}

	private function should_show() {
		return $this->in_window() && current_user_can( 'manage_options' )
			&& false === get_transient( self::HIDDEN ) && false === get_transient( self::SNOOZED )
			&& $this->free_audience();
	}

	public function enqueue_assets() {
		if ( ! $this->should_show() ) {
			return;
		}
		wp_enqueue_style( 'bpfwp-bf2026-notice', BPFWP_PLUGIN_URL . '/assets/css/black-friday-2026-notice.css', array(), BPFWP_VERSION );
		wp_enqueue_script( 'bpfwp-bf2026-notice', BPFWP_PLUGIN_URL . '/assets/js/black-friday-2026-notice.js', array( 'jquery' ), BPFWP_VERSION, true );
		wp_localize_script(
			'bpfwp-bf2026-notice',
			'bpfwp_bf2026_notice',
			array(
				'url'    => admin_url( 'admin-ajax.php' ),
				'nonce'  => wp_create_nonce( self::ACTION ),
				'action' => self::ACTION,
				'error'  => __( 'Could not hide this notice. Please try again.', 'business-profile' ),
			)
		);
	}

	public function render() {
		if ( ! $this->should_show() ) {
			return;
		}
		?>
		<div class="notice notice-info bpfwp-bf2026-notice">
			<img class="bpfwp-bf2026-icon" src="<?php echo esc_url( BPFWP_PLUGIN_URL . '/assets/img/bpfwp-icon.png' ); ?>" width="100" height="100" alt="">
			<div class="bpfwp-bf2026-content">
				<p><?php esc_html_e( "Take advantage of our Black Friday sale to upgrade to Five Star Business Profile and Schema Premium! Use code 'BF2026' at checkout to get 20% off the regular price. Sale ends November 30th at 11:59:59 PM EST.", 'business-profile' ); ?></p>
				<p><a class="button button-primary" href="https://www.fivestarplugins.com/plugins/five-star-business-profile/?utm_source=plugin_admin_bf2026" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View Business Profile Plans', 'business-profile' ); ?></a></p>
				<p class="bpfwp-bf2026-actions">
					<button type="button" class="button bpfwp-bf2026-dismiss" data-dismissal="temporary"><?php esc_html_e( 'Hide Temporarily', 'business-profile' ); ?></button>
					<button type="button" class="button bpfwp-bf2026-dismiss" data-dismissal="permanent"><?php esc_html_e( "Don't Show Again", 'business-profile' ); ?></button>
					<span class="bpfwp-bf2026-status" role="status" aria-live="polite"></span>
				</p>
			</div>
		</div>
		<?php
	}

	public function dismiss() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( self::ACTION, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not authorized to hide this notice.', 'business-profile' ) ), 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only the exact allowlisted values are accepted.
		$mode = isset( $_POST['dismissal'] ) && is_string( $_POST['dismissal'] ) ? wp_unslash( $_POST['dismissal'] ) : '';
		if ( ! in_array( $mode, array( 'temporary', 'permanent' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid dismissal choice.', 'business-profile' ) ), 400 );
		}
		$now = $this->now();
		if ( $now >= self::START && $now < self::END ) {
			$remaining = self::END - $now;
			$key       = 'permanent' === $mode ? self::HIDDEN : self::SNOOZED;
			$ttl       = 'permanent' === $mode ? $remaining : min( HOUR_IN_SECONDS, $remaining );
			// Separate keys keep a stale tab's snooze from undoing Don't Show Again.
			if ( ! set_transient( $key, 1, $ttl ) && false === get_transient( $key ) ) {
				wp_send_json_error( array( 'message' => __( 'Could not hide this notice. Please try again.', 'business-profile' ) ), 500 );
			}
		}
		wp_send_json_success();
	}
}
