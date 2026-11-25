<?php
/** Explicit paid setting ownership; saved values are never rewritten on suspension. */
defined( 'ABSPATH' ) || exit;

class bpfwpPremiumCapabilities {
	public static function names() {
		return array( 'card_ordering', 'custom_fields', 'labelling', 'styling', 'article_schema', 'woocommerce_schema', 'schema_default_helpers', 'seo_integration', 'api_usage', 'bulk_holiday_hours' );
	}

	public static function settings() {
		$map = array(
			'contact-card-elements-order' => 'card_ordering',
			'custom-fields'               => 'custom_fields',
			'custom_field_values'         => 'custom_fields',
			'article-rich-snippets'       => 'article_schema',
			'woocommerce-integration'     => 'woocommerce_schema',
			'schema-default-helpers'      => 'schema_default_helpers',
			'seo-provider'                => 'seo_integration',
			'business-schema-owner'       => 'seo_integration',
			'business-schema-provider-id' => 'seo_integration',
			'fsp-api-keys'                => 'api_usage',
		);
		foreach ( array( 'opening-hours', 'place-an-order', 'get-directions', 'contact', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday', 'monday-abbreviation', 'tuesday-abbreviation', 'wednesday-abbreviation', 'thursday-abbreviation', 'friday-abbreviation', 'saturday-abbreviation', 'sunday-abbreviation', 'open', 'open-until', 'open-from', 'closed', 'special-opening-hours', 'holidays' ) as $name ) {
			$map[ 'label-' . $name ] = 'labelling';
		}
		foreach ( array( 'contact-card-layout', 'map-width', 'disable-icons', 'main-font-family', 'main-font-size', 'main-text-color', 'name-font-family', 'name-font-size', 'name-text-color', 'heading-font-family', 'heading-font-size', 'heading-text-color', 'link-color', 'link-hover-color' ) as $name ) {
			$map[ 'styling-' . $name ] = 'styling';
		}
		return $map;
	}

	public static function allowed( $capability ) {
		global $bpfwp_controller;
		return isset( $bpfwp_controller->permissions ) && $bpfwp_controller->permissions->check_permission( $capability );
	}

	/** Paid writers acquire this before any business settings or location lease. */
	public static function acquire( $capability ) {
		if ( ! bpfwpPremiumHelperCompatibility::compatible() || ! class_exists( 'fspphBPFWPEntitlementStore' ) ) {
			return new WP_Error( 'bpfwp_premium_paused', __( 'Premium features are paused; your settings are retained.', 'business-profile' ), array( 'status' => 403 ) );
		}
		$lock = fspphBPFWPEntitlementStore::acquire();
		if ( is_wp_error( $lock ) ) {
			return $lock;
		}
		if ( ! self::allowed( $capability ) ) {
			fspphBPFWPEntitlementStore::release();
			return new WP_Error( 'bpfwp_premium_paused', __( 'Premium features are paused; your settings are retained.', 'business-profile' ), array( 'status' => 403 ) );
		}
		return true;
	}
	public static function release() {
		if ( class_exists( 'fspphBPFWPEntitlementStore' ) ) {
			fspphBPFWPEntitlementStore::release();
		}
	}
	/** A mixed implementation pair must pause paid writes rather than call a missing fence. */
	public static function paid_fence( $capability ) {
		return bpfwpPremiumHelperCompatibility::compatible() && method_exists( 'fspphBPFWPEntitlementStore', 'paid_fence' ) ? fspphBPFWPEntitlementStore::paid_fence( $capability ) : '0 = 1';
	}
	public static function location_custom_fields( $id ) {
		return bpfwpFeatureImplementation::call( 'custom_fields_store', 'location_custom_fields', array( $id ), array() );
	}
	public static function save_location_custom_fields( $id, $expected, $values ) {
		return bpfwpFeatureImplementation::call( 'custom_fields_store', 'save_location_custom_fields', array( $id, $expected, $values ), false );
	}

	/** Ordinary Free saves retain inaccessible paid fields rather than defaulting them. */
	public static function preserve( $changes, $current ) {
		foreach ( self::settings() as $key => $capability ) {
			if ( array_key_exists( $key, $changes ) && ! self::allowed( $capability ) ) {
				if ( array_key_exists( $key, $current ) ) {
					$changes[ $key ] = $current[ $key ];
				} else {
					unset( $changes[ $key ] );
				}
			}
		}
		return $changes;
	}
}
