<?php
/** Final textarea renderer owns escaping; assignment must preserve literal entities. */
defined( 'ABSPATH' ) || exit;
if ( ! class_exists( 'sapAdminPageSettingTextarea_2_6_19', false ) ) {
	require_once BPFWP_PLUGIN_DIR . '/lib/simple-admin-pages/classes/AdminPageSetting.Textarea.class.php';
}

class bpfwpAdminPageSettingTextarea_2_6_19 extends sapAdminPageSettingTextarea_2_6_19 {
	public function esc_value( $value ) {
		return is_scalar( $value ) ? (string) $value : '';
	}
}
