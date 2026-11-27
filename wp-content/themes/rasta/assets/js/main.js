/* Rasta theme: drawers, sticky header shadow, live product search. No dependencies. */
( function () {
	'use strict';
	var cfg = window.rastaTheme || {};
	var backdrop;
	var lastFocus;

	/* ---------- Drawers ---------- */
	function openDrawer( id ) {
		var el = document.getElementById( id );
		if ( ! el ) {
			return;
		}
		lastFocus = document.activeElement;
		el.hidden = false;
		backdrop.hidden = false;
		document.body.classList.add( 'rasta-locked' );
		var focusable = el.querySelector( 'button, a, input' );
		if ( focusable ) {
			focusable.focus();
		}
	}
	function closeDrawers() {
		document.querySelectorAll( '.rasta-drawer' ).forEach( function ( d ) {
			d.hidden = true;
		} );
		backdrop.hidden = true;
		document.body.classList.remove( 'rasta-locked' );
		if ( lastFocus ) {
			lastFocus.focus();
		}
	}

	/* ---------- Live search ---------- */
	function initSearch( form ) {
		var input = form.querySelector( 'input[type=search]' );
		var box = form.querySelector( '.rasta-search__results' );
		var timer;
		var controller;
		if ( ! cfg.search || ! input || ! box ) {
			return;
		}
		function hide() {
			box.hidden = true;
		}
		function render( items ) {
			box.textContent = '';
			if ( ! items.length ) {
				var empty = document.createElement( 'div' );
				empty.className = 'rasta-search__empty';
				empty.textContent = cfg.noItems;
				box.appendChild( empty );
			}
			items.forEach( function ( it ) {
				var a = document.createElement( 'a' );
				a.className = 'rasta-search__item';
				a.href = it.url;
				var img = document.createElement( 'img' );
				img.src = it.image;
				img.alt = '';
				img.loading = 'lazy';
				var text = document.createElement( 'span' );
				var title = document.createElement( 'span' );
				title.textContent = it.title;
				var price = document.createElement( 'span' );
				price.className = 'price';
				price.innerHTML = it.price; // server-rendered price HTML (escaped by WooCommerce)
				text.appendChild( title );
				text.appendChild( price );
				a.appendChild( img );
				a.appendChild( text );
				box.appendChild( a );
			} );
			box.hidden = false;
		}
		input.addEventListener( 'input', function () {
			clearTimeout( timer );
			var q = input.value.trim();
			if ( q.length < 2 ) {
				hide();
				return;
			}
			timer = setTimeout( function () {
				if ( controller ) {
					controller.abort();
				}
				controller = new AbortController();
				var cat = form.querySelector( '.rasta-search__cat' );
				fetch( cfg.search + '&q=' + encodeURIComponent( q ) + ( cat && cat.value ? '&cat=' + encodeURIComponent( cat.value ) : '' ), { signal: controller.signal } )
					.then( function ( r ) {
						return r.json();
					} )
					.then( function ( res ) {
						if ( res.success ) {
							render( res.data );
						}
					} )
					.catch( function () {} );
			}, 250 );
		} );
		input.addEventListener( 'keydown', function ( e ) {
			var items = box.querySelectorAll( '.rasta-search__item' );
			if ( box.hidden || ! items.length || ( e.key !== 'ArrowDown' && e.key !== 'ArrowUp' ) ) {
				return;
			}
			e.preventDefault();
			var idx = Array.prototype.findIndex.call( items, function ( i ) {
				return i.classList.contains( 'is-active' );
			} );
			items.forEach( function ( i ) {
				i.classList.remove( 'is-active' );
			} );
			idx = e.key === 'ArrowDown' ? ( idx + 1 ) % items.length : ( idx - 1 + items.length ) % items.length;
			items[ idx ].classList.add( 'is-active' );
			items[ idx ].focus();
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! form.contains( e.target ) ) {
				hide();
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		backdrop = document.querySelector( '.rasta-backdrop' );

		document.addEventListener( 'click', function ( e ) {
			var opener = e.target.closest( '[data-rasta-open]' );
			if ( opener ) {
				e.preventDefault();
				openDrawer( opener.getAttribute( 'data-rasta-open' ) );
				return;
			}
			if ( e.target.closest( '[data-rasta-close]' ) || e.target === backdrop ) {
				closeDrawers();
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && backdrop && ! backdrop.hidden ) {
				closeDrawers();
			}
		} );

		var header = document.querySelector( '.rasta-header' );
		if ( header && document.body.classList.contains( 'rasta-sticky' ) ) {
			var onScroll = function () {
				header.classList.toggle( 'is-scrolled', window.scrollY > 8 );
			};
			window.addEventListener( 'scroll', onScroll, { passive: true } );
			onScroll();
		}

		document.querySelectorAll( '.rasta-search' ).forEach( initSearch );
		initToTop();
		initView();
		initLoadMore();
		initStickyCart();
		initAccordion();
		initCart();
	} );

	// Hide the preloader as soon as the page has loaded (and never block for more than 4 s).
	function hidePreloader() {
		var p = document.querySelector( '.rasta-preloader' );
		if ( p ) {
			p.classList.add( 'is-done' );
			setTimeout( function () {
				p.remove();
			}, 400 );
		}
	}
	window.addEventListener( 'load', hidePreloader );
	setTimeout( hidePreloader, 4000 );

	/* ---------- Back to top ---------- */
	function initToTop() {
		var btn = document.querySelector( '.rasta-to-top' );
		if ( ! btn ) {
			return;
		}
		window.addEventListener(
			'scroll',
			function () {
				btn.hidden = window.scrollY < 600;
			},
			{ passive: true }
		);
		btn.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			window.scrollTo( { top: 0, behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
		} );
	}

	/* ---------- Grid / list view (remembered per browser) ---------- */
	function initView() {
		var buttons = document.querySelectorAll( '[data-rasta-view]' );
		if ( ! buttons.length ) {
			return;
		}
		function set( view ) {
			document.querySelectorAll( 'ul.products' ).forEach( function ( ul ) {
				ul.classList.toggle( 'rasta-list-view', 'list' === view );
			} );
			buttons.forEach( function ( b ) {
				b.setAttribute( 'aria-pressed', b.getAttribute( 'data-rasta-view' ) === view ? 'true' : 'false' );
			} );
			try {
				localStorage.setItem( 'rastaView', view );
			} catch ( e ) {}
		}
		buttons.forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				set( b.getAttribute( 'data-rasta-view' ) );
			} );
		} );
		try {
			if ( 'list' === localStorage.getItem( 'rastaView' ) ) {
				set( 'list' );
			}
		} catch ( e ) {}
	}

	/* ---------- Load more / infinite scroll ---------- */
	function initLoadMore() {
		var btn = document.querySelector( '[data-rasta-more]' );
		var list = document.querySelector( 'ul.products, .rasta-posts, .rasta-projects' );
		var PAG = '.woocommerce-pagination, .navigation.pagination';
		if ( ! btn || ! list ) {
			return;
		}
		var mode = btn.getAttribute( 'data-mode' ) || cfg.pagination;
		var busy = false;
		var io = null;
		function next() {
			var link = document.querySelector( '.woocommerce-pagination a.next, .navigation.pagination a.next' );
			if ( busy || ! link ) {
				return;
			}
			busy = true;
			btn.textContent = cfg.loading;
			fetch( link.href, { credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.text();
				} )
				.then( function ( html ) {
					var doc = new DOMParser().parseFromString( html, 'text/html' );
					var src = doc.querySelector( 'ul.products, .rasta-posts, .rasta-projects' );
					( src ? Array.prototype.slice.call( src.children ) : [] ).forEach( function ( li ) {
						list.appendChild( document.importNode( li, true ) );
					} );
					var pag = document.querySelector( PAG );
					var newPag = doc.querySelector( PAG );
					if ( pag && newPag ) {
						pag.innerHTML = newPag.innerHTML;
					}
					if ( ! document.querySelector( '.woocommerce-pagination a.next, .navigation.pagination a.next' ) ) {
						btn.parentNode.remove();
					}
					window.history.replaceState( null, '', link.href );
					document.body.dispatchEvent( new CustomEvent( 'rasta:products-loaded' ) );
				} )
				.finally( function () {
					busy = false;
					btn.textContent = cfg.loadMore;
					if ( io && btn.isConnected ) {
						// Re-observe so a button that is still on screen triggers the next page.
						io.unobserve( btn );
						io.observe( btn );
					}
				} );
		}
		btn.addEventListener( 'click', next );
		if ( 'infinite' === mode && 'IntersectionObserver' in window ) {
			io = new IntersectionObserver( function ( entries ) {
				if ( entries[ 0 ].isIntersecting ) {
					next();
				}
			}, { rootMargin: '400px' } );
			io.observe( btn );
		}
	}

	/* ---------- Sticky add-to-cart bar ---------- */
	function initStickyCart() {
		var bar = document.querySelector( '.rasta-sticky-cart' );
		var form = document.querySelector( '.summary form.cart, .rasta-layout form.cart' );
		if ( ! bar || ! form || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		new IntersectionObserver( function ( entries ) {
			bar.hidden = entries[ 0 ].isIntersecting || entries[ 0 ].boundingClientRect.top > 0;
		} ).observe( form );
		bar.addEventListener( 'click', function ( e ) {
			var a = e.target.closest( '[data-rasta-scroll]' );
			if ( a ) {
				e.preventDefault();
				form.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			}
		} );
	}

	/* ---------- Product tabs as an accordion ---------- */
	function initAccordion() {
		if ( ! document.body.classList.contains( 'rasta-tabs--accordion' ) ) {
			return;
		}
		document.querySelectorAll( '.woocommerce-tabs .woocommerce-Tabs-panel' ).forEach( function ( panel, i ) {
			var tab = document.querySelector( '.woocommerce-tabs .wc-tabs a[href="#' + panel.id + '"]' );
			var btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'rasta-accordion__toggle';
			btn.textContent = tab ? tab.textContent.trim() : panel.id;
			btn.setAttribute( 'aria-expanded', 0 === i ? 'true' : 'false' );
			btn.setAttribute( 'aria-controls', panel.id );
			panel.parentNode.insertBefore( btn, panel );
			panel.style.display = 0 === i ? 'block' : 'none';
			btn.addEventListener( 'click', function () {
				var open = 'true' !== btn.getAttribute( 'aria-expanded' );
				btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				panel.style.display = open ? 'block' : 'none';
			} );
		} );
	}

	/* ---------- Mini cart drawer & copy-link buttons ---------- */
	function initCart() {
		if ( window.jQuery && 'none' !== cfg.afterAdd ) {
			window.jQuery( document.body ).on( 'added_to_cart', function () {
				if ( 'popup' === cfg.afterAdd ) {
					var t = document.createElement( 'div' );
					t.className = 'rasta-toast';
					t.setAttribute( 'role', 'status' );
					t.textContent = cfg.added + ' ';
					if ( cfg.cartUrl ) {
						var a = document.createElement( 'a' );
						a.href = cfg.cartUrl;
						a.textContent = cfg.viewCart;
						t.appendChild( a );
					}
					document.body.appendChild( t );
					setTimeout( function () {
						t.remove();
					}, 4000 );
				} else if ( cfg.cartDrawer && cfg.openOnAdd ) {
					openDrawer( 'rasta-cart' );
					if ( cfg.autoHide ) {
						setTimeout( closeDrawers, 3000 );
					}
				}
			} );
		}
		document.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-rasta-copy]' );
			if ( ! b ) {
				return;
			}
			var text = b.getAttribute( 'data-rasta-copy' );
			var done = function () {
				b.setAttribute( 'aria-label', b.getAttribute( 'data-done' ) );
				b.classList.add( 'is-done' );
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( text ).then( done );
				return;
			}
			// No Clipboard API on plain http: copy through a hidden textarea.
			var t = document.createElement( 'textarea' );
			t.value = text;
			t.setAttribute( 'readonly', '' );
			t.style.position = 'fixed';
			t.style.opacity = '0';
			document.body.appendChild( t );
			t.select();
			if ( document.execCommand( 'copy' ) ) {
				done();
			}
			t.remove();
		} );
	}
} )();

