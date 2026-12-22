/**
 * The plugin – "Version for the other script" picker in the Media Library
 * (images and files), and the warning while a pair has no script chosen.
 */
( function () {
	'use strict';
	var __ = ( window.wp && window.wp.i18n && window.wp.i18n.__ ) || function ( s ) { return s; };
	var frame = null;

	function esc( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function thumb( att, image ) {
		var sizes = att.sizes || {};
		// The square thumbnail of WordPress is shown 60 × 60; anything else (a file icon, an image
		// without a thumbnail) keeps its proportions at 60 px wide. No style of its own.
		var s = sizes.thumbnail || sizes.medium || sizes.full || { url: image ? att.url : att.icon };
		var square = !! sizes.thumbnail && sizes.thumbnail.width === sizes.thumbnail.height;
		var out = '<img class="nwp-pismo-media-pair-thumb" src="' + esc( s.url ) + '" width="60"' + ( square ? ' height="60"' : '' ) + ' alt="">';
		if ( ! image ) {
			out += ' <span class="nwp-pismo-media-pair-name">' + esc( att.filename || att.title || '' ) + '</span>';
		}
		return out;
	}

	// WordPress error notice while the item is paired but its script is still "Both scripts".
	function warn( root ) {
		var scope = root.closest ? ( root.closest( '.compat-attachment-fields, .compat-item, form, .attachment-details' ) || document ) : document;
		var select = scope.querySelector( '.nwp-pismo-media-script' );
		var input = scope.querySelector( '.nwp-pismo-media-pair-id' );
		var note = scope.querySelector( '.nwp-pismo-media-warn' );
		if ( ! select || ! input || ! note ) {
			return;
		}
		var on = '' !== input.value && '' === select.value;
		note.hidden = ! on;
		if ( on ) {
			select.setAttribute( 'aria-invalid', 'true' );
		} else {
			select.removeAttribute( 'aria-invalid' );
		}
	}

	document.addEventListener( 'change', function ( e ) {
		if ( e.target.classList && ( e.target.classList.contains( 'nwp-pismo-media-script' ) || e.target.classList.contains( 'nwp-pismo-media-pair-id' ) ) ) {
			warn( e.target );
		}
	} );

	document.addEventListener( 'click', function ( e ) {
		var pick = e.target.closest( '.nwp-pismo-media-pick' );
		var unpair = e.target.closest( '.nwp-pismo-media-unpair' );
		if ( ! pick && ! unpair ) {
			return;
		}
		e.preventDefault();
		var box = ( pick || unpair ).closest( '.nwp-pismo-media-pair' );
		var input = box.querySelector( '.nwp-pismo-media-pair-id' );
		var preview = box.querySelector( '.nwp-pismo-media-pair-preview' );
		if ( unpair ) {
			input.value = '';
			preview.innerHTML = '';
			unpair.hidden = true;
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			return;
		}
		var kind = box.getAttribute( 'data-kind' ) || 'image';
		var image = 'image' === kind;
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		var selfId = parseInt( box.getAttribute( 'data-id' ), 10 );
		frame = window.wp.media( {
			title: __( 'Version for the other script', 'nikolic-serbian-cyrillic-latin' ),
			button: { text: image ? __( 'Use this image', 'nikolic-serbian-cyrillic-latin' ) : __( 'Use this file', 'nikolic-serbian-cyrillic-latin' ) },
			library: { type: kind },
			multiple: false
		} );
		frame.on( 'select', function () {
			var att = frame.state().get( 'selection' ).first().toJSON();
			if ( att.id === selfId || ( ! image && att.mime !== kind ) ) {
				return; // Itself, or a file of another type.
			}
			// The details view may have been re-rendered while the picker was open: find the live fields.
			var live = document.querySelector( '.nwp-pismo-media-pair[data-id="' + selfId + '"]' ) || box;
			var liveInput = live.querySelector( '.nwp-pismo-media-pair-id' );
			liveInput.value = att.id;
			live.querySelector( '.nwp-pismo-media-pair-preview' ).innerHTML = thumb( att, image );
			live.querySelector( '.nwp-pismo-media-unpair' ).hidden = false;
			liveInput.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
		// Open on the library list, not on the upload tab (the default remembered mode).
		frame.on( 'open', function () {
			if ( frame.content && 'browse' !== frame.content.mode() ) {
				frame.content.mode( 'browse' );
			}
		} );
		frame.open();
	} );
} )();
