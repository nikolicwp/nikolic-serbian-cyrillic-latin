/* The plugin: Dictionary → Check words on your site. The scan reads the site in steps, saves the
   result and opens the list again with it. */
( function () {
	'use strict';
	var btn = document.getElementById( 'nwp-pismo-scan' );
	if ( ! btn ) {
		return;
	}
	var apiFetch = window.wp.apiFetch;
	var __ = window.wp.i18n.__;
	var sprintf = window.wp.i18n.sprintf;
	var status = document.querySelector( '.nwp-pismo-scan-status' );

	btn.addEventListener( 'click', function () {
		btn.disabled = true;
		btn.classList.add( 'updating-message' );
		var found = {};
		var lorem = {};
		status.textContent = __( 'Scanning…', 'nikolic-serbian-cyrillic-latin' );
		function fail( e ) {
			status.textContent = ( e && e.message ) || 'Error';
			btn.disabled = false;
			btn.classList.remove( 'updating-message' );
		}
		function step( offset ) {
			apiFetch( { path: '/nwp-pismo/v1/scan', method: 'POST', data: { offset: offset } } )
				.then( function ( r ) {
					( r.lorem || [] ).forEach( function ( id ) {
						lorem[ id ] = true;
					} );
					r.words.forEach( function ( w ) {
						var k = w.word.toLowerCase();
						if ( found[ k ] ) {
							found[ k ].count += w.count;
							( w.sources || [] ).forEach( function ( id ) {
								if ( found[ k ].sources.length < 3 && found[ k ].sources.indexOf( id ) === -1 ) {
									found[ k ].sources.push( id );
								}
							} );
						} else {
							found[ k ] = { word: w.word, count: w.count, context: w.context || '', sources: w.sources || [] };
						}
					} );
					if ( r.next !== null && r.next !== undefined ) {
						status.textContent = sprintf( /* translators: 1: posts scanned, 2: all posts */ __( 'Scanning… %1$d of %2$d', 'nikolic-serbian-cyrillic-latin' ), r.done, r.total );
						step( r.next );
						return;
					}
					status.textContent = __( 'Saving…', 'nikolic-serbian-cyrillic-latin' );
					return apiFetch( {
						path: '/nwp-pismo/v1/scan/last',
						method: 'POST',
						data: {
							words: Object.keys( found ).map( function ( k ) {
								return found[ k ];
							} ),
							lorem: Object.keys( lorem ).map( Number ),
						},
					} ).then( function () {
						var url = new window.URL( window.location.href );
						[ 'group', 's', 'paged', 'nwp_pismo_msg', 'nwp_pismo_n' ].forEach( function ( k ) {
							url.searchParams.delete( k );
						} );
						url.searchParams.set( 'sec', 'scan' );
						window.location.assign( url.toString() );
					} );
				} )
				.catch( fail );
		}
		step( 0 );
	} );
} )();
