/* Rasta Core — carousels and product tabs for content made with WoodMart. No dependencies. */
( function () {
	'use strict';

	var reduced = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function initCarousel( el ) {
		if ( el.getAttribute( 'data-ready' ) ) {
			return;
		}
		el.setAttribute( 'data-ready', '1' );
		var track = el.querySelector( '.rasta-wd-carousel__track' );
		var btns = el.querySelectorAll( '.rasta-wd-carousel__btn' );
		var loop = '1' === el.getAttribute( 'data-loop' );
		var delay = ( +el.getAttribute( 'data-autoplay' ) || 0 ) * 1000;
		var rtl = 'rtl' === getComputedStyle( track ).direction;
		var timer;

		function pos() {
			return Math.abs( track.scrollLeft );
		}
		function atStart() {
			return pos() < 2;
		}
		function atEnd() {
			return pos() + track.clientWidth >= track.scrollWidth - 2;
		}
		function update() {
			el.classList.toggle( 'is-scrollable', track.scrollWidth > track.clientWidth + 2 );
			btns.forEach( function ( b ) {
				var back = '-1' === b.getAttribute( 'data-dir' );
				b.disabled = ! loop && ( back ? atStart() : atEnd() );
			} );
		}
		function go( dir ) {
			var behavior = reduced ? 'auto' : 'smooth';
			if ( loop && dir > 0 && atEnd() ) {
				track.scrollTo( { left: 0, behavior: behavior } );
				return;
			}
			if ( loop && dir < 0 && atStart() ) {
				track.scrollTo( { left: ( rtl ? -1 : 1 ) * track.scrollWidth, behavior: behavior } );
				return;
			}
			track.scrollBy( { left: dir * ( rtl ? -1 : 1 ) * track.clientWidth, behavior: behavior } );
		}
		function stop() {
			clearInterval( timer );
		}
		function play() {
			stop();
			if ( delay && ! reduced ) {
				timer = setInterval( function () {
					if ( el.offsetParent && track.scrollWidth > track.clientWidth + 2 ) {
						go( 1 );
					}
				}, delay );
			}
		}
		btns.forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				go( +b.getAttribute( 'data-dir' ) );
				play();
			} );
		} );
		track.addEventListener( 'scroll', function () {
			window.requestAnimationFrame( update );
		}, { passive: true } );
		window.addEventListener( 'resize', update );
		el.addEventListener( 'mouseenter', stop );
		el.addEventListener( 'mouseleave', play );
		el.addEventListener( 'focusin', stop );
		el.addEventListener( 'focusout', play );
		update();
		play();
	}

	function initTabs( root ) {
		var tabs = root.querySelectorAll( '.rasta-wd-tabs__tab' );
		function select( tab, focus ) {
			tabs.forEach( function ( t ) {
				var on = t === tab;
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				t.tabIndex = on ? 0 : -1;
				var panel = document.getElementById( t.getAttribute( 'aria-controls' ) );
				if ( panel ) {
					panel.hidden = ! on;
				}
			} );
			if ( focus ) {
				tab.focus();
			}
			var shown = document.getElementById( tab.getAttribute( 'aria-controls' ) );
			if ( shown ) {
				shown.querySelectorAll( '[data-rasta-wd-carousel]' ).forEach( function ( c ) {
					initCarousel( c );
					window.dispatchEvent( new Event( 'resize' ) );
				} );
			}
		}
		tabs.forEach( function ( t, i ) {
			t.addEventListener( 'click', function () {
				select( t );
			} );
			t.addEventListener( 'keydown', function ( e ) {
				var next = { ArrowLeft: -1, ArrowRight: 1, Home: -i, End: tabs.length - 1 - i }[ e.key ];
				if ( undefined === next ) {
					return;
				}
				if ( 'rtl' === getComputedStyle( root ).direction && ( 'ArrowLeft' === e.key || 'ArrowRight' === e.key ) ) {
					next = -next;
				}
				e.preventDefault();
				select( tabs[ ( i + next + tabs.length ) % tabs.length ], true );
			} );
		} );
	}

	function init( scope ) {
		( scope || document ).querySelectorAll( '[data-rasta-wd-tabs]' ).forEach( initTabs );
		( scope || document ).querySelectorAll( '[data-rasta-wd-carousel]' ).forEach( function ( c ) {
			if ( ! c.closest( '[hidden]' ) ) {
				initCarousel( c );
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}

	// Variable products: WoodMart shows the chosen variation's price in the product's price box
	// (the "Product price" widget) instead of under the options, and restores it when cleared.
	function priceBox( form ) {
		var scope = form.closest( '.product' ) || document;
		var box = scope.querySelector( '.rasta-wd-sp-price' );
		return box && ! box.closest( '.rasta-wd-card' ) ? box : null;
	}
	if ( window.jQuery ) {
		window.jQuery( function ( $ ) {
			$( document ).on( 'found_variation', 'form.variations_form', function ( e, variation ) {
				var box = priceBox( this );
				if ( ! box || ! variation || ! variation.price_html ) {
					return;
				}
				if ( undefined === box.rastaWdPrice ) {
					box.rastaWdPrice = box.innerHTML;
				}
				var tmp = document.createElement( 'div' );
				tmp.innerHTML = variation.price_html;
				var inner = tmp.querySelector( '.price' );
				box.innerHTML = '<p class="price">' + ( inner ? inner.innerHTML : tmp.innerHTML ) + '</p>';
				this.classList.add( 'rasta-wd-price-moved' );
			} );
			$( document ).on( 'reset_data', 'form.variations_form', function () {
				var box = priceBox( this );
				if ( box && undefined !== box.rastaWdPrice ) {
					box.innerHTML = box.rastaWdPrice;
					box.rastaWdPrice = undefined;
				}
				this.classList.remove( 'rasta-wd-price-moved' );
			} );
			// WooCommerce may have chosen the default variation before these handlers existed.
			$( 'form.variations_form' ).each( function () {
				var v = this.querySelector( 'input[name="variation_id"]' );
				if ( v && v.value && '0' !== v.value && priceBox( this ) ) {
					$( this ).trigger( 'check_variations' );
				}
			} );
		} );
	}

	// Elementor's editor re-renders widgets one by one.
	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
				init( $scope[ 0 ] );
			} );
		}
	} );
}() );
