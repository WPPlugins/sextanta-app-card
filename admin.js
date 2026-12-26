/* Settings → Sextanta App Card: find the app in the App Store by name and fill in its ID. App Store apps only:
   a line under the form points Google Play apps to the Sextanta widget.
   The search goes through the site's own server (admin-ajax.php), see sextanta_app_card_ajax_search(). */
( function () {
	var C = window.sextantaAppCardAdmin;
	var box = document.querySelector( '.sxac-find' );
	var find = document.getElementById( 'sxac_find' );
	var found = document.getElementById( 'sxac_found' );
	var picked = document.getElementById( 'sxac_picked' );
	var id = document.getElementById( 'sxac_id' );
	var country = document.getElementById( 'sxac_country' );
	if ( ! C || ! box || ! find || ! found || ! picked || ! id || ! country ) {
		return;
	}
	var T = C.text, timer = 0, seq = 0;
	var form = document.getElementById( 'sxac_form' );
	var preview = document.getElementById( 'sxac_preview' );
	var ptimer = 0, pseq = 0;

	// The card with the values in the form (not saved yet), rendered by the site's server.
	function refresh() {
		if ( ! form || ! preview ) {
			return;
		}
		var f = new FormData( form ), my = ++pseq;
		f.set( 'action', 'sextanta_app_card_preview' );
		f.set( '_ajax_nonce', C.nonce );
		preview.style.opacity = '.5';
		fetch( C.ajax, { method: 'POST', body: f, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( j ) {
				if ( my === pseq && j && j.success ) {
					preview.innerHTML = j.data;
				}
			} )
			.catch( function () {} )
			.then( function () {
				if ( my === pseq ) {
					preview.style.opacity = '';
				}
			} );
	}
	function later() {
		clearTimeout( ptimer );
		ptimer = setTimeout( refresh, 400 );
	}
	if ( form ) {
		form.addEventListener( 'change', function ( e ) {
			if ( e.target !== find ) {
				later();
			}
		} );
		form.addEventListener( 'input', function ( e ) {
			if ( e.target.type === 'number' ) {
				later();
			}
		} );
	}

	function ask( params ) {
		var f = new FormData();
		f.append( 'action', 'sextanta_app_card_search' );
		f.append( '_ajax_nonce', C.nonce );
		f.append( 'country', country.value );
		for ( var k in params ) {
			f.append( k, params[ k ] );
		}
		return fetch( C.ajax, { method: 'POST', body: f, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( j ) {
				if ( ! j || ! j.success ) {
					throw new Error( 'search' );
				}
				return j.data || [];
			} );
	}

	function row( app ) {
		var el = document.createDocumentFragment();
		if ( app.icon ) {
			var img = document.createElement( 'img' );
			img.src = app.icon;
			img.alt = '';
			img.width = 32;
			img.height = 32;
			el.appendChild( img );
		}
		var t = document.createElement( 'span' );
		var b = document.createElement( 'strong' );
		b.textContent = app.name;
		t.appendChild( b );
		if ( app.developer ) {
			var s = document.createElement( 'span' );
			s.textContent = app.developer;
			t.appendChild( s );
		}
		el.appendChild( t );
		return el;
	}

	function note( text ) {
		var p = document.createElement( 'p' );
		p.className = 'description';
		p.textContent = text;
		found.replaceChildren( p );
	}

	// The chosen app instead of the search box; "Change" brings the search back.
	function showPicked( app ) {
		var promo = document.getElementById( 'sxac_promo_app' );
		if ( promo ) {
			promo.textContent = app.name;
		}
		picked.replaceChildren( row( app ) );
		var change = document.createElement( 'button' );
		change.type = 'button';
		change.className = 'button-link';
		change.textContent = T.change;
		change.addEventListener( 'click', function () {
			picked.hidden = true;
			box.hidden = false;
			find.focus();
		} );
		picked.appendChild( change );
		picked.hidden = false;
		box.hidden = true;
	}

	function search() {
		var term = find.value.trim(), my = ++seq;
		if ( term.length < 2 ) {
			found.replaceChildren();
			return;
		}
		note( T.searching );
		ask( { term: term } ).then( function ( list ) {
			if ( my !== seq ) {
				return;
			}
			if ( ! list.length ) {
				note( T.none );
				return;
			}
			var ul = document.createElement( 'ul' );
			list.forEach( function ( app ) {
				var li = document.createElement( 'li' );
				var btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.appendChild( row( app ) );
				btn.addEventListener( 'click', function () {
					id.value = app.id;
					found.replaceChildren();
					find.value = '';
					showPicked( app );
					refresh();
				} );
				li.appendChild( btn );
				ul.appendChild( li );
			} );
			found.replaceChildren( ul );
		} ).catch( function () {
			if ( my === seq ) {
				note( T.error );
			}
		} );
	}

	find.addEventListener( 'input', function () {
		clearTimeout( timer );
		timer = setTimeout( search, 350 );
	} );
	// Enter in the search box searches instead of saving the settings.
	find.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Enter' ) {
			e.preventDefault();
			clearTimeout( timer );
			search();
		}
	} );
	country.addEventListener( 'change', function () {
		if ( ! box.hidden && find.value.trim() ) {
			search();
		}
	} );
	// A pasted ID: show which app it is.
	id.addEventListener( 'change', function () {
		var v = id.value.replace( /\D/g, '' );
		id.value = v;
		if ( v ) {
			ask( { id: v } ).then( function ( list ) {
				if ( list[ 0 ] ) {
					showPicked( list[ 0 ] );
				}
			} ).catch( function () {} );
		}
	} );

	box.hidden = false;
	if ( id.value ) {
		ask( { id: id.value } ).then( function ( list ) {
			if ( list[ 0 ] ) {
				showPicked( list[ 0 ] );
			}
		} ).catch( function () {} );
	}
} )();
