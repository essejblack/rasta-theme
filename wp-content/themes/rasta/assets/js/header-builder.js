/* Header builder admin: list search; editor with device tabs, "+" add-element dialog, chip toolbar
   (edit / duplicate / remove) and drag-and-drop between sections. State is saved as JSON in #rasta-hb-rows. */
( function () {
	'use strict';
	var cfg = window.rastaHB || { elements: {}, icons: {}, editable: {} };

	// List screen: filter by name.
	var search = document.getElementById( 'rasta-hb-search' );
	if ( search ) {
		search.addEventListener( 'input', function () {
			var q = search.value.trim().toLowerCase();
			document.querySelectorAll( '.rasta-hb-item' ).forEach( function ( li ) {
				li.hidden = !! q && li.getAttribute( 'data-name' ).indexOf( q ) === -1;
			} );
		} );
	}

	var form = document.getElementById( 'rasta-hb-form' );
	if ( ! form ) {
		return;
	}
	var input = document.getElementById( 'rasta-hb-rows' );
	var zones = form.querySelectorAll( '.rasta-hb-zone' );
	var dialog = document.getElementById( 'rasta-hb-dialog' );
	var settings = document.getElementById( 'rasta-hb-settings' );
	var target = null; // zone the dialog adds to
	var dragged = null;

	function tool( cls, icon, label ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'rasta-hb-tool ' + cls;
		b.setAttribute( 'aria-label', label );
		b.title = label;
		b.innerHTML = '<span class="dashicons dashicons-' + icon + '"></span>';
		return b;
	}

	// Extra copies of an element get their own key ("text~2") and settings fieldset in #rasta-hb-el-dialog.
	var elDialog = document.getElementById( 'rasta-hb-el-dialog' );
	function typeOf( key ) {
		return String( key ).split( '~' )[ 0 ];
	}
	function fieldset( key ) {
		return elDialog.querySelector( '.rasta-hb-el[data-el="' + key + '"]' );
	}
	function used( key ) {
		return !! form.querySelector( '.rasta-hb-chip[data-key="' + key + '"]' ) || !! fieldset( key );
	}
	function newCopy( type, from ) {
		var n = 2;
		while ( used( type + '~' + n ) ) {
			n++;
		}
		var key = type + '~' + n;
		var tpl = elDialog.querySelector( 'template[data-type="' + type + '"]' );
		elDialog.querySelector( '.rasta-hb-el-done' ).before( document.importNode( tpl.content, true ) );
		var fs = elDialog.querySelector( '.rasta-hb-el[data-el="' + type + '~0"]' );
		fs.setAttribute( 'data-el', key );
		fs.querySelectorAll( '[name]' ).forEach( function ( f ) {
			f.name = f.name.replace( '[' + type + '~0]', '[' + key + ']' );
			if ( from ) { // Copy the values of the element being duplicated.
				var src = from === type ? form.querySelector( '[name="header[' + f.getAttribute( 'data-f' ) + ']"]' ) : fieldset( from ).querySelector( '[data-f="' + f.getAttribute( 'data-f' ) + '"]' );
				if ( src ) {
					f.value = src.value;
				}
			}
		} );
		return key;
	}
	function editCopy( key ) {
		elDialog.querySelectorAll( '.rasta-hb-el' ).forEach( function ( fs ) {
			fs.hidden = fs.getAttribute( 'data-el' ) !== key;
		} );
		elDialog.showModal();
		var f = fieldset( key ).querySelector( 'input, select' );
		if ( f ) {
			f.focus();
		}
	}
	elDialog.addEventListener( 'click', function ( e ) {
		if ( e.target === elDialog || e.target.closest( '.rasta-hb-dialog__close' ) ) {
			elDialog.close();
		}
	} );

	function chip( key ) {
		var el = document.createElement( 'span' );
		var type = typeOf( key );
		var name = ( cfg.elements[ type ] || type ) + ( key !== type ? ' #' + key.split( '~' )[ 1 ] : '' );
		el.className = 'rasta-hb-chip';
		el.draggable = true;
		el.tabIndex = 0;
		el.setAttribute( 'data-key', key );
		var icon = document.createElement( 'span' );
		icon.className = 'dashicons dashicons-' + ( cfg.icons[ type ] || 'admin-generic' );
		el.appendChild( icon );
		el.appendChild( document.createTextNode( name ) );
		var bar = document.createElement( 'span' );
		bar.className = 'rasta-hb-chip__tools';
		if ( cfg.editable[ type ] ) {
			bar.appendChild( tool( 'rasta-hb-chip__edit', 'edit', cfg.edit + ': ' + name ) );
		}
		bar.appendChild( tool( 'rasta-hb-chip__dup', 'admin-page', cfg.duplicate + ': ' + name ) );
		bar.appendChild( tool( 'rasta-hb-chip__x', 'trash', cfg.remove + ': ' + name ) );
		el.appendChild( bar );
		return el;
	}

	function save() {
		var rows = {};
		zones.forEach( function ( z ) {
			var p = z.getAttribute( 'data-zone' ).split( '.' );
			rows[ p[ 0 ] ] = rows[ p[ 0 ] ] || {};
			rows[ p[ 0 ] ][ p[ 1 ] ] = rows[ p[ 0 ] ][ p[ 1 ] ] || {};
			rows[ p[ 0 ] ][ p[ 1 ] ][ p[ 2 ] ] = Array.prototype.map.call( z.querySelectorAll( '.rasta-hb-chip' ), function ( c ) {
				return c.getAttribute( 'data-key' );
			} );
		} );
		input.value = JSON.stringify( rows );
		schedule();
	}

	// Front-end editor: post the unsaved state to the home page inside the iframe.
	var live = document.getElementById( 'rasta-hb-live' );
	var liveBtn = form.querySelector( '.rasta-hb-live-btn' );
	var timer = null;
	function refresh() {
		var flag = form.querySelector( '[name="rasta_hb_preview"]' );
		var action = form.getAttribute( 'action' );
		flag.disabled = false;
		form.setAttribute( 'action', liveBtn.getAttribute( 'data-home' ) );
		form.target = 'rasta-hb-preview';
		HTMLFormElement.prototype.submit.call( form );
		form.setAttribute( 'action', action );
		form.removeAttribute( 'target' );
		flag.disabled = true;
	}
	function schedule() {
		if ( live && ! live.hidden ) {
			clearTimeout( timer );
			timer = setTimeout( refresh, 500 );
		}
	}

	// Initial state.
	var state = {};
	try {
		state = JSON.parse( input.value ) || {};
	} catch ( e ) {}
	zones.forEach( function ( z ) {
		var p = z.getAttribute( 'data-zone' ).split( '.' );
		( ( ( state[ p[ 0 ] ] || {} )[ p[ 1 ] ] || {} )[ p[ 2 ] ] || [] ).forEach( function ( key ) {
			if ( cfg.elements[ typeOf( key ) ] ) {
				z.appendChild( chip( key ) );
			}
		} );
	} );

	function toggleSettings( open, field ) {
		settings.hidden = ! open;
		form.querySelector( '.rasta-hb-settings-btn' ).setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		var f = field && form.querySelector( '[name="' + field + '"]' );
		if ( f ) {
			f.scrollIntoView( { block: 'center' } );
			f.focus();
		}
	}

	if ( window.jQuery && window.jQuery.fn.wpColorPicker ) {
		window.jQuery( '.rasta-hb-color' ).wpColorPicker( { change: schedule, clear: schedule } );
	}
	form.addEventListener( 'input', schedule );
	form.addEventListener( 'change', schedule );

	form.addEventListener( 'click', function ( e ) {
		var t = e.target;
		if ( t.closest( '.rasta-hb-live-btn' ) ) {
			live.hidden = ! live.hidden;
			liveBtn.setAttribute( 'aria-expanded', live.hidden ? 'false' : 'true' );
			if ( ! live.hidden ) {
				refresh();
			}
			return;
		}
		var tab = t.closest( '.rasta-hb-tabs [data-device]' );
		if ( tab ) {
			var dev = tab.getAttribute( 'data-device' );
			form.querySelectorAll( '.rasta-hb-tabs [data-device]' ).forEach( function ( b ) {
				b.setAttribute( 'aria-selected', b === tab ? 'true' : 'false' );
			} );
			form.querySelectorAll( '.rasta-hb-device' ).forEach( function ( d ) {
				d.hidden = d.getAttribute( 'data-device' ) !== dev;
			} );
			live.setAttribute( 'data-device', dev );
			return;
		}
		if ( t.closest( '.rasta-hb-settings-btn' ) ) {
			toggleSettings( settings.hidden );
			return;
		}
		var add = t.closest( '.rasta-hb-add' );
		if ( add ) {
			target = form.querySelector( '.rasta-hb-zone[data-zone="' + add.getAttribute( 'data-zone' ) + '"]' );
			dialog.querySelector( '.rasta-hb-dialog__search' ).value = '';
			filter( '' );
			dialog.showModal();
			return;
		}
		var c = t.closest( '.rasta-hb-chip' );
		if ( ! c || ! t.closest( '.rasta-hb-tool' ) ) {
			return;
		}
		if ( t.closest( '.rasta-hb-chip__x' ) ) {
			c.remove();
		} else if ( t.closest( '.rasta-hb-chip__dup' ) ) {
			var k = c.getAttribute( 'data-key' );
			c.after( chip( cfg.fields[ typeOf( k ) ] ? newCopy( typeOf( k ), k ) : k ) );
		} else if ( typeOf( c.getAttribute( 'data-key' ) ) !== c.getAttribute( 'data-key' ) ) {
			editCopy( c.getAttribute( 'data-key' ) );
		} else {
			toggleSettings( true, cfg.editable[ c.getAttribute( 'data-key' ) ] );
		}
		save();
	} );

	// Add-element dialog.
	function filter( q ) {
		dialog.querySelectorAll( '.rasta-hb-picker button' ).forEach( function ( b ) {
			b.hidden = !! q && b.textContent.toLowerCase().indexOf( q ) === -1;
		} );
	}
	dialog.querySelector( '.rasta-hb-dialog__search' ).addEventListener( 'input', function ( e ) {
		filter( e.target.value.trim().toLowerCase() );
	} );
	dialog.addEventListener( 'click', function ( e ) {
		if ( e.target === dialog || e.target.closest( '.rasta-hb-dialog__close' ) ) {
			dialog.close();
			return;
		}
		var b = e.target.closest( '.rasta-hb-picker button' );
		if ( b && target ) {
			// A second Text/Button/… on the same device becomes its own copy with empty settings.
			var type = b.getAttribute( 'data-key' );
			var device = target.closest( '.rasta-hb-device' );
			var taken = cfg.fields[ type ] && Array.prototype.some.call( device.querySelectorAll( '.rasta-hb-chip' ), function ( ch ) {
				return typeOf( ch.getAttribute( 'data-key' ) ) === type;
			} );
			target.appendChild( chip( taken ? newCopy( type ) : type ) );
			save();
			dialog.close();
		}
	} );

	// Drag and drop between sections (reorder or move).
	form.addEventListener( 'dragstart', function ( e ) {
		dragged = e.target.closest && e.target.closest( '.rasta-hb-chip' );
		if ( dragged ) {
			e.dataTransfer.effectAllowed = 'move';
			e.dataTransfer.setData( 'text/plain', dragged.getAttribute( 'data-key' ) );
		}
	} );
	form.addEventListener( 'dragend', function () {
		dragged = null;
		zones.forEach( function ( z ) {
			z.classList.remove( 'is-over' );
		} );
	} );
	form.addEventListener( 'dragover', function ( e ) {
		var z = e.target.closest && e.target.closest( '.rasta-hb-zone' );
		if ( z && dragged ) {
			e.preventDefault();
			z.classList.add( 'is-over' );
		}
	} );
	form.addEventListener( 'dragleave', function ( e ) {
		var z = e.target.closest && e.target.closest( '.rasta-hb-zone' );
		if ( z ) {
			z.classList.remove( 'is-over' );
		}
	} );
	form.addEventListener( 'drop', function ( e ) {
		var z = e.target.closest && e.target.closest( '.rasta-hb-zone' );
		if ( ! z || ! dragged ) {
			return;
		}
		e.preventDefault();
		z.classList.remove( 'is-over' );
		var before = e.target.closest( '.rasta-hb-chip' );
		if ( before && before !== dragged && before.parentNode === z ) {
			z.insertBefore( dragged, before );
		} else {
			z.appendChild( dragged );
		}
		save();
	} );

	// Keyboard: Delete removes the focused chip; arrow keys move it within its section.
	form.addEventListener( 'keydown', function ( e ) {
		var c = e.target.classList && e.target.classList.contains( 'rasta-hb-chip' ) ? e.target : null;
		if ( ! c ) {
			return;
		}
		var rtl = 'rtl' === document.dir;
		var back = 'ArrowLeft' === e.key ? ! rtl : ( 'ArrowRight' === e.key ? rtl : null );
		if ( 'Delete' === e.key ) {
			c.remove();
		} else if ( true === back && c.previousElementSibling ) {
			c.previousElementSibling.before( c );
			c.focus();
		} else if ( false === back && c.nextElementSibling ) {
			c.nextElementSibling.after( c );
			c.focus();
		} else {
			return;
		}
		e.preventDefault();
		save();
	} );
	form.addEventListener( 'submit', save );
} )();
