/* QOT Resize Admin Columns: drag the edge of a column header to resize it. */
( function () {
	'use strict';

	// QOT boxes save by themselves, so they sit below Screen Options' Apply button,
	// which only saves WordPress's own settings. Lists without Apply keep them in place.
	function qotBelowApply( box, first ) {
		var apply = document.getElementById( 'screen-options-apply' );
		if ( ! box || ! apply ) {
			return;
		}
		var after = apply.closest( 'p' ) || apply;
		var wrap = document.getElementById( 'qot-screen-extras' );
		if ( ! wrap ) {
			wrap = document.createElement( 'div' );
			wrap.id = 'qot-screen-extras';
			wrap.style.cssText = 'margin-top:12px;padding-top:4px;border-top:1px solid #dcdcde';
			after.parentNode.insertBefore( wrap, after.nextSibling );
		}
		if ( first ) {
			wrap.insertBefore( box, wrap.firstChild );
		} else {
			wrap.appendChild( box );
		}
	}
	qotBelowApply( document.querySelector( '.qot-acw-options' ), false );

	var cfg = window.qotAcw;
	var table = document.querySelector( 'table.wp-list-table' );
	if ( ! cfg || ! table || ! table.tHead ) {
		return;
	}

	var MIN = 4; // smallest column, in % of the table width
	var LABEL = 'Drag to resize';
	var widths = {};
	Object.keys( cfg.widths || {} ).forEach( function ( k ) {
		widths[ k ] = parseFloat( cfg.widths[ k ] );
	} );

	// The page head already has the widths (printed by PHP, so nothing jumps); reuse that tag.
	var style = document.getElementById( 'qot-acw-widths' );
	if ( ! style ) {
		style = document.createElement( 'style' );
		style.id = 'qot-acw-widths';
		document.head.appendChild( style );
	}

	var EQUAL = cfg.mode === 'equal';
	table.classList.add( 'qot-acw-grip-' + ( cfg.grip || 'two' ) );

	// Widths apply only on desktop sizes; phones keep the normal WordPress layout.
	// The last visible column gets no width, so it takes whatever space is left
	// and the checkbox column keeps its own narrow width.
	function render() {
		var cols = columns();
		if ( cols.length < 2 || ( ! EQUAL && ! Object.keys( widths ).length ) ) {
			style.textContent = '';
			return;
		}
		var room = 97; // what is left after the narrow checkbox column (same as the PHP)
		var others = cols.slice( 0, -1 );
		var set = {};
		var sum = 0;
		others.forEach( function ( th ) {
			var v = EQUAL ? room / cols.length : widths[ th.id ];
			if ( v ) {
				set[ th.id ] = v;
				sum += v;
			}
		} );
		var autos = cols.length - Object.keys( set ).length; // the last column, plus any without a width yet
		var cap = room - autos * 6;
		var scale = sum > cap ? cap / sum : 1;
		var css = 'table.wp-list-table{table-layout:fixed}table.wp-list-table thead th{box-sizing:border-box}';
		Object.keys( set ).forEach( function ( k ) {
			css += 'table.wp-list-table thead th#' + CSS.escape( k ) + '{width:' + round( set[ k ] * scale ) + '%}';
		} );
		style.textContent = '@media screen and (min-width:783px){' + css + '}';
	}

	function columns() {
		return Array.prototype.filter.call( table.tHead.rows[ 0 ].cells, function ( th ) {
			return th.id && ! th.classList.contains( 'check-column' ) && th.offsetWidth > 0;
		} );
	}

	function measureAll() {
		var total = table.getBoundingClientRect().width;
		columns().forEach( function ( th ) {
			widths[ th.id ] = round( th.getBoundingClientRect().width / total * 100 );
		} );
	}

	function fullName( th ) {
		// innerText skips hidden parts (like Rank Math's hidden Save/Cancel buttons);
		// then take out our own label and WordPress's screen-reader and sort text.
		var t = th.innerText || '';
		th.querySelectorAll( '.qot-acw-handle, .qot-acw-tip, .screen-reader-text, .sorting-indicators' ).forEach( function ( n ) {
			var x = ( n.innerText || '' ).trim();
			if ( x ) {
				t = t.replace( x, '' );
			}
		} );
		return t.replace( /\s+/g, ' ' ).trim() || th.id;
	}

	function name( th ) {
		var t = fullName( th );
		return t.length > 18 ? t.slice( 0, 16 ) + '…' : t;
	}

	// One-time tip so people know the column edges can be dragged.
	var tip = null;
	function showTip() {
		if ( cfg.tipSeen || window.matchMedia( '(max-width: 782px)' ).matches ) {
			return;
		}
		var first = table.tHead.querySelector( '.qot-acw-handle' );
		var primary = table.tHead.querySelector( 'th.column-primary .qot-acw-handle' ) || first;
		if ( ! primary ) {
			return;
		}
		tip = document.createElement( 'div' );
		tip.className = 'qot-acw-tip';
		tip.setAttribute( 'role', 'note' );
		tip.innerHTML = '<strong>You can resize these columns</strong>Drag the grip lines between the column headings to make a column wider or narrower. Double-click a line to undo. Your widths are saved.<br><button type="button" class="button button-primary button-small">Got it</button>';
		tip.addEventListener( 'mousedown', function ( e ) {
			e.stopPropagation();
		} );
		tip.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			if ( e.target.tagName === 'BUTTON' ) {
				closeTip( true );
			}
		} );
		primary.appendChild( tip );
		table.classList.add( 'qot-acw-tip-on' );
	}

	function closeTip( remember ) {
		if ( ! tip ) {
			return;
		}
		tip.remove();
		tip = null;
		table.classList.remove( 'qot-acw-tip-on' );
		if ( remember ) {
			cfg.tipSeen = true;
			var body = new URLSearchParams();
			body.append( 'action', 'qot_acw_tip_seen' );
			body.append( 'nonce', cfg.nonce );
			fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } );
		}
	}

	function round( n ) {
		return Math.round( n * 100 ) / 100;
	}

	var saveTimer;
	function save( reset ) {
		clearTimeout( saveTimer );
		saveTimer = setTimeout( function () {
			var body = new URLSearchParams();
			body.append( 'action', 'qot_acw_save' );
			body.append( 'nonce', cfg.nonce );
			body.append( 'screen', cfg.screen );
			if ( reset ) {
				body.append( 'reset', '1' );
			} else {
				body.append( 'widths', JSON.stringify( widths ) );
				var labels = {};
				columns().forEach( function ( th ) {
					labels[ th.id ] = fullName( th );
				} );
				body.append( 'labels', JSON.stringify( labels ) );
			}
			fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } );
		}, reset ? 0 : 400 );
	}

	function addHandles() {
		var cols = columns();
		cols.forEach( function ( th, i ) {
			if ( i === cols.length - 1 || th.querySelector( '.qot-acw-handle' ) ) {
				return; // the last column has no right neighbour to trade width with
			}
			var h = document.createElement( 'span' );
			h.className = 'qot-acw-handle';
			h.setAttribute( 'aria-hidden', 'true' );
			var label = document.createElement( 'span' );
			label.className = 'qot-acw-label';
			label.textContent = LABEL;
			h.appendChild( label );
			h.addEventListener( 'mousedown', startDrag );
			h.addEventListener( 'dblclick', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				delete widths[ th.id ];
				render();
				save( ! Object.keys( widths ).length );
			} );
			h.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				e.stopPropagation(); // don't trigger column sorting
			} );
			th.appendChild( h );
		} );
	}

	function startDrag( e ) {
		if ( e.button !== 0 ) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();

		var handle = e.currentTarget;
		var th = handle.parentNode;
		var label = handle.querySelector( '.qot-acw-label' );
		closeTip( true );
		var cols = columns();
		var next = cols[ cols.indexOf( th ) + 1 ];
		if ( ! next ) {
			return;
		}

		var before = JSON.parse( JSON.stringify( widths ) ); // for Esc

		// Freeze every column at its current width so nothing else jumps.
		measureAll();
		render();

		var total = table.getBoundingClientRect().width;
		var min = Math.max( MIN, 70 / total * 100 ); // never narrower than about 70px
		var startX = e.clientX;
		var a0 = widths[ th.id ];
		var b0 = widths[ next.id ];
		var rtl = document.documentElement.dir === 'rtl';
		var nameA = name( th );
		var nameB = name( next );

		// Guide line down the whole table, so the new edge can be seen in every row.
		var guide = document.createElement( 'div' );
		guide.className = 'qot-acw-guide';
		document.body.appendChild( guide );
		function place() {
			var t = table.getBoundingClientRect();
			var r = handle.getBoundingClientRect();
			guide.style.top = ( t.top + window.scrollY ) + 'px';
			guide.style.height = t.height + 'px';
			guide.style.left = ( r.left + r.width / 2 + window.scrollX ) + 'px';
		}
		place();

		document.body.classList.add( 'qot-acw-dragging' );
		handle.classList.add( 'is-active' );

		function move( ev ) {
			var d = ( ev.clientX - startX ) / total * 100;
			if ( rtl ) {
				d = -d;
			}
			d = Math.max( Math.min( 0, min - a0 ), Math.min( Math.max( 0, b0 - min ), d ) );
			widths[ th.id ] = round( a0 + d );
			widths[ next.id ] = round( b0 - d );
			label.textContent = nameA + ' ' + Math.round( widths[ th.id ] ) + '%  |  ' + nameB + ' ' + Math.round( widths[ next.id ] ) + '%';
			render();
			place();
		}

		function end() {
			document.removeEventListener( 'mousemove', move );
			document.removeEventListener( 'mouseup', up );
			document.removeEventListener( 'keydown', key );
			guide.remove();
			document.body.classList.remove( 'qot-acw-dragging' );
			handle.classList.remove( 'is-active' );
			label.textContent = LABEL;
		}

		function up() {
			end();
			save();
		}

		// Esc cancels the drag and puts the widths back.
		function key( ev ) {
			if ( ev.key === 'Escape' ) {
				widths = before;
				render();
				end();
			}
		}

		document.addEventListener( 'mousemove', move );
		document.addEventListener( 'mouseup', up );
		document.addEventListener( 'keydown', key );
	}

	render();
	if ( ! EQUAL ) {
		addHandles();
		showTip();
	}
	// Keep the column names on the settings page up to date.
	if ( ! EQUAL && Object.keys( widths ).length ) {
		var known = cfg.labels || {};
		var stale = columns().some( function ( th ) {
			return known[ th.id ] !== fullName( th );
		} );
		if ( stale ) {
			save();
		}
	}

	// Screen Options: showing/hiding a column changes which columns get handles.
	document.addEventListener( 'change', function ( e ) {
		if ( e.target.classList && e.target.classList.contains( 'hide-column-tog' ) ) {
			setTimeout( function () {
				closeTip( false );
				table.tHead.querySelectorAll( '.qot-acw-handle' ).forEach( function ( h ) {
					h.remove();
				} );
				render();
				if ( ! EQUAL ) {
					addHandles();
				}
			}, 50 );
		}
	} );

	var reset = document.getElementById( 'qot-acw-reset' );
	if ( reset ) {
		reset.addEventListener( 'click', function () {
			widths = {};
			render();
			save( true );
			reset.textContent = 'Widths reset';
		} );
	}
}() );
