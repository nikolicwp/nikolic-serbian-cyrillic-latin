/* The plugin: font check (Tools). */
( function () {
	'use strict';
	var apiFetch = window.wp.apiFetch;
	var __ = window.wp.i18n.__;

	// Font check: loads the home page in a hidden frame (in the dashboard only) and measures
	// whether the theme fonts have Cyrillic and č ć š ž đ. The result is saved for the dashboard.
	var GENERIC = /^(serif|sans-serif|monospace|cursive|fantasy|system-ui|ui-sans-serif|ui-serif|ui-monospace|ui-rounded|-apple-system|blinkmacsystemfont|emoji|math|fangsong|inherit|initial)$/i;
	var CYR = 'ЖЉЂЋЏШЧжљђћџшч';
	var LAT = 'čćšžđČĆŠŽĐ';
	var roles = [
		[ 'body, p, li', __( 'Text', 'nikolic-serbian-cyrillic-latin' ) ],
		[ 'h1, h2, h3, h4, .wp-block-heading, .entry-title', __( 'Headings', 'nikolic-serbian-cyrillic-latin' ) ],
		[ 'nav a, .menu a, header a, .wp-block-navigation a', __( 'Menu', 'nikolic-serbian-cyrillic-latin' ) ],
		[ 'button, .button, .wp-block-button__link, input[type="submit"]', __( 'Buttons', 'nikolic-serbian-cyrillic-latin' ) ],
	];
	var measure = function ( doc, family, fallback, text ) {
		var c = doc.createElement( 'canvas' ).getContext( '2d' );
		c.font = '72px ' + ( family ? '"' + family + '", ' : '' ) + fallback;
		return c.measureText( text ).width;
	};
	var missingIn = function ( doc, family, chars ) {
		var missing = [];
		chars.split( '' ).forEach( function ( ch ) {
			var a = measure( doc, family, 'monospace', ch ) !== measure( doc, '', 'monospace', ch );
			var b = measure( doc, family, 'serif', ch ) !== measure( doc, '', 'serif', ch );
			if ( ! a && ! b ) {
				missing.push( ch );
			}
		} );
		return missing;
	};
	var runFontCheck = function ( url, done ) {
		var frame = document.createElement( 'iframe' );
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.setAttribute( 'tabindex', '-1' );
		frame.name = 'nwp-pismo-fontcheck'; // The site does not remember a script for this check.
		frame.style.cssText = 'position:absolute;left:-9999px;top:0;width:1280px;height:900px;border:0;visibility:hidden';
		frame.src = url;
		var finish = function ( result ) {
			if ( frame.parentNode ) {
				frame.parentNode.removeChild( frame );
			}
			done( result );
		};
		var timer = setTimeout( function () {
			finish( null );
		}, 45000 );
		frame.addEventListener( 'load', function () {
			var doc, win;
			try {
				doc = frame.contentDocument;
				win = frame.contentWindow;
			} catch ( e ) {
				clearTimeout( timer );
				finish( null );
				return;
			}
			if ( ! doc || ! win || ! doc.body ) {
				// The front page refuses to be framed (X-Frame-Options, frame-ancestors): nothing to measure.
				clearTimeout( timer );
				finish( null );
				return;
			}
			var families = {};
			roles.forEach( function ( r ) {
				var el = doc.querySelector( r[ 0 ] );
				if ( ! el ) {
					return;
				}
				var fam = ( win.getComputedStyle( el ).fontFamily || '' ).split( ',' )[ 0 ].replace( /["']/g, '' ).trim();
				if ( ! fam || GENERIC.test( fam ) ) {
					return;
				}
				families[ fam ] = families[ fam ] || [];
				if ( families[ fam ].indexOf( r[ 1 ] ) === -1 ) {
					families[ fam ].push( r[ 1 ] );
				}
			} );
			var names = Object.keys( families );
			var loads = [];
			names.forEach( function ( f ) {
				if ( doc.fonts && doc.fonts.load ) {
					[ CYR, LAT, 'abcABC' ].forEach( function ( t ) {
						loads.push( doc.fonts.load( '16px "' + f + '"', t ).catch( function () {} ) );
					} );
				}
			} );
			Promise.all( loads ).then( function () {
				clearTimeout( timer );
				finish(
					names.map( function ( f ) {
						var unknown = missingIn( doc, f, 'abcR' ).length === 4;
						return {
							name: f,
							roles: families[ f ],
							cyr: unknown ? [] : missingIn( doc, f, CYR ),
							lat: unknown ? [] : missingIn( doc, f, LAT ),
							unknown: unknown,
						};
					} )
				);
			} );
		} );
		document.body.appendChild( frame );
	};
	var saveFontCheck = function ( fonts ) {
		return apiFetch( { path: '/nwp-pismo/v1/fontcheck', method: 'POST', data: { fonts: fonts } } );
	};

	var fontBtn = document.getElementById( 'nwp-pismo-fontcheck' );
	if ( fontBtn ) {
		var status = document.querySelector( '.nwp-pismo-font-status' );
		var table = document.querySelector( '.nwp-pismo-fonts' );
		var tip = document.querySelector( '.nwp-pismo-font-tip' );
		var cell = function ( tr, text ) {
			var td = document.createElement( 'td' );
			td.textContent = text;
			tr.appendChild( td );
		};
		fontBtn.addEventListener( 'click', function () {
			fontBtn.disabled = true;
			status.textContent = __( 'Loading the site…', 'nikolic-serbian-cyrillic-latin' );
			runFontCheck( fontBtn.getAttribute( 'data-url' ), function ( fonts ) {
				fontBtn.disabled = false;
				if ( ! fonts ) {
					status.textContent = __( 'The site could not be opened for checking.', 'nikolic-serbian-cyrillic-latin' );
					return;
				}
				saveFontCheck( fonts ).then( function ( res ) {
					var old = document.querySelector( '.nwp-pismo-font-warnings' );
					if ( old ) {
						old.parentNode.removeChild( old );
					}
					if ( res && res.warnings && res.warnings.length ) {
						var box = document.createElement( 'div' );
						box.className = 'notice notice-warning inline nwp-pismo-font-warnings';
						res.warnings.forEach( function ( w ) {
							var p = document.createElement( 'p' );
							p.textContent = w;
							box.appendChild( p );
						} );
						table.parentNode.insertBefore( box, tip );
					}
				} ).catch( function () {} );
				if ( ! fonts.length ) {
					table.hidden = true;
					status.textContent = __( 'The theme uses the system fonts of the device: they support both scripts.', 'nikolic-serbian-cyrillic-latin' );
					return;
				}
				var tbody = table.querySelector( 'tbody' );
				tbody.innerHTML = '';
				var problems = 0;
				var unknown = 0;
				fonts.forEach( function ( f ) {
					var tr = document.createElement( 'tr' );
					cell( tr, f.name );
					cell( tr, f.roles.join( ', ' ) );
					if ( f.unknown ) {
						unknown++;
						cell( tr, __( 'not loaded: cannot check', 'nikolic-serbian-cyrillic-latin' ) );
						cell( tr, '–' );
					} else {
						problems += ( f.cyr.length ? 1 : 0 ) + ( f.lat.length ? 1 : 0 );
						cell( tr, f.cyr.length ? __( 'missing', 'nikolic-serbian-cyrillic-latin' ) + ': ' + f.cyr.join( ' ' ) : '✓' );
						cell( tr, f.lat.length ? __( 'missing', 'nikolic-serbian-cyrillic-latin' ) + ': ' + f.lat.join( ' ' ) : '✓' );
					}
					tbody.appendChild( tr );
				} );
				table.hidden = false;
				tip.hidden = ! problems;
				if ( problems ) {
					status.textContent = __( 'Some fonts are missing letters.', 'nikolic-serbian-cyrillic-latin' );
				} else if ( unknown ) {
					status.textContent = __( 'Some fonts could not be checked because they are not loaded on the home page.', 'nikolic-serbian-cyrillic-latin' );
				} else {
					status.textContent = __( 'All fonts support both scripts.', 'nikolic-serbian-cyrillic-latin' );
				}
			} );
		} );
	}
} )();
