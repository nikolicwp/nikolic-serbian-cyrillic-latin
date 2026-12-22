/* The plugin: the editor side of the blocks "Script switcher" and "Cyrillic ↔ Latin converter". Their
   name, title, attributes and supports are in blocks/<name>/block.json; here only the icon and the edit view. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var SSR = wp.serverSideRender;
	var C = wp.components;

	wp.blocks.registerBlockType( 'nwp-pismo/prekidac', {
		icon: el( 'svg', { viewBox: '0 0 20 20', width: 24, height: 24 },
			el( 'path', { d: 'M4.5 1.5H15.5A3.5 3.5 0 0 1 19 5V15A3.5 3.5 0 0 1 15.5 18.5H4.5A3.5 3.5 0 0 1 1 15V5A3.5 3.5 0 0 1 4.5 1.5ZM8.44 9.01Q9.52 9.01 10.09 9.68Q10.66 10.34 10.66 11.62V14.2H8.5V13.58V12.65Q8.5 11.82 8.46 11.52Q8.43 11.21 8.34 11.06Q8.22 10.86 8.02 10.75Q7.81 10.65 7.56 10.65H5.51V14.2H3.35V7.45H1.54V5.82H8.29V7.45H5.51V9.01ZM12.24 5.82H14.4V12.57H18.2V14.2H12.24Z', fill: 'currentColor', fillRule: 'evenodd' } )
		),
		edit: function ( props ) {
			var blockProps = be.useBlockProps ? be.useBlockProps() : {};
			return el( wp.element.Fragment, null,
				el( be.InspectorControls, null,
					el( C.PanelBody, { title: __( 'Style', 'nikolic-serbian-cyrillic-latin' ) },
						el( C.SelectControl, {
							value: props.attributes.variant,
							options: [
								{ value: 'links', label: __( 'Links (Ћирилица | Latinica)', 'nikolic-serbian-cyrillic-latin' ) },
								{ value: 'pill', label: __( 'Pill buttons', 'nikolic-serbian-cyrillic-latin' ) },
								{ value: 'toggle', label: __( 'Single link to the other script', 'nikolic-serbian-cyrillic-latin' ) },
								{ value: 'dropdown', label: __( 'Dropdown', 'nikolic-serbian-cyrillic-latin' ) },
							],
							onChange: function ( v ) {
								props.setAttributes( { variant: v } );
							},
						} )
					)
				),
				el( 'div', blockProps,
					el( 'div', { style: { pointerEvents: 'none' } },
						el( SSR, { block: props.name, attributes: { variant: props.attributes.variant } } )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'nwp-pismo/konvertor', {
		icon: el( 'svg', { viewBox: '0 0 24 24', width: 24, height: 24 },
			el( 'text', { x: 0, y: 17, fontSize: 11, fontWeight: 700, fontFamily: 'sans-serif' }, 'Ћ⇄L' )
		),
		edit: function ( props ) {
			var blockProps = be.useBlockProps ? be.useBlockProps() : {};
			return el( wp.element.Fragment, null,
				el( be.InspectorControls, null,
					el( C.PanelBody, { title: __( 'Direction', 'nikolic-serbian-cyrillic-latin' ) },
						el( C.SelectControl, {
							value: props.attributes.direction,
							options: [
								{ value: 'auto', label: __( 'Automatic', 'nikolic-serbian-cyrillic-latin' ) },
								{ value: 'cir', label: __( 'Latin → Cyrillic', 'nikolic-serbian-cyrillic-latin' ) },
								{ value: 'lat', label: __( 'Cyrillic → Latin', 'nikolic-serbian-cyrillic-latin' ) },
							],
							onChange: function ( v ) {
								props.setAttributes( { direction: v } );
							},
						} )
					),
					el( C.PanelBody, { title: __( 'Look', 'nikolic-serbian-cyrillic-latin' ) },
						el( 'p', null, __( 'Accent color (active direction, focus). Empty = the theme\'s main color.', 'nikolic-serbian-cyrillic-latin' ) ),
						el( C.ColorPalette, {
							colors: ( be.useSetting ? be.useSetting( 'color.palette' ) : null ) || [],
							value: props.attributes.accent,
							onChange: function ( v ) {
								props.setAttributes( { accent: v || '' } );
							},
						} )
					)
				),
				el( 'div', blockProps,
					el( 'div', { style: { pointerEvents: 'none' } },
						el( SSR, { block: props.name, attributes: { direction: props.attributes.direction, accent: props.attributes.accent } } )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
