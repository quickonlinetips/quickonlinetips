/* QOT Pin Admin Menu: hover a menu item, click the pin, it moves to the top. */
( function () {
	var D = window.QOTPAM, menu = document.getElementById( 'adminmenu' );
	if ( ! D || ! menu ) {
		return;
	}
	var pinned = ( D.pinned || [] ).slice();

	function label( li ) {
		var n = li.querySelector( '.wp-menu-name' );
		var t = n ? n.cloneNode( true ) : null;
		if ( t ) {
			t.querySelectorAll( '.awaiting-mod, .update-plugins, .screen-reader-text' ).forEach( function ( x ) { x.remove(); } );
		}
		return t ? t.textContent.trim() : '';
	}

	function items() {
		return Array.prototype.filter.call( menu.children, function ( li ) {
			return li.id && D.items[ li.id ];
		} );
	}

	function setButton( li ) {
		var b = li.querySelector( ':scope > .qpam-pin' ), on = pinned.indexOf( D.items[ li.id ] ) > -1;
		b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		b.title = ( on ? D.unpin : D.pin ).replace( '%s', label( li ) );
		b.setAttribute( 'aria-label', b.title );
		li.classList.toggle( 'qpam-pinned', on );
	}

	// Order the pinned group and mark its last item.
	function arrange() {
		var all = items(), first = menu.firstElementChild, last = null;
		pinned.forEach( function ( slug ) {
			all.forEach( function ( li ) {
				if ( D.items[ li.id ] === slug ) {
					menu.insertBefore( li, last ? last.nextSibling : first );
					last = li;
				}
			} );
		} );
		all.forEach( function ( li ) {
			li.classList.toggle( 'qpam-last', li === last );
			setButton( li );
		} );
		return last;
	}

	// Put an unpinned item back in its usual place: before the next unpinned item that
	// follows it in WordPress's own order, or before the separator if one comes first.
	function goHome( li ) {
		var home = D.home || [], at = home.indexOf( D.items[ li.id ] ), sep = false, next = null;
		for ( var k = at + 1; at > -1 && k < home.length && ! next; k++ ) {
			if ( 0 === String( home[ k ] ).indexOf( 'separator' ) ) {
				sep = true;
				continue;
			}
			if ( pinned.indexOf( home[ k ] ) > -1 ) {
				continue;
			}
			items().forEach( function ( x ) {
				if ( ! next && x !== li && D.items[ x.id ] === home[ k ] ) {
					next = x;
				}
			} );
		}
		if ( next ) {
			var prev = next.previousElementSibling;
			menu.insertBefore( li, sep && prev && prev.classList.contains( 'wp-menu-separator' ) ? prev : next );
		} else if ( at > -1 ) {
			// It was the last item: put it back at the end, above Collapse menu.
			menu.insertBefore( li, document.getElementById( 'collapse-menu' ) );
		}
	}

	// Saves go one at a time, and the newest list always wins, so quick clicks never undo each other.
	var busy = false, again = false;
	function save() {
		if ( busy ) {
			again = true;
			return;
		}
		busy = true;
		var body = new FormData();
		body.append( 'action', 'qot_pin_admin_menu' );
		body.append( 'nonce', D.nonce );
		body.append( 'pinned', JSON.stringify( pinned ) );
		fetch( D.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( r ) { if ( ! r || ! r.success ) { throw new Error(); } } )
			.catch( function () { again = false; window.alert( D.failed ); } )
			.then( function () {
				busy = false;
				if ( again ) {
					again = false;
					save();
				}
			} );
	}

	items().forEach( function ( li ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'qpam-pin';
		li.appendChild( b );
		b.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			var slug = D.items[ li.id ], i = pinned.indexOf( slug );
			if ( i > -1 ) {
				pinned.splice( i, 1 );
				goHome( li );
				arrange();
			} else {
				pinned.push( slug );
				arrange();
			}
			b.focus();
			save();
		} );
	} );
	arrange();
} )();
