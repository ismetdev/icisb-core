( function () {
	'use strict';

	var table = document.querySelector( '.icisb-sessions tbody' );
	var template = document.getElementById( 'icisb-session-template' );
	var addButton = document.getElementById( 'icisb-add-session' );

	if ( table && template && addButton ) {
		var next = table.rows.length;

		addButton.addEventListener( 'click', function () {
			table.insertAdjacentHTML( 'beforeend', template.innerHTML.replace( /__i__/g, next++ ) );
		} );

		table.addEventListener( 'click', function ( event ) {
			if ( event.target.classList.contains( 'icisb-remove-row' ) ) {
				event.target.closest( 'tr' ).remove();
			}
		} );
	}

	var choose = document.getElementById( 'icisb-brochure-choose' );

	if ( choose ) {
		var input = document.getElementById( 'icisb-brochure-id' );
		var name = document.getElementById( 'icisb-brochure-name' );
		var frame;

		choose.addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = window.wp.media( {
					title: window.icisbAdmin.chooseBrochure,
					library: { type: 'application/pdf' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var file = frame.state().get( 'selection' ).first().toJSON();
					input.value = file.id;
					name.textContent = file.filename;
				} );
			}
			frame.open();
		} );

		document.getElementById( 'icisb-brochure-remove' ).addEventListener( 'click', function () {
			input.value = '0';
			name.textContent = '';
		} );
	}
}() );
