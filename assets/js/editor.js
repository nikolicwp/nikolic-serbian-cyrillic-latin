/* The plugin – block editor tools: convert selected blocks or the whole post. */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.element || ! wp.hooks ) {
		return;
	}
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var C = wp.components;
	var be = wp.blockEditor || wp.editor;
	var data = wp.data;
	var apiFetch = wp.apiFetch;

	// Settings that hold visible text; the end of the key counts (headingContent, buttonText, textbefore…).
	var TEXT_KEY = /^(?:label|caption)[A-Z_]|(?:^|[a-z_])(?:content|value|values|citation|caption|text|title|label|placeholder|alt|summary|heading|description|desc|subtitle|excerpt|tooltip|prefix|postfix|suffix|before|after|message|fileName)s?$/i;
	// Settings that are never text: addresses, anchors, styles, technical values.
	var SKIP_KEY = /(?:url|href|link|src|srcset|anchor|slug|class|classname|css|id|uid|icon|svg|tag|align|color|family|font|size|type|style|unit|position|animation|effect|format|key|path|target|rel|lang|locale|date|time|query|meta|metadata|lock)s?$/i;
	var CYR = /[Ѐ-ӿ]/;
	var NOT_TEXT = /^(?:[a-z][a-z0-9+.-]*:|\/\/|\/|#|\.|www\.|\{|\[)/i;
	var toScript = 'lat';

	function isTextValue( key, str, inText ) {
		if ( SKIP_KEY.test( key ) ) {
			return false;
		}
		if ( ! TEXT_KEY.test( key ) && ! inText ) {
			// Cyrillic → Latin also covers other settings that contain Cyrillic.
			if ( toScript !== 'lat' || SKIP_KEY.test( key ) || ! CYR.test( str ) ) {
				return false;
			}
		}
		var t = str.trim();
		if ( ! t || NOT_TEXT.test( t ) || ( t.indexOf( '@' ) !== -1 && ! /\s/.test( t ) ) ) {
			return false;
		}
		return true;
	}

	function isRich( v ) {
		return v && typeof v === 'object' && typeof v.toHTMLString === 'function';
	}

	// Collect convertible strings. Returns a function that rebuilds the value from results.
	function collect( value, key, bucket, inText ) {
		if ( typeof value === 'string' || isRich( value ) ) {
			var str = isRich( value ) ? value.toHTMLString() : value;
			if ( ! str || ! isTextValue( key, str, inText ) ) {
				return function () {
					return value;
				};
			}
			var idx = bucket.push( str ) - 1;
			return function ( results ) {
				return results[ idx ];
			};
		}
		if ( Array.isArray( value ) ) {
			var fns = value.map( function ( item ) {
				return collect( item, key, bucket, inText );
			} );
			return function ( results ) {
				return fns.map( function ( fn ) {
					return fn( results );
				} );
			};
		}
		if ( value && typeof value === 'object' ) {
			var keys = Object.keys( value );
			var map = {};
			var text = inText || TEXT_KEY.test( key );
			keys.forEach( function ( k ) {
				map[ k ] = ( k === 'className' || k === 'anchor' || k === 'metadata' || SKIP_KEY.test( k ) ) ? function () {
					return value[ k ];
				} : collect( value[ k ], k, bucket, text && ! SKIP_KEY.test( k ) );
			} );
			return function ( results ) {
				var out = {};
				keys.forEach( function ( k ) {
					out[ k ] = map[ k ]( results );
				} );
				return out;
			};
		}
		return function () {
			return value;
		};
	}

	function flatten( blocks, out ) {
		blocks.forEach( function ( b ) {
			out.push( b );
			if ( b.innerBlocks && b.innerBlocks.length ) {
				flatten( b.innerBlocks, out );
			}
		} );
		return out;
	}

	function notify( msg, isError ) {
		var n = data.dispatch( 'core/notices' );
		if ( ! n ) {
			return;
		}
		if ( isError ) {
			n.createErrorNotice( msg, { type: 'snackbar' } );
		} else {
			n.createSuccessNotice( msg, { type: 'snackbar' } );
		}
	}

	function convert( blocks, to, withTitle ) {
		toScript = to;
		var bucket = [];
		var jobs = [];
		flatten( blocks, [] ).forEach( function ( b ) {
			if ( b.attributes && typeof b.attributes.className === 'string' && /(^|\s)nwp-pismo-skip(\s|$)/.test( b.attributes.className ) ) {
				return;
			}
			var perKey = {};
			Object.keys( b.attributes || {} ).forEach( function ( k ) {
				if ( k === 'className' || k === 'anchor' || k === 'metadata' ) {
					return;
				}
				var before = bucket.length;
				if ( SKIP_KEY.test( k ) ) {
					return;
				}
				var fn = collect( b.attributes[ k ], k, bucket, false );
				if ( bucket.length > before ) {
					perKey[ k ] = fn;
				}
			} );
			if ( Object.keys( perKey ).length ) {
				jobs.push( { id: b.clientId, perKey: perKey } );
			}
		} );

		var editor = data.select( 'core/editor' );
		var titleIdx = -1;
		var excerptIdx = -1;
		if ( withTitle && editor ) {
			var title = editor.getEditedPostAttribute( 'title' );
			var excerpt = editor.getEditedPostAttribute( 'excerpt' );
			if ( title ) {
				titleIdx = bucket.push( title ) - 1;
			}
			if ( excerpt ) {
				excerptIdx = bucket.push( excerpt ) - 1;
			}
		}

		if ( ! bucket.length ) {
			notify( __( 'Nothing to transliterate.', 'nikolic-serbian-cyrillic-latin' ) );
			return;
		}

		apiFetch( {
			path: '/nwp-pismo/v1/convert',
			method: 'POST',
			data: { items: bucket, to: to, html: true },
		} )
			.then( function ( res ) {
				var results = res.items;
				var dispatch = data.dispatch( 'core/block-editor' );
				jobs.forEach( function ( job ) {
					var attrs = {};
					Object.keys( job.perKey ).forEach( function ( k ) {
						attrs[ k ] = job.perKey[ k ]( results );
					} );
					dispatch.updateBlockAttributes( job.id, attrs );
				} );
				if ( withTitle && editor ) {
					var edits = {};
					if ( titleIdx > -1 ) {
						edits.title = results[ titleIdx ];
					}
					if ( excerptIdx > -1 ) {
						edits.excerpt = results[ excerptIdx ];
					}
					if ( Object.keys( edits ).length ) {
						data.dispatch( 'core/editor' ).editPost( edits );
					}
				}
				notify( to === 'lat' ? __( 'Transliterated to Latin. Use Undo to revert.', 'nikolic-serbian-cyrillic-latin' ) : __( 'Transliterated to Cyrillic. Use Undo to revert.', 'nikolic-serbian-cyrillic-latin' ) );
			} )
			.catch( function ( e ) {
				notify( ( e && e.message ) || 'Error', true );
			} );
	}

	function selectedBlocks( fallbackId ) {
		var sel = data.select( 'core/block-editor' );
		var ids = sel.getSelectedBlockClientIds ? sel.getSelectedBlockClientIds() : [];
		if ( ! ids || ! ids.length ) {
			ids = fallbackId ? [ fallbackId ] : [];
		}
		return ids
			.map( function ( id ) {
				return sel.getBlock( id );
			} )
			.filter( Boolean );
	}

	var icon = el( 'svg', { viewBox: '0 0 20 20', width: 24, height: 24, 'aria-hidden': true },
		el( 'path', { d: 'M4.5 1.5H15.5A3.5 3.5 0 0 1 19 5V15A3.5 3.5 0 0 1 15.5 18.5H4.5A3.5 3.5 0 0 1 1 15V5A3.5 3.5 0 0 1 4.5 1.5ZM8.44 9.01Q9.52 9.01 10.09 9.68Q10.66 10.34 10.66 11.62V14.2H8.5V13.58V12.65Q8.5 11.82 8.46 11.52Q8.43 11.21 8.34 11.06Q8.22 10.86 8.02 10.75Q7.81 10.65 7.56 10.65H5.51V14.2H3.35V7.45H1.54V5.82H8.29V7.45H5.51V9.01ZM12.24 5.82H14.4V12.57H18.2V14.2H12.24Z', fill: 'currentColor', fillRule: 'evenodd' } )
	);

	// Block toolbar button.
	var withToolbar = wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			if ( ! props.isSelected || ! be || ! be.BlockControls ) {
				return el( BlockEdit, props );
			}
			var Dropdown = C.ToolbarDropdownMenu || C.DropdownMenu;
			var controls = [
				{
					title: __( 'Transliterate to Cyrillic', 'nikolic-serbian-cyrillic-latin' ),
					onClick: function () {
						convert( selectedBlocks( props.clientId ), 'cir', false );
					},
				},
				{
					title: __( 'Transliterate to Latin', 'nikolic-serbian-cyrillic-latin' ),
					onClick: function () {
						convert( selectedBlocks( props.clientId ), 'lat', false );
					},
				},
			];
			return el( Fragment, null,
				el( BlockEdit, props ),
				el( be.BlockControls, { group: 'other' },
					C.ToolbarGroup
						? el( C.ToolbarGroup, null, el( Dropdown, { icon: icon, label: __( 'Script', 'nikolic-serbian-cyrillic-latin' ), controls: controls } ) )
						: el( Dropdown, { icon: icon, label: __( 'Script', 'nikolic-serbian-cyrillic-latin' ), controls: controls } )
				)
			);
		};
	}, 'nwpPismoWithToolbar' );
	wp.hooks.addFilter( 'editor.BlockEdit', 'nwp-pismo/toolbar', withToolbar );

	// "More" menu: whole post.
	var MoreItem = ( wp.editor && wp.editor.PluginMoreMenuItem ) || ( wp.editPost && wp.editPost.PluginMoreMenuItem );
	if ( MoreItem && wp.plugins ) {
		wp.plugins.registerPlugin( 'nwp-pismo', {
			render: function () {
				var all = function () {
					return data.select( 'core/block-editor' ).getBlocks();
				};
				return el( Fragment, null,
					el( MoreItem, {
						icon: icon,
						onClick: function () {
							convert( all(), 'cir', true );
						},
					}, __( 'Transliterate whole post to Cyrillic', 'nikolic-serbian-cyrillic-latin' ) ),
					el( MoreItem, {
						icon: icon,
						onClick: function () {
							convert( all(), 'lat', true );
						},
					}, __( 'Transliterate whole post to Latin', 'nikolic-serbian-cyrillic-latin' ) )
				);
			},
		} );
	}

	/* ------------------------------------------------------------------
	 * "Check words" panel: words the plugin is not sure about, in the post being edited.
	 * ------------------------------------------------------------------ */
	var Sidebar = ( wp.editor && wp.editor.PluginSidebar ) || ( wp.editPost && wp.editPost.PluginSidebar );
	var SidebarItem = ( wp.editor && wp.editor.PluginSidebarMoreMenuItem ) || ( wp.editPost && wp.editPost.PluginSidebarMoreMenuItem );
	var PrePublish = ( wp.editor && wp.editor.PluginPrePublishPanel ) || ( wp.editPost && wp.editPost.PluginPrePublishPanel );
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var SIDEBAR = 'nwp-pismo-check';
	var TO_CHECK = [ 'unknown', 'converted', 'restored' ];
	var dismissed = {}; // Words marked "OK" in this editing session.
	var lastResult = null;

	function group( w ) {
		if ( w.user ) {
			return 'decided';
		}
		return TO_CHECK.indexOf( w.reason ) > -1 ? 'check' : 'latin';
	}

	function postTexts() {
		var ed = data.select( 'core/editor' );
		return {
			post: ed.getCurrentPostId() || 0,
			title: ed.getEditedPostAttribute( 'title' ) || '',
			excerpt: ed.getEditedPostAttribute( 'excerpt' ) || '',
			content: ed.getEditedPostContent() || '',
		};
	}

	function runCheck() {
		return apiFetch( { path: '/nwp-pismo/v1/check', method: 'POST', data: postTexts() } ).then( function ( res ) {
			lastResult = res;
			return res;
		} );
	}

	function openSidebar() {
		var name = 'nwp-pismo-check/' + SIDEBAR;
		var ep = data.dispatch( 'core/edit-post' );
		if ( ep && ep.openGeneralSidebar ) {
			ep.openGeneralSidebar( name );
			return;
		}
		var ia = data.dispatch( 'core/interface' );
		if ( ia && ia.enableComplementaryArea ) {
			ia.enableComplementaryArea( 'core', name );
		}
	}

	function WordRow( props ) {
		var w = props.word;
		var st = useState( false );
		var editing = st[ 0 ];
		var setEditing = st[ 1 ];
		var vs = useState( w.suggest || w.result );
		var value = vs[ 0 ];
		var setValue = vs[ 1 ];
		var g = group( w );
		var buttons = [];

		if ( props.canDecide && ! editing ) {
			if ( g === 'decided' ) {
				buttons.push( el( C.Button, { key: 'r', variant: 'secondary', isSmall: true, onClick: function () {
					props.decide( w, 'reset' );
				} }, __( 'Undo decision', 'nikolic-serbian-cyrillic-latin' ) ) );
			} else {
				if ( g === 'check' ) {
					buttons.push( el( C.Button, { key: 'i', variant: 'secondary', isSmall: true, onClick: function () {
						props.decide( w, 'ignore' );
					} }, __( 'Keep in Latin', 'nikolic-serbian-cyrillic-latin' ) ) );
				}
				buttons.push( el( C.Button, { key: 'e', variant: 'secondary', isSmall: true, onClick: function () {
					setEditing( true );
				} }, g === 'check' ? __( 'Correct', 'nikolic-serbian-cyrillic-latin' ) : __( 'Transliterate', 'nikolic-serbian-cyrillic-latin' ) ) );
			}
		}
		if ( g !== 'decided' && ! editing ) {
			buttons.push( el( C.Button, { key: 'ok', variant: 'tertiary', isSmall: true, onClick: function () {
				props.dismiss( w );
			} }, __( 'OK', 'nikolic-serbian-cyrillic-latin' ) ) );
		}

		// Only components of the editor: their own spacing, colours and type.
		return el( C.Flex, { className: 'nwp-pismo-check-word', direction: 'column', gap: 1 },
			el( C.Flex, { justify: 'flex-start', gap: 2, wrap: true },
				el( 'strong', { lang: 'sr-Latn' }, w.word ),
				el( 'span', { 'aria-hidden': true }, '→' ),
				el( 'span', { lang: w.result === w.word ? 'sr-Latn' : 'sr-Cyrl' }, w.result ),
				w.count > 1 ? el( 'span', null, '×' + w.count ) : null
			),
			w.context ? el( 'p', { className: 'components-base-control__help' }, w.context ) : null,
			editing
				? el( C.Flex, { justify: 'flex-start', align: 'flex-end', gap: 2 },
					el( C.TextControl, { label: __( 'Cyrillic form', 'nikolic-serbian-cyrillic-latin' ), value: value, onChange: setValue, __nextHasNoMarginBottom: true } ),
					el( C.Button, { variant: 'primary', isSmall: true, onClick: function () {
						props.decide( w, 'exception', value );
						setEditing( false );
					} }, __( 'Save', 'nikolic-serbian-cyrillic-latin' ) ),
					el( C.Button, { variant: 'tertiary', isSmall: true, onClick: function () {
						setEditing( false );
					} }, __( 'Cancel', 'nikolic-serbian-cyrillic-latin' ) )
				)
				: el( C.Flex, { justify: 'flex-start', gap: 1, wrap: true }, buttons )
		);
	}

	function CheckPanel() {
		var s = useState( lastResult );
		var res = s[ 0 ];
		var setRes = s[ 1 ];
		var ls = useState( false );
		var loading = ls[ 0 ];
		var setLoading = ls[ 1 ];
		var ds = useState( 0 );
		var bump = ds[ 1 ];

		function load() {
			setLoading( true );
			runCheck()
				.then( function ( r ) {
					setRes( r );
				} )
				.catch( function ( e ) {
					notify( ( e && e.message ) || 'Error', true );
				} )
				.then( function () {
					setLoading( false );
				} );
		}
		useEffect( load, [] );

		function decide( w, action, cyr ) {
			apiFetch( { path: '/nwp-pismo/v1/word', method: 'POST', data: { word: w.word, action: action, cyr: cyr || '' } } )
				.then( function ( r ) {
					w.result = r.result;
					w.reason = r.reason;
					w.user = action !== 'reset';
					bump( function ( n ) {
						return n + 1;
					} );
					notify( __( 'Saved. The decision applies to the whole site.', 'nikolic-serbian-cyrillic-latin' ) );
				} )
				.catch( function ( e ) {
					notify( ( e && e.message ) || 'Error', true );
				} );
		}
		function dismiss( w ) {
			dismissed[ w.word.toLowerCase() ] = true;
			bump( function ( n ) {
				return n + 1;
			} );
		}

		var body = [];
		if ( loading && ! res ) {
			body.push( el( C.Spinner, { key: 'sp' } ) );
		} else if ( res && ! res.serbian ) {
			body.push( el( 'p', { key: 'ns' }, __( 'This post is not in Serbian, so it is not transliterated.', 'nikolic-serbian-cyrillic-latin' ) ) );
		} else if ( res ) {
			var groups = { check: [], latin: [], decided: [] };
			res.words.forEach( function ( w ) {
				if ( group( w ) !== 'decided' && dismissed[ w.word.toLowerCase() ] ) {
					return;
				}
				groups[ group( w ) ].push( w );
			} );
			var row = function ( w ) {
				return el( WordRow, { key: w.word + w.reason + ( w.user ? 1 : 0 ), word: w, canDecide: res.can_decide, decide: decide, dismiss: dismiss } );
			};
			if ( ! groups.check.length && ! groups.latin.length ) {
				body.push( el( 'p', { key: 'ok' }, '✓ ' + __( 'All words are fine.', 'nikolic-serbian-cyrillic-latin' ) ) );
			}
			if ( ! res.can_decide ) {
				body.push( el( 'p', { key: 'cd' }, __( 'Only an administrator can save decisions.', 'nikolic-serbian-cyrillic-latin' ) ) );
			}
			if ( groups.check.length ) {
				body.push( el( C.PanelBody, { key: 'g1', title: __( 'Check: unknown words', 'nikolic-serbian-cyrillic-latin' ) + ' (' + groups.check.length + ')', initialOpen: true },
					el( 'p', null, __( 'These words are not in the dictionary (names, typos, new words). This is how they will be written in Cyrillic.', 'nikolic-serbian-cyrillic-latin' ) ),
					el( C.Flex, { direction: 'column', gap: 4 }, groups.check.map( row ) ) ) );
			}
			if ( groups.latin.length ) {
				body.push( el( C.PanelBody, { key: 'g2', title: __( 'Stay in Latin', 'nikolic-serbian-cyrillic-latin' ) + ' (' + groups.latin.length + ')', initialOpen: ! groups.check.length },
					el( 'p', null, __( 'English and foreign words, brands and names stay in Latin on the Cyrillic version too.', 'nikolic-serbian-cyrillic-latin' ) ),
					el( C.Flex, { direction: 'column', gap: 4 }, groups.latin.map( row ) ) ) );
			}
			if ( groups.decided.length ) {
				body.push( el( C.PanelBody, { key: 'g3', title: __( 'Your decisions', 'nikolic-serbian-cyrillic-latin' ) + ' (' + groups.decided.length + ')', initialOpen: false },
					el( C.Flex, { direction: 'column', gap: 4 }, groups.decided.map( row ) ) ) );
			}
		}

		return el( 'div', { className: 'nwp-pismo-check' },
			el( C.PanelBody, null,
				el( 'p', null, __( 'Words in this post that the plugin is not sure about. Decisions apply to the whole site.', 'nikolic-serbian-cyrillic-latin' ) ),
				el( C.Button, { variant: 'secondary', onClick: load, isBusy: loading, disabled: loading }, __( 'Check again', 'nikolic-serbian-cyrillic-latin' ) )
			),
			body
		);
	}

	function PrePublishCheck() {
		var s = useState( null );
		var count = s[ 0 ];
		var setCount = s[ 1 ];
		useEffect( function () {
			runCheck()
				.then( function ( r ) {
					var n = 0;
					( r.words || [] ).forEach( function ( w ) {
						if ( group( w ) === 'check' && ! dismissed[ w.word.toLowerCase() ] ) {
							n++;
						}
					} );
					setCount( r.serbian ? n : 0 );
				} )
				.catch( function () {
					setCount( 0 );
				} );
		}, [] );
		if ( null === count ) {
			return el( C.Spinner );
		}
		if ( ! count ) {
			return el( 'p', null, '✓ ' + __( 'All words are fine.', 'nikolic-serbian-cyrillic-latin' ) );
		}
		return el( Fragment, null,
			el( 'p', null, count === 1 ? __( '1 word is not in the dictionary.', 'nikolic-serbian-cyrillic-latin' ) : __( 'Words not in the dictionary:', 'nikolic-serbian-cyrillic-latin' ) + ' ' + count ),
			el( C.Button, { variant: 'secondary', onClick: openSidebar }, __( 'Check words', 'nikolic-serbian-cyrillic-latin' ) )
		);
	}

	if ( Sidebar && wp.plugins && useState ) {
		wp.plugins.registerPlugin( 'nwp-pismo-check', {
			icon: icon,
			render: function () {
				return el( Fragment, null,
					SidebarItem ? el( SidebarItem, { target: SIDEBAR, icon: icon }, __( 'Check words', 'nikolic-serbian-cyrillic-latin' ) ) : null,
					el( Sidebar, { name: SIDEBAR, title: __( 'Check words', 'nikolic-serbian-cyrillic-latin' ), icon: icon }, el( CheckPanel ) ),
					PrePublish ? el( PrePublish, { title: __( 'Check words', 'nikolic-serbian-cyrillic-latin' ), initialOpen: true }, el( PrePublishCheck ) ) : null
				);
			},
		} );
	}
} )( window.wp );
