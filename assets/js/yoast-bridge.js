/**
 * Feeds the service fields into the Yoast SEO content analysis.
 *
 * Yoast reads the post content. Services keep their text in custom fields, so
 * this file adds that text to what Yoast analyses. It changes nothing else.
 * If Yoast is not on the page, nothing happens.
 */
( function () {
	'use strict';

	var settings = window.icisbYoastBridge || {};
	var names = settings.fields || [];
	var box = document.querySelector( '.icisb-service-box' );
	var timer = null;

	if ( ! box || ! names.length ) {
		return;
	}

	function editorText( id, textarea ) {
		var editor = window.tinyMCE && window.tinyMCE.get( id );

		return editor && ! editor.isHidden() ? editor.getContent() : textarea.value;
	}

	// All text of the chosen fields, in page order. Repeater rows count too.
	function serviceText() {
		var parts = [];

		box.querySelectorAll( 'input[type="text"], textarea' ).forEach( function ( field ) {
			var name = field.getAttribute( 'name' ) || '';
			var match = name.match( /^icisb_svc\[([a-z0-9_]+)\]/ );
			var key = match ? match[ 1 ] : ( 'content' === name ? 'extra_content' : '' );

			if ( ! key || -1 === names.indexOf( key ) || field.closest( '.icisb-row-template' ) ) {
				return;
			}

			var value = field.tagName === 'TEXTAREA' && field.id ? editorText( field.id, field ) : field.value;

			if ( value && value.trim() ) {
				parts.push( value );
			}
		} );

		return parts.join( '\n' );
	}

	function refresh() {
		window.clearTimeout( timer );
		timer = window.setTimeout( function () {
			if ( window.YoastSEO && window.YoastSEO.app && window.YoastSEO.app.pluginReloaded ) {
				window.YoastSEO.app.pluginReloaded( 'icisb-core' );
			}
		}, 800 );
	}

	function register() {
		var app = window.YoastSEO && window.YoastSEO.app;

		if ( ! app || ! app.registerPlugin ) {
			return;
		}

		app.registerPlugin( 'icisb-core', { status: 'ready' } );
		app.registerModification(
			'content',
			function ( content ) {
				var extra = serviceText();

				return extra ? content + '\n' + extra : content;
			},
			'icisb-core',
			5
		);

		box.addEventListener( 'input', refresh );
		box.addEventListener( 'click', refresh );

		if ( window.jQuery ) {
			window.jQuery( document ).on( 'tinymce-editor-init', function ( event, editor ) {
				editor.on( 'keyup change', refresh );
			} );
		}
	}

	if ( window.YoastSEO && window.YoastSEO.app ) {
		register();
	} else if ( window.jQuery ) {
		window.jQuery( window ).on( 'YoastSEO:ready', register );
	}
}() );
