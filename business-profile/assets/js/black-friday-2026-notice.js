(function( $ ) {
	'use strict';
	if ( typeof bpfwp_bf2026_notice === 'undefined' ) return;
	$( function() {
		$( '.bpfwp-bf2026-notice' ).on( 'click', '.bpfwp-bf2026-dismiss', function() {
			var notice = $( this ).closest( '.bpfwp-bf2026-notice' );
			var buttons = notice.find( '.bpfwp-bf2026-dismiss' );
			var status = notice.find( '.bpfwp-bf2026-status' );
			var mode = $( this ).attr( 'data-dismissal' );
			buttons.prop( 'disabled', true );
			notice.attr( 'aria-busy', 'true' );
			status.text( '' );
			function failed( response ) {
				buttons.prop( 'disabled', false );
				notice.removeAttr( 'aria-busy' );
				status.text( response && response.data && response.data.message ? response.data.message : bpfwp_bf2026_notice.error );
			}
			$.ajax( {
				url: bpfwp_bf2026_notice.url,
				method: 'POST',
				dataType: 'json',
				data: { action: bpfwp_bf2026_notice.action, nonce: bpfwp_bf2026_notice.nonce, dismissal: mode }
			} ).done( function( response ) {
				if ( response && response.success ) notice.remove();
				else failed( response );
			} ).fail( function() { failed(); } );
		} );
	} );
})( jQuery );
