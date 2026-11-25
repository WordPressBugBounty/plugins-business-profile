<?php
/** BPFWP implementation owned by Premium Helper; Free keeps compatibility delegates. */
defined( 'ABSPATH' ) || exit;

class bpfwpIntegrations {
	public function __construct() {}
	public function settings_added( $option, $value ) {
		return bpfwpFeatureImplementation::call( 'integrations', 'settings_added', array( $option, $value ), null );
	}
	public function settings_saved( $option, $old, $value ) {
		return bpfwpFeatureImplementation::call( 'integrations', 'settings_saved', array( $option, $old, $value ), null );
	}
	public function check_for_articles_rich_snippets_change( $value ) {
		return bpfwpFeatureImplementation::call( 'integrations', 'check_for_articles_rich_snippets_change', array( $value ), null );
	}
	public function check_for_wc_integration_change( $value ) {
		return bpfwpFeatureImplementation::call( 'integrations', 'check_for_wc_integration_change', array( $value ), null );
	}
}
