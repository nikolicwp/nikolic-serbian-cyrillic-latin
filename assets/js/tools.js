/* The plugin: Tools (test the transliteration, convert the content, export and import the settings). */
( function () {
	'use strict';
	var apiFetch = window.wp.apiFetch;
	var __ = window.wp.i18n.__;
	var sprintf = window.wp.i18n.sprintf;

	// Tester.
	var input = document.getElementById( 'nwp-pismo-test-in' );
	var output = document.getElementById( 'nwp-pismo-test-out' );
	document.querySelectorAll( '[data-nwp-pismo-test]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			btn.disabled = true;
			apiFetch( {
				path: '/nwp-pismo/v1/convert',
				method: 'POST',
				data: {
					items: [ input.value ],
					to: btn.getAttribute( 'data-nwp-pismo-test' ),
					html: true,
					dj: !! ( document.getElementById( 'nwp-pismo-test-dj' ) || {} ).checked,
				},
			} )
				.then( function ( res ) {
					output.value = res.items[ 0 ];
				} )
				.catch( function ( e ) {
					output.value = ( e && e.message ) || 'Error';
				} )
				.finally( function () {
					btn.disabled = false;
				} );
		} );
	} );
	var copy = document.getElementById( 'nwp-pismo-test-copy' );
	if ( copy ) {
		copy.addEventListener( 'click', function () {
			output.select();
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( output.value );
			} else {
				document.execCommand( 'copy' );
			}
		} );
	}

	// Bulk tools.
	document.querySelectorAll( '[data-nwp-pismo-run]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var box = btn.closest( '.nwp-pismo-bulk' );
			var op = btn.getAttribute( 'data-nwp-pismo-run' );
			var dry = btn.getAttribute( 'data-dry' ) === '1';
			var types = Array.prototype.map.call( box.querySelectorAll( '.nwp-pismo-types:checked' ), function ( el ) {
				return el.value;
			} );
			var fields = Array.prototype.map.call( box.querySelectorAll( '.nwp-pismo-fields:checked' ), function ( el ) {
				return el.value;
			} );
			var toEl = box.querySelector( 'input[name="nwp-pismo-bulk-to"]:checked' );
			var to = toEl ? toEl.value : 'lat';
			var progress = box.querySelector( '.nwp-pismo-progress' );
			var bar = progress.querySelector( '.nwp-pismo-bar' );
			var status = progress.querySelector( '.nwp-pismo-status' );

			var isRestore = op === 'restore' || op === 'slugs_restore' || op === 'terms_restore';
			if ( op !== 'terms' && op !== 'slugs_restore' && op !== 'terms_restore' && ! types.length ) {
				window.alert( __( 'Select at least one content type.', 'nikolic-serbian-cyrillic-latin' ) );
				return;
			}
			if ( ! dry && btn.getAttribute( 'data-confirm' ) && ! window.confirm( __( 'This changes content in the database. Continue? (A backup copy of each post is kept.)', 'nikolic-serbian-cyrillic-latin' ) ) ) {
				return;
			}

			var buttons = box.querySelectorAll( 'button' );
			buttons.forEach( function ( b ) {
				b.disabled = true;
			} );
			progress.hidden = false;
			bar.value = 0;
			status.textContent = __( 'Working…', 'nikolic-serbian-cyrillic-latin' );

			var changed = 0;
			var locked = [];
			var initialTotal = null;
			var restoredSoFar = 0;

			function step( offset ) {
				apiFetch( {
					path: '/nwp-pismo/v1/bulk',
					method: 'POST',
					data: { op: op, to: to, types: types, fields: fields, offset: offset, dry: dry },
				} )
					.then( function ( r ) {
						changed += r.changed;
						if ( r.locked && r.locked.length ) {
							locked = locked.concat( r.locked );
						}
						if ( initialTotal === null ) {
							initialTotal = r.total;
						}
						var done;
						if ( isRestore ) {
							restoredSoFar += r.done;
							done = dry ? r.total : restoredSoFar;
						} else {
							done = r.done;
						}
						var pct = initialTotal ? Math.min( 100, Math.round( ( done / initialTotal ) * 100 ) ) : 100;
						bar.value = pct;
						if ( r.next !== null && r.next !== undefined ) {
							status.textContent = sprintf( /* translators: 1: posts done, 2: all posts */ __( 'Processed %1$d of %2$d…', 'nikolic-serbian-cyrillic-latin' ), done, initialTotal );
							step( r.next );
							return;
						}
						bar.value = 100;
						if ( isRestore ) {
							status.textContent = dry
								? sprintf( /* translators: %d: number of posts */ __( 'Posts with a saved previous version: %d', 'nikolic-serbian-cyrillic-latin' ), r.total )
								: sprintf( /* translators: %d: number of posts */ __( 'Done. Restored: %d', 'nikolic-serbian-cyrillic-latin' ), changed );
						} else {
							status.textContent = dry
								? sprintf( /* translators: 1: posts checked, 2: posts that would change */ __( 'Checked %1$d, would change: %2$d', 'nikolic-serbian-cyrillic-latin' ), initialTotal, changed )
								: sprintf( /* translators: 1: posts checked, 2: posts changed */ __( 'Done. Checked %1$d, changed: %2$d', 'nikolic-serbian-cyrillic-latin' ), initialTotal, changed );
							if ( locked.length ) {
								/* translators: %s: titles of posts */
								status.textContent += ' ' + sprintf( __( 'Skipped because someone is editing them: %s. Run it again later.', 'nikolic-serbian-cyrillic-latin' ), locked.join( ', ' ) );
							}
						}
						finish();
					} )
					.catch( function ( e ) {
						status.textContent = ( e && e.message ) || 'Error';
						finish();
					} );
			}
			function finish() {
				buttons.forEach( function ( b ) {
					b.disabled = false;
				} );
			}
			step( 0 );
		} );
	} );

	// Export and import of the settings (JSON).
	var exp = document.getElementById( 'nwp-pismo-export' );
	if ( exp ) {
		exp.addEventListener( 'click', function () {
			apiFetch( { path: '/nwp-pismo/v1/settings' } ).then( function ( data ) {
				var blob = new Blob( [ JSON.stringify( data, null, 2 ) ], { type: 'application/json' } );
				var a = document.createElement( 'a' );
				a.href = URL.createObjectURL( blob );
				a.download = 'nikolic-serbian-cyrillic-latin-' + window.location.hostname + '.json';
				document.body.appendChild( a );
				a.click();
				a.remove();
			} );
		} );
	}

	var imp = document.getElementById( 'nwp-pismo-import' );
	if ( imp ) {
		var impStatus = document.querySelector( '.nwp-pismo-import-status' );
		imp.addEventListener( 'click', function () {
			var file = document.getElementById( 'nwp-pismo-import-file' ).files[ 0 ];
			if ( ! file ) {
				impStatus.textContent = __( 'Choose a file first.', 'nikolic-serbian-cyrillic-latin' );
				return;
			}
			var reader = new FileReader();
			reader.onload = function () {
				var data;
				try {
					data = JSON.parse( reader.result );
				} catch ( e ) {
					impStatus.textContent = __( 'This is not a settings file of this plugin.', 'nikolic-serbian-cyrillic-latin' );
					return;
				}
				data.merge = document.getElementById( 'nwp-pismo-import-merge' ).checked;
				apiFetch( { path: '/nwp-pismo/v1/settings', method: 'POST', data: data } )
					.then( function () {
						impStatus.textContent = __( 'Imported. Reloading…', 'nikolic-serbian-cyrillic-latin' );
						window.setTimeout( function () {
							window.location.reload();
						}, 800 );
					} )
					.catch( function ( e ) {
						impStatus.textContent = ( e && e.message ) || 'Error';
					} );
			};
			reader.readAsText( file );
		} );
	}

	// Forms that ask before submitting (e.g. restoring the Cyrillic shop addresses).
	document.querySelectorAll( 'form[data-confirm]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			if ( ! window.confirm( form.getAttribute( 'data-confirm' ) ) ) {
				e.preventDefault();
			}
		} );
	} );
} )();
