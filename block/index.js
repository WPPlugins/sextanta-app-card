/* Sextanta App Card block: settings in the sidebar, preview rendered by the server (no build step).
   Settings left empty use the site's display settings (Settings → Sextanta App Card), passed in sextantaAppCardDefaults.
   Google Play cards aren't part of the plugin: an old Google Play block shows only the note about the Sextanta widget. */
( function ( blocks, element, blockEditor, components, i18n, ssr ) {
	var el = element.createElement;
	var __ = i18n.__;
	var parts = [
		[ 'rating', __( 'Rating', 'sextanta-app-card' ) ],
		[ 'version', __( 'Version', 'sextanta-app-card' ) ],
		[ 'notes', __( "What's New", 'sextanta-app-card' ) ],
		[ 'reviews', __( 'Reviews', 'sextanta-app-card' ) ],
	];
	var D0 = window.sextantaAppCardDefaults || {};
	function countryName( code ) {
		var hit = ( D0.countries || [] ).filter( function ( c ) { return c[ 0 ] === code; } )[ 0 ];
		return hit ? hit[ 1 ] : String( code ).toUpperCase();
	}

	// App Store search through the site's server (admin-ajax.php): type a name, choose the app, its ID goes to the block.
	function Finder( props ) {
		var st = element.useState( '' ), term = st[ 0 ], setTerm = st[ 1 ];
		var rs = element.useState( null ), res = rs[ 0 ], setRes = rs[ 1 ];
		element.useEffect( function () {
			var q = term.trim();
			if ( q.length < 2 || ! D0.ajax ) {
				setRes( null );
				return;
			}
			var live = true;
			var t = setTimeout( function () {
				setRes( 'busy' );
				var f = new FormData();
				f.append( 'action', 'sextanta_app_card_search' );
				f.append( '_ajax_nonce', D0.nonce );
				f.append( 'country', props.country );
				f.append( 'term', q );
				fetch( D0.ajax, { method: 'POST', body: f, credentials: 'same-origin' } )
					.then( function ( r ) { return r.json(); } )
					.then( function ( j ) { if ( live ) { setRes( j && j.success ? j.data : 'error' ); } } )
					.catch( function () { if ( live ) { setRes( 'error' ); } } );
			}, 350 );
			return function () { live = false; clearTimeout( t ); };
		}, [ term, props.country ] );
		var list = null;
		// Long names end with "…" instead of running past the sidebar.
		var line = { display: 'block', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' };
		if ( res === 'busy' ) {
			list = el( 'p', null, __( 'Searching…', 'sextanta-app-card' ) );
		} else if ( res === 'error' ) {
			list = el( 'p', null, __( "Couldn't reach the App Store. Try again or paste the ID.", 'sextanta-app-card' ) );
		} else if ( res && ! res.length ) {
			list = el( 'p', null, __( 'Nothing found. Check the name or the country.', 'sextanta-app-card' ) );
		} else if ( res ) {
			list = el( 'div', { style: { display: 'grid', gap: '4px', marginBottom: '16px' } }, res.map( function ( app ) {
				return el( components.Button, {
					key: app.id,
					variant: 'secondary',
					style: { width: '100%', height: 'auto', padding: '6px 8px', justifyContent: 'flex-start', gap: '8px', textAlign: 'left', overflow: 'hidden' },
					onClick: function () { props.onPick( app.id ); setTerm( '' ); },
				},
					app.icon ? el( 'img', { src: app.icon, alt: '', width: 28, height: 28, style: { borderRadius: '22%', flex: 'none' } } ) : null,
					el( 'span', { style: { minWidth: 0 } },
						el( 'strong', { style: line }, app.name ),
						el( 'small', { style: line }, app.developer )
					)
				);
			} ) );
		}
		return el( element.Fragment, null,
			el( components.TextControl, {
				label: __( 'Find your app', 'sextanta-app-card' ),
				type: 'search',
				value: term,
				placeholder: __( 'Name of your app', 'sextanta-app-card' ),
				onChange: setTerm,
			} ),
			list
		);
	}

	blocks.registerBlockType( 'sextanta/app-card', {
		edit: function ( props ) {
			var a = props.attributes, set = props.setAttributes;
			var D = window.sextantaAppCardDefaults || {};
			var v = function ( k ) { return a[ k ] !== undefined && a[ k ] !== '' ? a[ k ] : D[ k ]; };
			var show = v( 'show' ) || [];
			// Старий блок 1.0.x лише з play (без store) — теж Google Play, як sextanta_app_card_is_play() на сервері.
			var store = a.store === 'play' || ( ! a.store && a.play && ! a.appId ) ? 'play' : 'appstore';
			// Old Google Play block from 1.0.x: only the note instead of the settings (visitors see nothing).
			var controls = store === 'play' ? el( blockEditor.InspectorControls, null,
				el( components.PanelBody, { title: __( 'App', 'sextanta-app-card' ) },
					el( 'p', null, __( 'Google Play cards are not available in this plugin: it shows App Store apps only.', 'sextanta-app-card' ) ),
					el( 'p', null,
						__( 'For a Google Play app, use the free Sextanta widget on any website instead:', 'sextanta-app-card' ), ' ',
						el( components.ExternalLink, { href: D.widget }, __( 'Sextanta widget', 'sextanta-app-card' ) )
					)
				)
			) : el( blockEditor.InspectorControls, null,
				el( components.PanelBody, { title: __( 'App', 'sextanta-app-card' ) },
					el( Finder, { country: v( 'country' ) || 'us', onPick: function ( id ) { set( { appId: id } ); } } ),
					el( components.TextControl, {
						label: __( 'App Store ID', 'sextanta-app-card' ),
						help: __( 'Filled in when you choose an app above. Leave empty to use the app from Settings → Sextanta App Card.', 'sextanta-app-card' ),
						value: a.appId || '',
						placeholder: D.appId || '',
						onChange: function ( v ) { set( { appId: String( v ).replace( /\D/g, '' ) } ); },
					} ),
					el( components.SelectControl, {
						label: __( 'Country', 'sextanta-app-card' ),
						value: a.country || '',
						options: [ { label: __( 'As in Settings', 'sextanta-app-card' ) + ( D.country ? ' (' + countryName( D.country ) + ')' : '' ), value: '' } ]
							.concat( ( D.countries || [] ).map( function ( c ) { return { label: c[ 1 ], value: c[ 0 ] }; } ) ),
						onChange: function ( v ) { set( { country: v } ); },
					} ),
					el( components.SelectControl, {
						label: __( 'Colours', 'sextanta-app-card' ),
						value: v( 'theme' ) || 'auto',
						options: [
							{ label: __( 'Follow the system', 'sextanta-app-card' ), value: 'auto' },
							{ label: __( 'Light', 'sextanta-app-card' ), value: 'light' },
							{ label: __( 'Dark', 'sextanta-app-card' ), value: 'dark' },
						],
						onChange: function ( v ) { set( { theme: v } ); },
					} )
				),
				el( components.PanelBody, { title: __( 'What to show', 'sextanta-app-card' ) },
					parts.map( function ( p ) {
						return el( components.CheckboxControl, {
							key: p[ 0 ],
							label: p[ 1 ],
							checked: show.indexOf( p[ 0 ] ) !== -1,
							onChange: function ( on ) {
								set( { show: on ? show.concat( [ p[ 0 ] ] ) : show.filter( function ( x ) { return x !== p[ 0 ]; } ) } );
							},
						} );
					} ),
					el( components.RangeControl, {
						label: __( 'Reviews to show', 'sextanta-app-card' ),
						value: v( 'reviews' ), min: 0, max: 10,
						onChange: function ( v ) { set( { reviews: v } ); },
					} ),
					el( components.RangeControl, {
						label: __( 'Lowest star rating of a review', 'sextanta-app-card' ),
						value: v( 'minRating' ), min: 1, max: 5,
						onChange: function ( v ) { set( { minRating: v } ); },
					} )
				)
			);
			return el( 'div', blockEditor.useBlockProps(), controls,
				el( ssr, { block: 'sextanta/app-card', attributes: a } ) );
		},
		save: function () { return null; },
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n, window.wp.serverSideRender );
