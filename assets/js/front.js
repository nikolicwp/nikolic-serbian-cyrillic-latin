/* The plugin – public site: dropdown switcher and transliteration of text added later by scripts. */
( function () {
	'use strict';

	// Dropdown switcher.
	document.addEventListener( 'change', function ( e ) {
		var el = e.target;
		if ( el && el.classList && el.classList.contains( 'nwp-pismo-switcher-select' ) && el.value ) {
			window.location.href = el.value;
		}
	} );

	// Floating switcher: stays above bars and windows fixed at the bottom of the screen (cookie
	// notices, shortcut bars, "add to cart" bars, chat buttons …) of any theme or plugin, and goes
	// back down when they close; at the end of the page it stays clear of the texts and links of the
	// footer. Extra elements: data-nwp-pismo-avoid (selectors). Others can ask for
	// a new check with the event "nwp-pismo:floating-update".
	( function () {
		var sw = document.querySelector( '.nwp-pismo-floating[data-nwp-pismo-avoid]' );
		if ( ! sw || ! document.elementsFromPoint || ! window.getComputedStyle ) {
			return;
		}
		var GAP = 8;
		var lift = 0;
		var extra = ( sw.getAttribute( 'data-nwp-pismo-avoid' ) || '' ).split( ',' ).map( function ( x ) { return x.trim(); } ).filter( function ( x ) {
			if ( ! x ) { return false; }
			try { document.querySelector( x ); return true; } catch ( e ) { return false; }
		} );
		function shown( el, r ) {
			var cs = window.getComputedStyle( el );
			return r.width > 0 && r.height > 0 && 'hidden' !== cs.visibility && 'none' !== cs.display && parseFloat( cs.opacity ) > 0.05;
		}
		// The nearest fixed (or bottom-sticky) box the element belongs to.
		function fixedBox( el ) {
			for ( ; el && el !== document.body && el !== document.documentElement; el = el.parentElement ) {
				if ( el === sw || sw.contains( el ) ) { return null; }
				var cs = window.getComputedStyle( el );
				if ( 'fixed' === cs.position || ( 'sticky' === cs.position && 'auto' !== cs.bottom ) ) { return el; }
			}
			return null;
		}
		// The footer of the page: near the end of the page the switcher would stay over its texts and
		// links for good. It is moved up to the nearest free place (above the row it would cover),
		// by as much as the page is scrolled into the footer, so it rises with the page and does not jump.
		function footerLift( H, r0, base ) {
			var cap = Math.round( H * 0.6 );
			var dist = Math.max( 0, document.documentElement.scrollHeight - ( window.pageYOffset + H ) );
			if ( dist >= cap ) { return 0; }
			var rects = [];
			var add = function ( r ) {
				if ( r.width > 0 && r.height > 0 && r.right > r0.left && r.left < r0.right ) { rects.push( [ r.top - dist - GAP, r.bottom - dist + GAP ] ); }
			};
			document.querySelectorAll( 'footer, [role="contentinfo"], .site-footer, #colophon, #footer' ).forEach( function ( foot ) {
				if ( foot.closest( 'article, main, aside, nav, [role="main"]' ) || sw.contains( foot ) || foot.contains( sw ) ) { return; }
				var fr = foot.getBoundingClientRect();
				if ( ! shown( foot, fr ) || 'fixed' === window.getComputedStyle( foot ).position ) { return; }
				var walker = document.createTreeWalker( foot, window.NodeFilter.SHOW_TEXT, null );
				var range = document.createRange();
				for ( var node = walker.nextNode(); node; node = walker.nextNode() ) {
					if ( ! /\S/.test( node.nodeValue ) ) { continue; }
					range.selectNodeContents( node );
					Array.prototype.forEach.call( range.getClientRects(), add );
				}
				foot.querySelectorAll( 'a, img, svg, video, iframe, input, button, select, textarea' ).forEach( function ( el ) { add( el.getBoundingClientRect() ); } );
			} );
			if ( ! rects.length ) { return 0; }
			// Places to try, from the lowest: where it is, then just above each thing it could cover.
			var h = sw.offsetHeight;
			var floor = H - base;
			var tries = [ 0 ].concat( rects.map( function ( r ) { return Math.ceil( floor - r[0] ); } ).filter( function ( l ) { return l > 0 && l <= cap; } ).sort( function ( x, y ) { return x - y; } ) );
			for ( var i = 0; i < tries.length; i++ ) {
				var bottom = floor - tries[ i ];
				var top = bottom - h;
				var free = rects.every( function ( r ) { return r[1] <= top || r[0] >= bottom; } );
				if ( free ) { return Math.max( 0, tries[ i ] - dist ); }
			}
			return 0;
		}
		function measure() {
			var cs = window.getComputedStyle( sw );
			if ( 'none' === cs.display ) { return; }
			var H = window.innerHeight;
			var r0 = sw.getBoundingClientRect();
			var base = parseFloat( cs.getPropertyValue( '--nwp-pismo-at-bottom' ) ) || 0;
			var bottom = H - base;
			// The band that is probed: from the bottom edge of the screen up to the top of the switcher in
			// its current (already lifted) place, so a box that appeared under the lifted switcher is seen too.
			var top = bottom - lift - sw.offsetHeight;
			var need = 0;
			var seen = [];
			var consider = function ( box ) {
				if ( ! box || seen.indexOf( box ) !== -1 ) { return; }
				seen.push( box );
				var r = box.getBoundingClientRect();
				if ( ! shown( box, r ) || r.height > H * 0.6 || r.top < H * 0.25 || r.top >= bottom || r.right <= r0.left || r.left >= r0.right ) { return; }
				need = Math.max( need, ( H - r.top ) + GAP - base );
			};
			// Probe points every 8 px across the whole width of the switcher, so a small button (a theme's
			// "back to top", 40 px) under any part of it is found, not only under the ends and the middle.
			var xs = [];
			for ( var px = r0.left + 3; px < r0.right - 3; px += 8 ) { xs.push( px ); }
			xs.push( r0.right - 3 );
			for ( var y = H - 2; y >= top; y -= 6 ) {
				for ( var i = 0; i < xs.length; i++ ) {
					var stack = document.elementsFromPoint( xs[ i ], y );
					for ( var j = 0; j < stack.length; j++ ) {
						if ( stack[ j ] !== sw && ! sw.contains( stack[ j ] ) ) { consider( fixedBox( stack[ j ] ) ); }
					}
				}
			}
			extra.forEach( function ( sel ) {
				document.querySelectorAll( sel ).forEach( consider );
			} );
			need = Math.max( need, footerLift( H, r0, base ) );
			need = Math.min( Math.max( 0, Math.round( need ) ), Math.round( H * 0.6 ) );
			if ( Math.abs( need - lift ) > 1 ) {
				lift = need;
				sw.style.setProperty( '--nwp-pismo-lift', lift + 'px' );
				sw.classList.toggle( 'nwp-pismo-floating-lifted', lift > 0 );
			}
		}
		var timer = null;
		var last = 0;
		function schedule() {
			if ( timer ) { return; }
			var wait = Math.max( 0, 150 - ( Date.now() - last ) );
			timer = window.setTimeout( function () {
				timer = null;
				last = Date.now();
				( window.requestAnimationFrame || window.setTimeout )( measure );
			}, wait );
		}
		[ 'load', 'resize', 'orientationchange', 'nwp-pismo:floating-update' ].forEach( function ( ev ) { window.addEventListener( ev, schedule ); } );
		document.addEventListener( 'nwp-pismo:floating-update', schedule );
		window.addEventListener( 'scroll', schedule, { passive: true } );
		document.addEventListener( 'transitionend', schedule, true );
		document.addEventListener( 'animationend', schedule, true );
		document.addEventListener( 'click', function () { window.setTimeout( schedule, 350 ); }, true );
		if ( window.MutationObserver ) {
			new window.MutationObserver( function ( list ) {
				for ( var k = 0; k < list.length; k++ ) {
					if ( list[ k ].target !== sw && ! sw.contains( list[ k ].target ) ) { schedule(); return; }
				}
			} ).observe( document.body, { childList: true, subtree: true, attributes: true, attributeFilter: [ 'class', 'style', 'hidden', 'open', 'data-state', 'aria-hidden' ] } );
		}
		// Banners often appear a moment after the page (consent scripts): look again for a while.
		[ 0, 400, 1200, 2500, 5000 ].forEach( function ( t ) { window.setTimeout( schedule, t ); } );
		window.nwpPismoFloatingUpdate = schedule;
	}() );

	var cfg = window.nwpPismoLive;
	if ( ! cfg || ! window.MutationObserver ) {
		return;
	}

	var TO_LAT = 'lat' === cfg.script;
	var CYR = /[Ѐ-ӿ]/;
	var LAT = /[a-zA-ZčćžšđČĆŽŠĐ]/;
	var MAP = {
		'а': 'a', 'б': 'b', 'в': 'v', 'г': 'g', 'д': 'd', 'ђ': 'đ', 'е': 'e', 'ж': 'ž', 'з': 'z', 'и': 'i', 'ј': 'j', 'к': 'k', 'л': 'l', 'љ': 'lj', 'м': 'm',
		'н': 'n', 'њ': 'nj', 'о': 'o', 'п': 'p', 'р': 'r', 'с': 's', 'т': 't', 'ћ': 'ć', 'у': 'u', 'ф': 'f', 'х': 'h', 'ц': 'c', 'ч': 'č', 'џ': 'dž', 'ш': 'š',
		'А': 'A', 'Б': 'B', 'В': 'V', 'Г': 'G', 'Д': 'D', 'Ђ': 'Đ', 'Е': 'E', 'Ж': 'Ž', 'З': 'Z', 'И': 'I', 'Ј': 'J', 'К': 'K', 'Л': 'L', 'Љ': 'Lj', 'М': 'M',
		'Н': 'N', 'Њ': 'Nj', 'О': 'O', 'П': 'P', 'Р': 'R', 'С': 'S', 'Т': 'T', 'Ћ': 'Ć', 'У': 'U', 'Ф': 'F', 'Х': 'H', 'Ц': 'C', 'Ч': 'Č', 'Џ': 'Dž', 'Ш': 'Š',
	};
	var UPPER_DIGRAPH = { 'Љ': 'LJ', 'Њ': 'NJ', 'Џ': 'DŽ' };

	// Cyrillic → Latin (lossless), same rules as the server: ЉУБАВ → LJUBAV, Љубав → Ljubav.
	function toLatin( s ) {
		var out = '';
		for ( var i = 0; i < s.length; i++ ) {
			var ch = s.charAt( i );
			if ( UPPER_DIGRAPH[ ch ] ) {
				var prev = s.charAt( i - 1 );
				var next = s.charAt( i + 1 );
				var isUp = function ( c ) {
					return c && c !== c.toLowerCase() && c === c.toUpperCase();
				};
				out += ( isUp( next ) || isUp( prev ) ) ? UPPER_DIGRAPH[ ch ] : MAP[ ch ];
			} else {
				out += MAP.hasOwnProperty( ch ) ? MAP[ ch ] : ch;
			}
		}
		return out;
	}

	var SKIP_TAGS = /^(SCRIPT|STYLE|TEXTAREA|CODE|PRE|KBD|SAMP|VAR|NOSCRIPT|SVG|MATH|TEMPLATE|IFRAME)$/;
	var SKIP_CLASS = /(^|\s)(nwp-pismo-skip|notranslate|no-translit|wpml-ls|lang-item|trp-|weglot|wg-|pll-|glink|gt_|gtranslate|language-switcher|lang-switcher)/;
	var extra = ( cfg.skip || [] ).filter( Boolean ).concat( TO_LAT ? [ 'nwp-pismo-skip-lat' ] : [ 'nwp-pismo-skip-cir' ] );

	function skipped( el ) {
		for ( var n = el; n && n.nodeType === 1; n = n.parentNode ) {
			if ( SKIP_TAGS.test( n.nodeName ) || n.isContentEditable ) {
				return true;
			}
			var cls = typeof n.className === 'string' ? n.className : '';
			if ( cls && ( SKIP_CLASS.test( cls ) || extra.some( function ( c ) {
				return ( ' ' + cls + ' ' ).indexOf( ' ' + c + ' ' ) > -1;
			} ) ) ) {
				return true;
			}
			if ( n.getAttribute ) {
				if ( n.getAttribute( 'translate' ) === 'no' || n.hasAttribute( 'data-no-translation' ) || n.hasAttribute( 'data-nwp-pismo-skip' ) ) {
					return true;
				}
				var lang = n.getAttribute( 'lang' );
				if ( lang && n.nodeName !== 'HTML' && ! /^(sr|bs|me|cnr)/i.test( lang ) ) {
					return true;
				}
			}
		}
		return false;
	}

	var ATTRS = [ 'placeholder', 'title', 'alt', 'aria-label' ];
	var done = typeof WeakMap === 'function' ? new WeakMap() : null;
	var queue = [];
	var timer = null;
	var cache = {};

	function needs( text ) {
		return TO_LAT ? CYR.test( text ) : LAT.test( text );
	}

	// Remote conversion (Latin → Cyrillic needs the dictionary on the server).
	function flush() {
		timer = null;
		var batch = queue.splice( 0, cfg.max || 50 );
		if ( ! batch.length ) {
			return;
		}
		var items = [];
		batch.forEach( function ( job ) {
			if ( items.indexOf( job.text ) === -1 ) {
				items.push( job.text );
			}
		} );
		var xhr = new XMLHttpRequest();
		xhr.open( 'POST', cfg.url, true );
		xhr.setRequestHeader( 'Content-Type', 'application/json' );
		xhr.onload = function () {
			var res;
			try {
				res = JSON.parse( xhr.responseText );
			} catch ( e ) {
				return;
			}
			if ( ! res || ! res.items ) {
				return;
			}
			items.forEach( function ( t, i ) {
				cache[ t ] = res.items[ i ];
			} );
			batch.forEach( apply );
			if ( queue.length ) {
				timer = window.setTimeout( flush, 250 );
			}
		};
		xhr.send( JSON.stringify( { items: items } ) );
	}

	function apply( job ) {
		var result = cache[ job.text ];
		if ( typeof result !== 'string' ) {
			return;
		}
		if ( job.attr ) {
			if ( job.node.getAttribute( job.attr ) === job.text ) {
				job.node.setAttribute( job.attr, result );
				mark( job.node, job.attr, result );
			}
		} else if ( job.node.nodeValue === job.text ) {
			job.node.nodeValue = result;
			mark( job.node, '', result );
		}
	}

	function mark( node, attr, value ) {
		if ( done ) {
			var m = done.get( node ) || {};
			m[ attr || '#text' ] = value;
			done.set( node, m );
		}
	}

	function already( node, attr, value ) {
		if ( ! done ) {
			return false;
		}
		var m = done.get( node );
		return !! m && m[ attr || '#text' ] === value;
	}

	// E-mail addresses added by scripts (Cloudflare e-mail protection, anti-spam plugins that build the
	// address from pieces, text written backwards and turned with CSS) stay exactly as they are, also
	// when split over several elements.
	var EMAIL_FWD = /[A-Za-z0-9._%+\-]+@[A-Za-z0-9\-]+(?:\.[A-Za-z0-9\-]+)+/g;
	var EMAIL_REV = /[A-Za-z]{2,}(?:\.[A-Za-z0-9\-]+)+@[A-Za-z0-9._%+\-]+/g;
	var INLINE = /^(SPAN|B|I|EM|STRONG|SMALL|U|S|BDI|BDO|FONT|CODE|MARK|SUB|SUP|A|ABBR|KBD|SAMP|VAR|INS|DEL)$/;

	function emailRanges( str ) {
		var out = [];
		[ EMAIL_FWD, EMAIL_REV ].forEach( function ( re ) {
			var m;
			re.lastIndex = 0;
			while ( ( m = re.exec( str ) ) ) { out.push( [ m.index, m.index + m[ 0 ].length ] ); }
		} );
		return out;
	}

	// Parts of a text node that belong to an e-mail address: [start, end] pairs within the node.
	function emailParts( node ) {
		var box = node.parentNode;
		for ( var k = 0; k < 4 && box && box.parentNode && INLINE.test( box.nodeName ); k++ ) { box = box.parentNode; }
		if ( ! box || -1 === ( box.textContent || '' ).indexOf( '@' ) ) { return []; }
		var tw = document.createTreeWalker( box, 4 /* text */, null, false );
		var flat = '';
		var at = -1;
		var n;
		while ( ( n = tw.nextNode() ) ) {
			if ( n === node ) { at = flat.length; }
			flat += n.nodeValue;
		}
		if ( at < 0 ) { return []; }
		var end = at + node.nodeValue.length;
		var parts = [];
		emailRanges( flat ).forEach( function ( r ) {
			var a = Math.max( at, r[ 0 ] );
			var b = Math.min( end, r[ 1 ] );
			if ( a < b ) { parts.push( [ a - at, b - at ] ); }
		} );
		return parts;
	}

	function handle( node, attr, text ) {
		if ( ! text || ! needs( text ) || already( node, attr, text ) ) {
			return;
		}
		if ( ! TO_LAT && ! attr && node.parentNode ) {
			var parts = emailParts( node );
			if ( parts.length ) {
				var whole = 1 === parts.length && 0 === parts[ 0 ][ 0 ] && parts[ 0 ][ 1 ] >= text.length;
				if ( whole ) {
					mark( node, '', text );
					return;
				}
				// Split off the address so that only the words around it are converted.
				var p0 = parts[ 0 ];
				if ( p0[ 0 ] > 0 ) {
					node.splitText( p0[ 0 ] ); // The rest becomes a new node and is handled on its own.
					handle( node, '', node.nodeValue );
					return;
				}
				var rest = node.splitText( p0[ 1 ] );
				mark( node, '', node.nodeValue );
				handle( rest, '', rest.nodeValue );
				return;
			}
		}
		if ( TO_LAT ) {
			var r = toLatin( text );
			if ( attr ) {
				node.setAttribute( attr, r );
			} else {
				node.nodeValue = r;
			}
			mark( node, attr, r );
			return;
		}
		if ( text.length > ( cfg.maxLength || 1000 ) ) {
			return;
		}
		var job = { node: node, attr: attr, text: text };
		if ( typeof cache[ text ] === 'string' ) {
			apply( job );
			return;
		}
		queue.push( job );
		if ( ! timer ) {
			timer = window.setTimeout( flush, 250 );
		}
	}

	// The dinar symbol: WooCommerce marks it translate="no", so it is skipped like every other
	// protected text – but "рсд" in a mini cart or price added by a script must read RSD on the
	// Latin version, as it does in the page itself.
	var DINAR = /^(\s*)рсд\.?(\s*)$/i;
	function dinar( node ) {
		if ( ! TO_LAT || ! cfg.rsd || node.nodeType !== 3 || ! node.parentNode || ! DINAR.test( node.nodeValue ) ) {
			return false;
		}
		var el = node.parentNode;
		if ( ! el.closest || ! el.closest( '.woocommerce-Price-currencySymbol' ) ) {
			return false;
		}
		node.nodeValue = node.nodeValue.replace( DINAR, '$1' + cfg.rsd + '$2' );
		return true;
	}

	function walk( root ) {
		if ( ! root ) {
			return;
		}
		if ( root.nodeType === 3 ) {
			if ( dinar( root ) ) {
				return;
			}
			if ( root.parentNode && ! skipped( root.parentNode ) && root.nodeValue.trim() ) {
				handle( root, '', root.nodeValue );
			}
			return;
		}
		if ( root.nodeType !== 1 ) {
			return;
		}
		if ( TO_LAT && cfg.rsd && root.querySelectorAll ) {
			Array.prototype.forEach.call( root.querySelectorAll( '.woocommerce-Price-currencySymbol' ), function ( el ) {
				Array.prototype.forEach.call( el.childNodes, dinar );
			} );
			if ( root.matches && root.matches( '.woocommerce-Price-currencySymbol' ) ) {
				Array.prototype.forEach.call( root.childNodes, dinar );
			}
		}
		if ( skipped( root ) ) {
			return;
		}
		ATTRS.forEach( function ( a ) {
			if ( root.hasAttribute && root.hasAttribute( a ) ) {
				handle( root, a, root.getAttribute( a ) );
			}
		} );
		var tw = document.createTreeWalker( root, 5 /* elements + text */, null, false );
		var n;
		while ( ( n = tw.nextNode() ) ) {
			if ( n.nodeType === 3 ) {
				if ( n.nodeValue.trim() && ! skipped( n.parentNode ) ) {
					handle( n, '', n.nodeValue );
				}
			} else if ( ! skipped( n ) ) {
				ATTRS.forEach( function ( a ) {
					if ( n.hasAttribute( a ) ) {
						handle( n, a, n.getAttribute( a ) );
					}
				} );
			}
		}
	}

	function start() {
		new MutationObserver( function ( list ) {
			list.forEach( function ( m ) {
				if ( m.type === 'characterData' ) {
					walk( m.target );
				} else if ( m.type === 'attributes' ) {
					if ( ! skipped( m.target ) ) {
						handle( m.target, m.attributeName, m.target.getAttribute( m.attributeName ) );
					}
				} else {
					Array.prototype.forEach.call( m.addedNodes, walk );
				}
			} );
		} ).observe( document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS } );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
