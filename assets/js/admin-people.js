( function ( $ ) {
	'use strict';

	var body = $( '#the-list' );

	if ( ! body.length || ! window.icisbPeople ) {
		return;
	}

	function notice( text, type ) {
		$( '.icisb-people-notice' ).remove();
		$( '<div class="notice icisb-people-notice notice-' + type + ' is-dismissible"><p></p></div>' )
			.find( 'p' ).text( text ).end()
			.insertAfter( '.wp-header-end' );
	}

	body.css( 'cursor', 'move' ).sortable( {
		items: 'tr',
		axis: 'y',
		update: function () {
			var ids = body.find( 'tr' ).map( function () {
				return parseInt( this.id.replace( 'post-', '' ), 10 );
			} ).get();

			$.post( window.icisbPeople.url, { action: 'icisb_person_order', nonce: window.icisbPeople.nonce, ids: ids } )
				.done( function () {
					notice( window.icisbPeople.saved, 'success' );
				} )
				.fail( function () {
					notice( window.icisbPeople.error, 'error' );
				} );
		}
	} );
}( window.jQuery ) );