/* Theme settings behaviour (Rasta Core → Theme settings). Settings come from window.rastaOpts. */
( function () {
	'use strict';
	var o = window.rastaOpts || {};
	var $ = window.jQuery;

	function ready( fn ) {
		if ( 'loading' !== document.readyState ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	/* Collapsible widget titles and product category accordion (re-run after AJAX shop loads). */
	function initWidgets( root ) {
		if ( o.collapse ) {
			root.querySelectorAll( '.widget .widget-title, .widget .widgettitle' ).forEach( function ( t ) {
				if ( t.dataset.rastaToggle ) {
					return;
				}
				t.dataset.rastaToggle = '1';
				t.setAttribute( 'role', 'button' );
				t.setAttribute( 'tabindex', '0' );
				t.setAttribute( 'aria-expanded', 'true' );
				function toggle() {
					var open = 'true' !== t.getAttribute( 'aria-expanded' );
					t.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
					t.parentNode.classList.toggle( 'is-collapsed', ! open );
				}
				t.addEventListener( 'click', toggle );
				t.addEventListener( 'keydown', function ( e ) {
					if ( 'Enter' === e.key || ' ' === e.key ) {
						e.preventDefault();
						toggle();
					}
				} );
			} );
		}
		if ( o.catsAcc ) {
			root.querySelectorAll( '.widget_product_categories li.cat-parent' ).forEach( function ( li ) {
				var sub = li.querySelector( ':scope > ul.children' );
				if ( ! sub || li.querySelector( ':scope > .rasta-cat-toggle' ) ) {
					return;
				}
				var open = li.classList.contains( 'current-cat' ) || li.classList.contains( 'current-cat-parent' );
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'rasta-cat-toggle';
				b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				b.setAttribute( 'aria-label', '+' );
				sub.hidden = ! open;
				b.addEventListener( 'click', function () {
					sub.hidden = ! sub.hidden;
					b.setAttribute( 'aria-expanded', sub.hidden ? 'false' : 'true' );
				} );
				li.insertBefore( b, sub );
			} );
		}
	}

	/* Off-canvas sidebar on tablets and phones. */
	function initOffcanvas() {
		var side = document.querySelector( '.rasta-offcanvas-sidebar .rasta-sidebar' );
		if ( ! side || ! window.matchMedia( '(max-width: 1024px)' ).matches ) {
			return;
		}
		var content = side.parentNode.querySelector( '.rasta-content' ) || side.parentNode;
		side.id = side.id || 'rasta-side';
		side.classList.add( 'rasta-drawer', 'rasta-drawer--start' );
		side.hidden = true;
		var head = document.createElement( 'div' );
		head.className = 'rasta-drawer__head';
		head.innerHTML = '<strong></strong><button type="button" class="rasta-drawer__close" data-rasta-close aria-label="×">×</button>';
		head.querySelector( 'strong' ).textContent = o.sidebar || '';
		side.insertBefore( head, side.firstChild );
		document.body.appendChild( side );
		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'button rasta-sidebar-btn';
		btn.setAttribute( 'data-rasta-open', side.id );
		btn.textContent = o.sidebar || '';
		content.insertBefore( btn, content.firstChild );
	}

	/* Filters area toggle. */
	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest( '.rasta-filters-toggle' );
		if ( ! t ) {
			return;
		}
		var area = document.getElementById( t.getAttribute( 'aria-controls' ) );
		if ( area ) {
			area.hidden = ! area.hidden;
			t.setAttribute( 'aria-expanded', area.hidden ? 'false' : 'true' );
		}
	} );

	/* AJAX shop: pagination, ordering and filter widget links reload only the products area. */
	function initAjaxShop() {
		var box = document.querySelector( '.rasta-woo .rasta-content' );
		if ( ! o.ajaxShop || ! box || ! window.fetch || ! window.DOMParser ) {
			return;
		}
		function load( url, push ) {
			box.classList.add( 'is-loading' );
			fetch( url, { credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.text();
				} )
				.then( function ( html ) {
					var doc = new DOMParser().parseFromString( html, 'text/html' );
					var fresh = doc.querySelector( '.rasta-woo .rasta-content' );
					if ( ! fresh ) {
						window.location.href = url;
						return;
					}
					box.innerHTML = fresh.innerHTML;
					[ '.rasta-woo .rasta-sidebar', '#rasta-filters .rasta-drawer__body' ].forEach( function ( sel ) {
						var a = document.querySelector( sel );
						var b = doc.querySelector( sel );
						if ( a && b ) {
							a.innerHTML = b.innerHTML;
							initWidgets( a );
						}
					} );
					initWidgets( box );
					if ( push ) {
						window.history.pushState( { rastaShop: 1 }, '', url );
					}
					document.title = doc.title;
					if ( o.ajaxTop ) {
						box.scrollIntoView( { behavior: 'smooth', block: 'start' } );
					}
					document.body.dispatchEvent( new CustomEvent( 'rasta:products-loaded' ) );
				} )
				.catch( function () {
					window.location.href = url;
				} )
				.finally( function () {
					box.classList.remove( 'is-loading' );
				} );
		}
		document.addEventListener( 'click', function ( e ) {
			var a = e.target.closest( '.woocommerce-pagination a, .rasta-woo .rasta-sidebar .widget a, #rasta-filters .widget a, .rasta-filters-area .widget a' );
			if ( ! a || e.ctrlKey || e.metaKey || e.shiftKey || a.target || a.origin !== window.location.origin || a.closest( '.product, .product_list_widget' ) ) {
				return;
			}
			e.preventDefault();
			load( a.href, true );
		} );
		document.addEventListener( 'change', function ( e ) {
			var sel = e.target.closest( '.woocommerce-ordering select' );
			if ( ! sel ) {
				return;
			}
			e.stopImmediatePropagation();
			var url = new URL( window.location.href.replace( /\/page\/\d+\/?/, '/' ) );
			new FormData( sel.form ).forEach( function ( v, k ) {
				url.searchParams.set( k, v );
			} );
			url.searchParams.delete( 'paged' );
			load( url.toString(), true );
		}, true );
		window.addEventListener( 'popstate', function ( e ) {
			if ( e.state && e.state.rastaShop ) {
				load( window.location.href, false );
			}
		} );
		window.history.replaceState( { rastaShop: 1 }, '', window.location.href );
	}

	/* AJAX add to cart on product pages. */
	function initAjaxSingle() {
		if ( ! o.ajaxSingle || ! $ || ! window.fetch ) {
			return;
		}
		document.addEventListener( 'submit', function ( e ) {
			var form = e.target.closest( '.summary form.cart' );
			if ( ! form || form.classList.contains( 'grouped_form' ) || form.querySelector( 'input[type=file]' ) ) {
				return;
			}
			var btn = form.querySelector( '[type=submit]' );
			if ( btn && ( btn.disabled || btn.classList.contains( 'disabled' ) ) ) {
				return;
			}
			e.preventDefault();
			var data = new FormData( form );
			if ( btn && btn.name && ! data.has( btn.name ) ) {
				data.append( btn.name, btn.value );
			}
			if ( btn ) {
				btn.classList.add( 'loading' );
			}
			fetch( form.action || window.location.href, { method: 'POST', body: data, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.text();
				} )
				.then( function ( html ) {
					var doc = new DOMParser().parseFromString( html, 'text/html' );
					var err = doc.querySelector( '.woocommerce-error' );
					var notices = document.querySelector( '.woocommerce-notices-wrapper' );
					if ( err && notices ) {
						notices.innerHTML = '';
						notices.appendChild( document.importNode( err, true ) );
						notices.scrollIntoView( { block: 'center' } );
						return;
					}
					$( document.body ).one( 'wc_fragments_refreshed', function () {
						$( document.body ).trigger( 'added_to_cart', [ {}, '', $( btn ) ] );
					} );
					$( document.body ).trigger( 'wc_fragment_refresh' );
				} )
				.catch( function () {
					form.submit();
				} )
				.finally( function () {
					if ( btn ) {
						btn.classList.remove( 'loading' );
					}
				} );
		} );
	}

	/* Mini cart quantity: posts WooCommerce's own cart form, then refreshes fragments. */
	function initMiniQty() {
		if ( ! o.miniQty || ! $ || ! o.cartUrl ) {
			return;
		}
		var timer;
		document.addEventListener( 'change', function ( e ) {
			var input = e.target.closest( '.rasta-mini-qty input' );
			if ( ! input ) {
				return;
			}
			clearTimeout( timer );
			timer = setTimeout( function () {
				var data = new FormData();
				data.append( 'cart[' + input.dataset.key + '][qty]', input.value );
				data.append( 'update_cart', '1' );
				data.append( 'woocommerce-cart-nonce', o.cartNonce );
				input.closest( 'li' ).classList.add( 'is-loading' );
				fetch( o.cartUrl, { method: 'POST', body: data, credentials: 'same-origin' } ).finally( function () {
					$( document.body ).trigger( 'wc_fragment_refresh' );
				} );
			}, 400 );
		} );
	}

	ready( function () {
		initWidgets( document );
		initOffcanvas();
		initAjaxShop();
		initAjaxSingle();
		initMiniQty();
	} );
}() );
