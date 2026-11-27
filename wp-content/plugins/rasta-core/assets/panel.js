/* Rasta settings panel behaviour. Depends on jQuery, jquery-ui-sortable, wp-color-picker, wp.media, wp.codeEditor. */
( function ( $ ) {
	'use strict';
	var cfg = window.rastaPanel || {};

	function initColor( ctx ) {
		$( '.rp-color', ctx ).each( function () {
			if ( ! $( this ).closest( 'template' ).length && ! $( this ).hasClass( 'wp-color-picker' ) ) {
				$( this ).wpColorPicker( { change: function ( e ) { $( e.target ).trigger( 'rp:change' ); } } );
			}
		} );
	}

	/* Current value of a field by id (switch → "1"/"0", radios → checked value). */
	function valueOf( id ) {
		var $f = $( '#rp-' + id );
		if ( ! $f.length ) {
			return null;
		}
		var $cb = $f.find( '.rp-switch input[type=checkbox]' );
		if ( $cb.length ) {
			return $cb.is( ':checked' ) ? '1' : '0';
		}
		var $r = $f.find( 'input[type=radio]:checked' );
		if ( $r.length ) {
			return $r.val();
		}
		return String( $f.find( 'select, input:not([type=hidden]), textarea' ).first().val() );
	}

	function applyRequires() {
		$( '[data-requires]' ).each( function () {
			var r = $( this ).data( 'requires' );
			var v = valueOf( r[ 0 ] );
			var want = [].concat( r[ 1 ] ).map( String );
			this.hidden = null !== v && want.indexOf( v ) === -1;
		} );
	}

	$( function () {
		var $doc = $( document );
		initColor( document );

		/* Choice buttons. */
		$doc.on( 'change', '.rp-choices input', function () {
			$( this ).closest( '.rp-choices' ).find( 'label' ).removeClass( 'is-active' );
			$( this ).closest( 'label' ).addClass( 'is-active' );
		} );

		/* Range ↔ number. */
		$doc.on( 'input', '.rp-range input', function () {
			$( this ).siblings( 'input' ).val( this.value );
		} );

		/* Responsive device switch. */
		$doc.on( 'click', '.rp-devices button', function () {
			var dev = $( this ).data( 'dev' );
			var $f = $( this ).closest( '.rp-field' );
			$f.find( '.rp-devices button' ).removeClass( 'is-active' );
			$( this ).addClass( 'is-active' );
			$f.find( '.rp-dev' ).each( function () {
				this.hidden = $( this ).data( 'dev' ) !== dev;
			} );
		} );

		/* Conditional fields. */
		$doc.on( 'change input rp:change', '.rp-field', applyRequires );
		applyRequires();

		/* Media. */
		$doc.on( 'click', '.rp-upload', function ( e ) {
			e.preventDefault();
			var $m = $( this ).closest( '.rp-media' );
			var frame = wp.media( { title: cfg.choose, multiple: false } );
			frame.on( 'select', function () {
				var url = frame.state().get( 'selection' ).first().toJSON().url;
				$m.find( 'input' ).val( url );
				$m.find( 'img' ).attr( 'src', url ).prop( 'hidden', false );
				$m.find( '.rp-clear' ).prop( 'hidden', false );
			} );
			frame.open();
		} );
		$doc.on( 'click', '.rp-clear', function () {
			var $m = $( this ).closest( '.rp-media' );
			$m.find( 'input' ).val( '' );
			$m.find( 'img' ).attr( 'src', '' ).prop( 'hidden', true );
			this.hidden = true;
		} );

		/* Sortable lists. */
		$( '.rp-sortable' ).sortable( { axis: 'y', items: 'li' } );

		/* Code editors (CSS / JS / HTML). */
		if ( window.wp && wp.codeEditor ) {
			$( '.rp-code' ).each( function () {
				var mode = $( this ).data( 'mode' );
				var base = 'js' === mode ? cfg.codeJs : cfg.codeCss;
				if ( ! base ) {
					return;
				}
				var s = $.extend( true, {}, base );
				if ( 'html' === mode ) {
					s.codemirror.mode = 'htmlmixed';
				}
				wp.codeEditor.initialize( this, s );
			} );
		}

		/* Repeaters. */
		$doc.on( 'click', '.rp-add', function () {
			var html = $( this ).closest( '.rp-repeater' ).children( 'template' ).html();
			var $row = $( html.replace( /__i__/g, String( Date.now() ) ) );
			$row.insertBefore( this );
			initColor( $row );
		} );
		$doc.on( 'click', '.rp-del', function ( e ) {
			e.preventDefault();
			if ( window.confirm( cfg.confirm ) ) {
				$( this ).closest( '.rp-row' ).remove();
			}
		} );

		/* Confirm dangerous forms. */
		$doc.on( 'submit', 'form[data-confirm]', function () {
			return window.confirm( cfg.confirm );
		} );

		/* Settings search. */
		var index = [];
		try {
			index = JSON.parse( $( '#rp-index' ).text() || '[]' );
		} catch ( err ) {}
		var $q = $( '#rp-search' );
		var $res = $( '#rp-search-results' );
		$q.on( 'input', function () {
			var q = this.value.trim().toLowerCase();
			$res.empty();
			if ( q.length < 2 ) {
				$res.prop( 'hidden', true );
				return;
			}
			var hits = index.filter( function ( r ) {
				return ( r[ 0 ] + ' ' + r[ 1 ] + ' ' + r[ 2 ] ).toLowerCase().indexOf( q ) > -1;
			} ).slice( 0, 30 );
			if ( ! hits.length ) {
				$res.append( $( '<li>' ).append( $( '<a>' ).text( cfg.noResult ) ) );
			}
			hits.forEach( function ( r ) {
				var path = [ r[ 1 ], r[ 2 ] ].filter( Boolean ).join( ' › ' );
				$res.append( $( '<li>' ).append( $( '<a>' ).attr( 'href', r[ 3 ] ).text( r[ 0 ] ).append( $( '<small>' ).text( path ) ) ) );
			} );
			$res.prop( 'hidden', false );
		} );
		$q.on( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				this.value = '';
				$res.prop( 'hidden', true ).empty();
			}
		} );

		/* Highlight a field reached from search. */
		if ( location.hash.indexOf( '#rp-' ) === 0 ) {
			var $hit = $( document.getElementById( location.hash.slice( 1 ) ) );
			if ( $hit.length ) {
				$hit.addClass( 'is-hit' );
				$hit[ 0 ].scrollIntoView( { block: 'center' } );
			}
		}
	} );
}( jQuery ) );
