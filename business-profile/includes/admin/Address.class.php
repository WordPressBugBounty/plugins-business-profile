<?php
/** BPFWP-scoped SAP adapter: retain business values until their output context. */
defined( 'ABSPATH' ) || exit;
if ( ! class_exists( 'sapAdminPageSettingAddress_2_6_19', false ) ) {
	require_once BPFWP_PLUGIN_DIR . '/lib/simple-admin-pages/classes/AdminPageSetting.Address.class.php';
}

class bpfwpAdminPageSettingAddress_2_6_19 extends sapAdminPageSettingAddress_2_6_19 {
	public function esc_value( $value ) {
		$result = array();
		foreach ( array( 'text', 'lat', 'lon' ) as $key ) {
			$result[ $key ] = is_array( $value ) && isset( $value[ $key ] ) && is_scalar( $value[ $key ] ) ? (string) $value[ $key ] : '';
		}
		return $result;
	}

	public function sanitize_callback_wrapper( $value ) {
		$value = $this->esc_value( $value );
		return array(
			'text' => wp_kses_post( $value['text'] ),
			'lat'  => sanitize_text_field( $value['lat'] ),
			'lon'  => sanitize_text_field( $value['lon'] ),
		);
	}

	public function display_setting() {
		wp_localize_script(
			'sap-address',
			'sap_address',
			array(
				'strings'          => $this->strings,
				'api_key'          => $this->api_key,
				'api_key_selector' => $this->api_key_selector,
			)
		);
		$this->display_description();
		?>
		<fieldset <?php $this->print_conditional_data(); ?>>
			<div class="sap-address" id="<?php echo esc_attr( $this->id ); ?>">
				<textarea name="<?php echo esc_attr( $this->get_input_name() ); ?>[text]" id="<?php echo esc_attr( $this->get_input_name() ); ?>" class="<?php echo esc_attr( $this->size ); ?>-text" placeholder="<?php echo esc_attr( $this->placeholder ?? '' ); ?>" <?php disabled( $this->disabled ); ?>><?php echo esc_textarea( $this->value['text'] ); ?></textarea>
				<p class="sap-map-coords-wrapper"><span class="dashicons dashicons-location-alt"></span><span class="sap-map-coords">
				<?php if ( '' === $this->value['lat'] || '' === $this->value['lon'] ) : ?>
					<?php echo esc_html( $this->strings['no-setting'] ); ?>
				<?php else : ?>
					<?php echo esc_html( $this->value['lat'] . $this->strings['sep-lat-lon'] . $this->value['lon'] ); ?>
					<a href="<?php echo esc_url( 'https://maps.google.com/maps?q=' . rawurlencode( $this->value['lat'] . ',' . $this->value['lon'] ) ); ?>" class="sap-view-coords" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $this->strings['view'] ); ?></a>
				<?php endif; ?>
				</span></p>
				<p class="sap-coords-action-wrapper"><a href="#" class="sap-get-coords"><?php echo esc_html( $this->strings['retrieve'] ); ?></a><?php echo esc_html( $this->strings['sep-action-links'] ); ?><a href="#" class="sap-remove-coords"><?php echo esc_html( $this->strings['remove'] ); ?></a></p>
				<input type="hidden" class="lat" name="<?php echo esc_attr( $this->get_input_name() ); ?>[lat]" value="<?php echo esc_attr( $this->value['lat'] ); ?>">
				<input type="hidden" class="lon" name="<?php echo esc_attr( $this->get_input_name() ); ?>[lon]" value="<?php echo esc_attr( $this->value['lon'] ); ?>">
			</div>
		</fieldset>
		<?php
	}
}
