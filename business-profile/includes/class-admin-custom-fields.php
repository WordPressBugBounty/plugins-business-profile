<?php
/** BPFWP implementation owned by Premium Helper; Free keeps compatibility delegates. */
defined( 'ABSPATH' ) || exit;

class bpfwpAdminCustomFields {
	public function __construct() {}
	public function maybe_add_menu_page() {
		return bpfwpFeatureImplementation::call( 'custom_fields', 'maybe_add_menu_page', array(), null );
	}
	public function show_admin_custom_fields_page() {
		return bpfwpFeatureImplementation::call( 'custom_fields', 'show_admin_custom_fields_page', array(), null );
	}
	public function save_custom_field_values() {
		return bpfwpFeatureImplementation::call( 'custom_fields', 'save_custom_field_values', array(), false );
	}
}
