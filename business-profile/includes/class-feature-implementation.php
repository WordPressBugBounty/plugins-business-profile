<?php
/** Implementation availability is independent of license validation and retained data. */
defined( 'ABSPATH' ) || exit;

function bpfwp_get_feature_seam_descriptor() {
	return array(
		'product'                 => 'BPFWP',
		'schema'                  => 1,
		'seam_version'            => 1,
		'implementation_versions' => array( 1 ),
		'package_version'         => BPFWP_VERSION,
	);
}

class bpfwpFeatureImplementation {
	public static function descriptor( $capability = null ) {
		if ( ! function_exists( 'fspph_bpfwp_get_feature_descriptor' ) || ! function_exists( 'fspph_bpfwp_feature_available' ) || ! function_exists( 'fspph_bpfwp_feature_call' ) ) {
			return array();
		}
		$value = fspph_bpfwp_get_feature_descriptor( $capability );
		if ( ! is_array( $value ) || 'BPFWP' !== ( $value['product'] ?? null ) || 1 !== ( $value['schema'] ?? null ) || 1 !== ( $value['implementation_version'] ?? null )
			|| ! is_array( $value['seam_versions'] ?? null ) || ! in_array( 1, $value['seam_versions'], true ) || ! is_string( $value['build_identity'] ?? null ) || '' === $value['build_identity'] || ! is_array( $value['modules'] ?? null ) ) {
			return array();
		}
		foreach ( $value['modules'] as $module ) {
			if ( ! is_string( $module ) || ! in_array( $module, bpfwpPremiumCapabilities::names(), true ) ) {
				return array();
			}
		}
		return $value;
	}

	public static function available( $capability ) {
		$value = self::descriptor( $capability );
		return in_array( $capability, $value['modules'] ?? array(), true ) && true === fspph_bpfwp_feature_available( $capability );
	}

	/** Only explicit facade operations enter the provider; it independently gates execution. */
	public static function call( $module, $method, $args = array(), $fallback = null ) {
		// Validate the immutable seam header; the provider checks the operation's live dependencies.
		return self::descriptor( '' ) ? fspph_bpfwp_feature_call( $module, $method, $args, $fallback ) : $fallback;
	}

	public static function notice() {
		if ( ! current_user_can( 'manage_options' ) || ! bpfwpPremiumHelperCompatibility::has_license_history() ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( $screen->id, 'bpfwp' ) || count( self::descriptor()['modules'] ?? array() ) === count( bpfwpPremiumCapabilities::names() ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Update and activate FSP Premium Helper 0.3.0 or later to resume Premium features for the Five Star Business Profile and Schema plugin. Your saved configuration is retained. License validation remains available independently.', 'business-profile' ) . '</p></div>';
	}
}
