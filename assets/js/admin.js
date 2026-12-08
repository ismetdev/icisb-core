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

	document.querySelectorAll( '.icisb-media' ).forEach( function ( field ) {
		var input = field.querySelector( '.icisb-media-id' );
		var name = field.querySelector( '.icisb-media-name' );
		var frame;

		field.querySelector( '.icisb-media-choose' ).addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = window.wp.media( {
					title: field.dataset.title,
					library: { type: field.dataset.type },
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

		field.querySelector( '.icisb-media-remove' ).addEventListener( 'click', function () {
			input.value = '0';
			name.textContent = '';
		} );
	} );
}() );
