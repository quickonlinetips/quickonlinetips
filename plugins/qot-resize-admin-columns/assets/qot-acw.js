/* QOT Resize Admin Columns: drag the edge of a column header to resize it. */
( function () {
	'use strict';

	var cfg = window.qotAcw;
	var table = document.querySelector( 'table.wp-list-table' );
	if ( ! cfg || ! table || ! table.tHead ) {
		return;
	}

	var MIN = 4; // smallest column, in % of the table width
	var widths = {};
	Object.keys( cfg.widths || {} ).forEach( function ( k ) {
		widths[ k ] = parseFloat( cfg.widths[ k ] );
	} );

	var style = document.createElement( 'style' );
	style.id = 'qot-acw-widths';
	document.head.appendChild( style );

	// Widths apply only on desktop sizes; phones keep the normal WordPress layout.
	function render() {
		var keys = Object.keys( widths );
		if ( ! keys.length ) {
			style.textContent = '';
			return;
		}
		var css = 'table.wp-list-table{table-layout:fixed}table.wp-list-table thead th{box-sizing:border-box}';
		keys.forEach( function ( k ) {
			css += 'table.wp-list-table thead th#' + CSS.escape( k ) + '{width:' + widths[ k ] + '%}';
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
			h.title = 'Drag to resize. Double-click to undo.';
			h.setAttribute( 'aria-hidden', 'true' );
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

		var th = e.target.parentNode;
		var cols = columns();
		var next = cols[ cols.indexOf( th ) + 1 ];
		if ( ! next ) {
			return;
		}

		// Freeze every column at its current width so nothing else jumps.
		measureAll();
		render();

		var total = table.getBoundingClientRect().width;
		var startX = e.clientX;
		var a0 = widths[ th.id ];
		var b0 = widths[ next.id ];
		var rtl = document.documentElement.dir === 'rtl';

		document.body.classList.add( 'qot-acw-dragging' );
		e.target.classList.add( 'is-active' );

		function move( ev ) {
			var d = ( ev.clientX - startX ) / total * 100;
			if ( rtl ) {
				d = -d;
			}
			d = Math.max( MIN - a0, Math.min( b0 - MIN, d ) );
			widths[ th.id ] = round( a0 + d );
			widths[ next.id ] = round( b0 - d );
			render();
		}

		function up() {
			document.removeEventListener( 'mousemove', move );
			document.removeEventListener( 'mouseup', up );
			document.body.classList.remove( 'qot-acw-dragging' );
			e.target.classList.remove( 'is-active' );
			save();
		}

		document.addEventListener( 'mousemove', move );
		document.addEventListener( 'mouseup', up );
	}

	render();
	addHandles();

	// Screen Options: showing/hiding a column changes which columns get handles.
	document.addEventListener( 'change', function ( e ) {
		if ( e.target.classList && e.target.classList.contains( 'hide-column-tog' ) ) {
			setTimeout( function () {
				table.tHead.querySelectorAll( '.qot-acw-handle' ).forEach( function ( h ) {
					h.remove();
				} );
				addHandles();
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
