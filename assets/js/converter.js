/* The plugin – Cyrillic ↔ Latin converter for visitors ([nwp_pismo_konvertor]). */
( function () {
	'use strict';

	var cfg = window.nwpPismoKonvertor || {};
	var t = cfg.i18n || {};

	var MAP = {
		'а': 'a', 'б': 'b', 'в': 'v', 'г': 'g', 'д': 'd', 'ђ': 'đ', 'е': 'e', 'ж': 'ž', 'з': 'z', 'и': 'i', 'ј': 'j', 'к': 'k', 'л': 'l', 'љ': 'lj', 'м': 'm',
		'н': 'n', 'њ': 'nj', 'о': 'o', 'п': 'p', 'р': 'r', 'с': 's', 'т': 't', 'ћ': 'ć', 'у': 'u', 'ф': 'f', 'х': 'h', 'ц': 'c', 'ч': 'č', 'џ': 'dž', 'ш': 'š',
		'А': 'A', 'Б': 'B', 'В': 'V', 'Г': 'G', 'Д': 'D', 'Ђ': 'Đ', 'Е': 'E', 'Ж': 'Ž', 'З': 'Z', 'И': 'I', 'Ј': 'J', 'К': 'K', 'Л': 'L', 'Љ': 'Lj', 'М': 'M',
		'Н': 'N', 'Њ': 'Nj', 'О': 'O', 'П': 'P', 'Р': 'R', 'С': 'S', 'Т': 'T', 'Ћ': 'Ć', 'У': 'U', 'Ф': 'F', 'Х': 'H', 'Ц': 'C', 'Ч': 'Č', 'Џ': 'Dž', 'Ш': 'Š',
	};
	var UPPER_DIGRAPH = { 'Љ': 'LJ', 'Њ': 'NJ', 'Џ': 'DŽ' };
	var CYR = /[Ѐ-ӿ]/g;
	var LAT = /[a-zA-ZčćžšđČĆŽŠĐ]/g;

	function isUp( c ) {
		return !! c && c !== c.toLowerCase() && c === c.toUpperCase();
	}

	// Cyrillic → Latin is lossless: ЉУБАВ → LJUBAV, Љубав → Ljubav.
	function toLatin( s ) {
		var out = '';
		for ( var i = 0; i < s.length; i++ ) {
			var ch = s.charAt( i );
			if ( UPPER_DIGRAPH[ ch ] ) {
				out += ( isUp( s.charAt( i + 1 ) ) || ( isUp( s.charAt( i - 1 ) ) && ! /[a-zа-џ]/.test( s.charAt( i + 1 ) ) ) ) ? UPPER_DIGRAPH[ ch ] : MAP[ ch ];
			} else {
				out += Object.prototype.hasOwnProperty.call( MAP, ch ) ? MAP[ ch ] : ch;
			}
		}
		return out;
	}

	function count( re, s ) {
		var m = s.match( re );
		return m ? m.length : 0;
	}

	/*
	 * Take the look of the theme: measure a real theme button and a real form field
	 * (rendered invisibly next to the converter) and hand their styles to the CSS as variables.
	 */
	function probe( box ) {
		var cs = window.getComputedStyle;
		var transparent = function ( c ) {
			return ! c || c === 'transparent' || /rgba\(\s*\d+,\s*\d+,\s*\d+,\s*0\s*\)/.test( c );
		};
		var host = document.createElement( 'div' );
		host.setAttribute( 'aria-hidden', 'true' );
		host.style.cssText = 'position:absolute;left:-9999px;top:0;width:400px;visibility:hidden;pointer-events:none;';
		// Button candidates, most specific first: block themes, Elementor, classic themes.
		host.innerHTML =
			'<div class="wp-block-buttons"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Aa</a></div></div>' +
			'<a class="elementor-button elementor-button-link elementor-size-sm" href="#"><span class="elementor-button-text">Aa</span></a>' +
			'<button type="submit" class="button btn">Aa</button>' +
			'<input type="submit" class="button" value="Aa">' +
			'<form><textarea rows="2">Aa</textarea><input type="text" value="Aa"></form>' +
			'<h4>Aa</h4><p>Aa <a href="#">Aa</a></p>';
		box.parentNode.insertBefore( host, box );
		var btn = null;
		var cands = host.querySelectorAll( '.wp-element-button, .elementor-button, button, input[type=submit]' );
		for ( var i = 0; i < cands.length; i++ ) {
			var st = cs( cands[ i ] );
			if ( ! transparent( st.backgroundColor ) || ( st.borderStyle !== 'none' && parseFloat( st.borderWidth ) > 0 && ! transparent( st.borderColor ) ) ) {
				btn = st;
				break;
			}
		}
		var field = cs( host.querySelector( 'textarea' ) );
		var set = function ( name, val ) {
			if ( val ) {
				box.style.setProperty( name, val );
			}
		};
		if ( btn ) {
			var bg = transparent( btn.backgroundColor ) ? '' : btn.backgroundColor;
			set( '--nwp-pismo-k-btn-bg', bg );
			set( '--nwp-pismo-k-btn-color', btn.color );
			set( '--nwp-pismo-k-btn-border', btn.borderStyle !== 'none' && parseFloat( btn.borderWidth ) > 0 ? btn.borderWidth + ' ' + btn.borderStyle + ' ' + btn.borderColor : '1px solid ' + ( bg || 'currentColor' ) );
			set( '--nwp-pismo-k-btn-radius', btn.borderRadius );
			set( '--nwp-pismo-k-btn-weight', btn.fontWeight );
			set( '--nwp-pismo-k-btn-transform', btn.textTransform );
			set( '--nwp-pismo-k-btn-spacing', btn.letterSpacing );
			set( '--nwp-pismo-k-btn-size', btn.fontSize );
			set( '--nwp-pismo-k-btn-family', btn.fontFamily );
			set( '--nwp-pismo-k-btn-padding', btn.paddingTop + ' ' + btn.paddingRight + ' ' + btn.paddingBottom + ' ' + btn.paddingLeft );
			set( '--nwp-pismo-k-btn-shadow', btn.boxShadow );
			if ( bg ) {
				set( '--nwp-pismo-k-color', bg ); // The theme's button color is the accent of the whole converter.
			}
		}
		if ( field ) {
			var fbg = transparent( field.backgroundColor ) ? '' : field.backgroundColor;
			set( '--nwp-pismo-k-field-bg', fbg );
			set( '--nwp-pismo-k-field-color', field.color );
			set( '--nwp-pismo-k-field-border', field.borderStyle !== 'none' && parseFloat( field.borderWidth ) > 0 ? field.borderWidth + ' ' + field.borderStyle + ' ' + field.borderColor : '' );
			set( '--nwp-pismo-k-field-radius', field.borderRadius );
			set( '--nwp-pismo-k-field-padding', field.paddingTop + ' ' + field.paddingRight + ' ' + field.paddingBottom + ' ' + field.paddingLeft );
			set( '--nwp-pismo-k-field-shadow', field.boxShadow );
		}
		// Headings and links: the labels above the fields look like the theme's headings, "Try an example" like its links.
		var head = cs( host.querySelector( 'h4' ) );
		if ( head ) {
			set( '--nwp-pismo-k-head-color', head.color );
			set( '--nwp-pismo-k-head-family', head.fontFamily );
			set( '--nwp-pismo-k-head-weight', head.fontWeight );
			set( '--nwp-pismo-k-head-transform', head.textTransform );
			set( '--nwp-pismo-k-head-spacing', head.letterSpacing );
		}
		var link = cs( host.querySelector( 'p a' ) );
		if ( link ) {
			set( '--nwp-pismo-k-link-color', link.color );
			set( '--nwp-pismo-k-link-decoration', link.textDecorationLine || link.textDecoration );
		}
		var para = cs( host.querySelector( 'p' ) );
		if ( para ) {
			set( '--nwp-pismo-k-text-color', para.color );
		}
		host.parentNode.removeChild( host );
		box.classList.add( 'is-probed' );
	}

	function init( box ) {
		try {
			probe( box );
		} catch ( e ) {}
		var input = box.querySelector( '.nwp-pismo-k-in' );
		var output = box.querySelector( '.nwp-pismo-k-out' );
		var status = box.querySelector( '.nwp-pismo-k-status' );
		var counter = box.querySelector( '.nwp-pismo-k-count' );
		var detected = box.querySelector( '.nwp-pismo-k-detected' );
		var dj = box.querySelector( '.nwp-pismo-k-dj' );
		var dirButtons = box.querySelectorAll( '.nwp-pismo-k-dir' );
		var kept = box.querySelector( '.nwp-pismo-k-kept' );
		var sample = box.querySelector( '.nwp-pismo-k-sample' );
		var sampleIndex = 0;

		function showKept( list ) {
			if ( ! kept ) {
				return;
			}
			var words = list ? Object.keys( list ) : [];
			if ( ! words.length ) {
				kept.hidden = true;
				return;
			}
			var labels = t.reasons || {};
			var out = kept.querySelector( '.nwp-pismo-k-kept-list' );
			out.textContent = '';
			words.forEach( function ( w ) {
				var chip = document.createElement( 'span' );
				chip.className = 'nwp-pismo-k-chip';
				chip.setAttribute( 'data-nwp-pismo-skip', '' );
				chip.textContent = w;
				var why = labels[ list[ w ] ];
				if ( why ) {
					chip.title = why;
					var small = document.createElement( 'small' );
					small.textContent = why;
					chip.appendChild( small );
				}
				out.appendChild( chip );
			} );
			kept.querySelector( '.nwp-pismo-k-kept-label' ).textContent = t.kept || 'Stayed in Latin:';
			kept.hidden = false;
		}
		var mode = box.getAttribute( 'data-direction' ) || 'auto';
		var timer = null;
		var seq = 0;

		function say( msg ) {
			status.textContent = msg || '';
		}

		function target( text ) {
			if ( mode !== 'auto' ) {
				return mode;
			}
			return count( CYR, text ) > count( LAT, text ) ? 'lat' : 'cir';
		}

		function meta( text, to ) {
			var words = text.trim() ? text.trim().split( /\s+/ ).length : 0;
			counter.textContent = text.length + ' ' + ( t.chars || 'characters' ) + ' · ' + words + ' ' + ( t.words || 'words' );
			detected.textContent = ( mode === 'auto' && text.trim() ) ? ( t.detected || 'Detected:' ) + ' ' + ( to === 'lat' ? t.toLat : t.toCir ) : '';
			dj.parentNode.hidden = ( to === 'lat' && text.trim() !== '' );
		}

		function run() {
			var text = input.value;
			var to = target( text );
			meta( text, to );
			say( '' );
			if ( ! text.trim() ) {
				output.value = '';
				showKept( null );
				return;
			}
			var limit = ( dj.checked && cfg.maxDj && to !== 'lat' ) ? cfg.maxDj : cfg.max;
			if ( limit && text.length > limit ) {
				say( ( t.tooLong || 'Too long:' ) + ' ' + limit );
				return;
			}
			if ( to === 'lat' ) {
				output.value = toLatin( text );
				showKept( null );
				return;
			}
			// Latin → Cyrillic needs the dictionary on the server.
			var my = ++seq;
			box.classList.add( 'is-busy' );
			var xhr = new XMLHttpRequest();
			xhr.open( 'POST', cfg.url, true );
			xhr.setRequestHeader( 'Content-Type', 'application/json' );
			xhr.onload = function () {
				if ( my !== seq ) {
					return; // A newer request is on its way.
				}
				box.classList.remove( 'is-busy' );
				var res = null;
				try {
					res = JSON.parse( xhr.responseText );
				} catch ( e ) {}
				if ( xhr.status === 429 ) {
					say( t.busy );
				} else if ( xhr.status !== 200 || ! res || typeof res.text !== 'string' ) {
					say( t.error );
				} else {
					output.value = res.text;
					showKept( res.kept || null );
				}
			};
			xhr.onerror = function () {
				box.classList.remove( 'is-busy' );
				say( t.error );
			};
			xhr.send( JSON.stringify( { text: text, to: 'cir', dj: !! dj.checked } ) );
		}

		function schedule() {
			window.clearTimeout( timer );
			// Cyrillic → Latin is instant; wait a little before asking the server.
			timer = window.setTimeout( run, target( input.value ) === 'lat' ? 0 : 450 );
		}

		function setMode( m ) {
			mode = m;
			Array.prototype.forEach.call( dirButtons, function ( b ) {
				b.setAttribute( 'aria-pressed', b.getAttribute( 'data-dir' ) === m ? 'true' : 'false' );
			} );
			run();
		}

		input.addEventListener( 'input', schedule );
		dj.addEventListener( 'change', run );
		Array.prototype.forEach.call( dirButtons, function ( b ) {
			b.addEventListener( 'click', function () {
				setMode( b.getAttribute( 'data-dir' ) );
			} );
		} );

		box.querySelector( '.nwp-pismo-k-copy' ).addEventListener( 'click', function () {
			if ( ! output.value ) {
				return;
			}
			var done = function () {
				say( t.copied );
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( output.value ).then( done, function () {
					output.select();
					document.execCommand( 'copy' );
					done();
				} );
			} else {
				output.select();
				document.execCommand( 'copy' );
				done();
			}
		} );

		box.querySelector( '.nwp-pismo-k-swap' ).addEventListener( 'click', function () {
			if ( ! output.value ) {
				return;
			}
			var back = target( input.value ) === 'lat' ? 'cir' : 'lat';
			input.value = output.value;
			if ( mode !== 'auto' ) {
				mode = back;
				setMode( back );
			} else {
				run();
			}
			input.focus();
		} );

		box.querySelector( '.nwp-pismo-k-download' ).addEventListener( 'click', function () {
			if ( ! output.value || ! window.Blob ) {
				return;
			}
			var a = document.createElement( 'a' );
			a.href = URL.createObjectURL( new Blob( [ output.value ], { type: 'text/plain;charset=utf-8' } ) );
			a.download = ( target( input.value ) === 'lat' ? 'latinica' : 'cirilica' ) + '.txt';
			document.body.appendChild( a );
			a.click();
			window.setTimeout( function () {
				URL.revokeObjectURL( a.href );
				a.remove();
			}, 500 );
		} );

		if ( sample && cfg.samples && cfg.samples.length ) {
			sample.addEventListener( 'click', function () {
				var i = sampleIndex % cfg.samples.length;
				input.value = cfg.samples[ i ];
				dj.checked = ( i === cfg.samples.length - 1 ); // The last sample is written without diacritics.
				sampleIndex++;
				if ( mode !== 'auto' ) {
					setMode( 'auto' );
				} else {
					run();
				}
			} );
		}

		box.querySelector( '.nwp-pismo-k-clear' ).addEventListener( 'click', function () {
			input.value = '';
			run();
			input.focus();
		} );

		meta( '', 'cir' );
	}

	function start() {
		Array.prototype.forEach.call( document.querySelectorAll( '.nwp-pismo-konvertor' ), init );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
