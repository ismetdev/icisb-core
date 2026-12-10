( function () {
	'use strict';

	var box = document.querySelector( '.icisb-service-box' );

	if ( ! box ) {
		return;
	}

	// Character counters. They advise and never block.
	function updateCounter( counter ) {
		var input = document.getElementById( counter.dataset.icisbCounter );
		var target = parseInt( counter.dataset.target, 10 );

		if ( ! input ) {
			return;
		}

		var length = input.value.length;

		counter.textContent = counter.dataset.template.replace( '%1$s', length ).replace( '%2$s', target );
		counter.classList.toggle( 'icisb-counter--over', length > target );
	}

	function updateCounters() {
		box.querySelectorAll( '[data-icisb-counter]' ).forEach( updateCounter );
	}

	box.addEventListener( 'input', updateCounters );
	updateCounters();

	// Repeaters: add, remove and move rows. PHP reads the rows in page order.
	box.querySelectorAll( '.icisb-repeater' ).forEach( function ( repeater ) {
		var rows = repeater.querySelector( '.icisb-rows' );
		var template = repeater.querySelector( '.icisb-row-template' );
		var add = repeater.querySelector( '.icisb-row-add' );
		var next = parseInt( repeater.dataset.next, 10 ) || 0;
		var max = parseInt( repeater.dataset.max, 10 ) || 20;

		function toggleAdd() {
			add.disabled = rows.children.length >= max;
		}

		add.addEventListener( 'click', function () {
			if ( rows.children.length >= max ) {
				return;
			}

			rows.insertAdjacentHTML( 'beforeend', template.innerHTML.replace( /__i__/g, next++ ) );
			updateCounters();
			toggleAdd();

			var field = rows.lastElementChild.querySelector( 'input, textarea' );

			if ( field ) {
				field.focus();
			}
		} );

		rows.addEventListener( 'click', function ( event ) {
			var row = event.target.closest( '.icisb-row' );

			if ( ! row ) {
				return;
			}

			if ( event.target.classList.contains( 'icisb-row-remove' ) ) {
				row.remove();
				toggleAdd();
			} else if ( event.target.classList.contains( 'icisb-row-up' ) && row.previousElementSibling ) {
				rows.insertBefore( row, row.previousElementSibling );
			} else if ( event.target.classList.contains( 'icisb-row-down' ) && row.nextElementSibling ) {
				rows.insertBefore( row.nextElementSibling, row );
			}
		} );

		toggleAdd();
	} );
}() );
