/* Rasta Core front-end: OTP login, toggles, countdowns. No dependencies. */
( function () {
	'use strict';
	var cfg = window.rastaCore || {};
	cfg.post = function ( a, d ) {
		return post( a, d );
	};

	function post( action, data ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );
		Object.keys( data ).forEach( function ( k ) {
			body.append( k, data[ k ] );
		} );
		return fetch( cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' } ).then( function ( r ) {
			return r.json();
		} );
	}

	/* ---------- OTP ---------- */
	function initOtp( root ) {
		var mobileForm = root.querySelector( '.rasta-otp__step--mobile' );
		var codeForm = root.querySelector( '.rasta-otp__step--code' );
		var msg = root.querySelector( '.rasta-otp__msg' );
		var resend = root.querySelector( '.rasta-otp__resend' );
		var mobile = '';
		var timer;

		function say( text, ok ) {
			msg.textContent = text || '';
			msg.className = 'rasta-otp__msg' + ( ok ? ' is-ok' : text ? ' is-error' : '' );
		}
		function busy( form, on ) {
			form.querySelectorAll( 'button[type=submit]' ).forEach( function ( b ) {
				b.disabled = on;
			} );
		}
		function countdown( sec ) {
			clearInterval( timer );
			resend.disabled = true;
			var left = sec;
			var tick = function () {
				if ( left <= 0 ) {
					clearInterval( timer );
					resend.disabled = false;
					resend.textContent = cfg.i18n.resend;
					return;
				}
				resend.textContent = cfg.i18n.resendIn.replace( '%s', left-- );
			};
			tick();
			timer = setInterval( tick, 1000 );
		}
		function send() {
			busy( mobileForm, true );
			var rc = mobileForm.querySelector( '[name="g-recaptcha-response"]' ); // reCAPTCHA (Google login & reCAPTCHA module)
			return post( 'rasta_otp_send', { mobile: mobile, captcha: rc ? rc.value : '' } )
				.then( function ( res ) {
					var d = res.data || {};
					if ( rc && window.grecaptcha ) {
						window.grecaptcha.reset();
					}
					if ( res.success ) {
						mobileForm.hidden = true;
						codeForm.hidden = false;
						codeForm.querySelector( '.rasta-otp__sent' ).textContent = d.message;
						codeForm.querySelector( 'input' ).focus();
						say( '' );
					} else {
						say( d.message || cfg.i18n.error );
					}
					if ( d.wait ) {
						countdown( d.wait );
					}
				} )
				.catch( function () {
					say( cfg.i18n.error );
				} )
				.finally( function () {
					busy( mobileForm, false );
				} );
		}

		mobileForm.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			mobile = mobileForm.querySelector( 'input' ).value;
			send();
		} );
		resend.addEventListener( 'click', send );
		root.querySelector( '.rasta-otp__edit' ).addEventListener( 'click', function () {
			codeForm.hidden = true;
			mobileForm.hidden = false;
			say( '' );
		} );
		codeForm.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			busy( codeForm, true );
			post( 'rasta_otp_verify', {
				mobile: mobile,
				code: codeForm.querySelector( 'input' ).value,
				redirect: root.getAttribute( 'data-redirect' ) || '',
			} )
				.then( function ( res ) {
					if ( res.success ) {
						window.location.href = res.data.redirect;
						return;
					}
					say( ( res.data && res.data.message ) || cfg.i18n.error );
					busy( codeForm, false );
				} )
				.catch( function () {
					say( cfg.i18n.error );
					busy( codeForm, false );
				} );
		} );
		// Auto-submit when the full code is typed or pasted (accepts Persian digits).
		codeForm.querySelector( 'input' ).addEventListener( 'input', function ( e ) {
			var v = e.target.value.replace( /[۰-۹]/g, function ( d ) {
				return '۰۱۲۳۴۵۶۷۸۹'.indexOf( d );
			} ).replace( /\D/g, '' );
			e.target.value = v;
			if ( v.length === ( parseInt( e.target.getAttribute( 'maxlength' ), 10 ) || 5 ) ) {
				codeForm.requestSubmit();
			}
		} );
	}

	/* ---------- Countdown ---------- */
	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}
	function initCountdowns() {
		var els = document.querySelectorAll( '[data-rasta-countdown]' );
		if ( ! els.length ) {
			return;
		}
		var tick = function () {
			var now = Date.now() / 1000;
			els.forEach( function ( el ) {
				var s = Math.max( 0, Math.floor( el.getAttribute( 'data-rasta-countdown' ) - now ) );
				var d = Math.floor( s / 86400 );
				el.textContent = ( d ? d + 'd ' : '' ) + pad( Math.floor( ( s % 86400 ) / 3600 ) ) + ':' + pad( Math.floor( ( s % 3600 ) / 60 ) ) + ':' + pad( s % 60 );
			} );
		};
		tick();
		setInterval( tick, 1000 );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.rasta-otp' ).forEach( initOtp );
		document.querySelectorAll( '[data-rasta-toggle]' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var target = document.getElementById( btn.getAttribute( 'data-rasta-toggle' ) );
				if ( target ) {
					target.hidden = ! target.hidden;
				}
			} );
		} );
		initCountdowns();
	} );
} )();

/* Shop features: wishlist, compare, quick view, swatches, bought-together total, sliders, portfolio filter, popups. */
( function () {
	'use strict';
	var cfg = window.rastaCore || {};
	var i18n = cfg.i18n || {};
	var $ = window.jQuery;

	function setCount( name, n ) {
		document.querySelectorAll( '[data-rasta-count="' + name + '"]' ).forEach( function ( el ) {
			el.textContent = n;
			el.hidden = ! n;
		} );
	}

	function setCookie( name, value, days ) {
		document.cookie = name + '=' + value + ';path=/;max-age=' + days * 86400 + ';SameSite=Lax';
	}

	function notify( text, url, linkText ) {
		var el = document.createElement( 'div' );
		el.className = 'rasta-toast';
		el.setAttribute( 'role', 'status' );
		el.textContent = text + ' ';
		if ( url ) {
			var a = document.createElement( 'a' );
			a.href = url;
			a.textContent = linkText;
			el.appendChild( a );
		}
		document.body.appendChild( el );
		setTimeout( function () {
			el.remove();
		}, 4000 );
	}

	/* ---------- Wishlist & compare toggles ---------- */
	function toggle( btn, kind ) {
		var id = btn.getAttribute( 'data-rasta-' + kind );
		btn.disabled = true;
		cfg.post( 'rasta_' + kind, { product: id } )
			.then( function ( res ) {
				if ( ! res.success ) {
					if ( res.data && res.data.login ) {
						window.location.href = res.data.login;
					}
					return;
				}
				if ( btn.getAttribute( 'data-reload' ) ) {
					window.location.reload();
					return;
				}
				document.querySelectorAll( '[data-rasta-' + kind + '="' + id + '"]' ).forEach( function ( b ) {
					b.classList.toggle( 'is-active', res.data.in );
					b.setAttribute( 'aria-pressed', res.data.in ? 'true' : 'false' );
				} );
				setCount( kind, res.data.count );
				if ( 'compare' === kind && res.data.in && res.data.url ) {
					notify( i18n.compared, res.data.url, i18n.viewCompare );
				}
			} )
			.finally( function () {
				btn.disabled = false;
			} );
	}

	/* ---------- Modals (quick view, promo popup, age gate) ---------- */
	var lastFocus;
	function openModal( modal ) {
		lastFocus = document.activeElement;
		modal.hidden = false;
		modal.classList.add( 'is-open' );
		document.documentElement.classList.add( 'rasta-modal-open' );
		var f = modal.querySelector( 'button, a, input, select' );
		if ( f ) {
			f.focus();
		}
	}
	function closeModal( modal ) {
		if ( ! modal || modal.classList.contains( 'rasta-age' ) ) {
			return; // The age gate only closes through its own buttons.
		}
		modal.classList.remove( 'is-open' );
		modal.hidden = true;
		document.documentElement.classList.remove( 'rasta-modal-open' );
		if ( modal.classList.contains( 'rasta-promo' ) ) {
			setCookie( 'rasta_promo', modal.getAttribute( 'data-version' ) || '1', +modal.getAttribute( 'data-days' ) || 7 );
		}
		if ( lastFocus ) {
			lastFocus.focus();
		}
	}

	function quickview( btn ) {
		var modal = document.querySelector( '.rasta-qv-modal' );
		if ( ! modal ) {
			modal = document.createElement( 'div' );
			modal.className = 'rasta-modal rasta-qv-modal';
			modal.setAttribute( 'role', 'dialog' );
			modal.setAttribute( 'aria-modal', 'true' );
			modal.setAttribute( 'aria-label', i18n.quickview || '' );
			modal.innerHTML = '<div class="rasta-modal__box rasta-modal__box--wide"><button type="button" class="rasta-modal__close" data-rasta-modal-close>&times;</button><div class="rasta-qv-body"></div></div>';
			modal.querySelector( '.rasta-modal__close' ).setAttribute( 'aria-label', i18n.close || 'Close' );
			document.body.appendChild( modal );
		}
		var body = modal.querySelector( '.rasta-qv-body' );
		body.innerHTML = '<div class="rasta-spinner" aria-hidden="true"></div>';
		openModal( modal );
		fetch( cfg.ajax + '?action=rasta_quickview&product=' + encodeURIComponent( btn.getAttribute( 'data-rasta-quickview' ) ), { credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				body.innerHTML = res.success ? res.data.html : '<p>' + i18n.error + '</p>';
				initSwatches( body );
				if ( $ && $.fn.wc_variation_form ) {
					$( body ).find( '.variations_form' ).each( function () {
						$( this ).wc_variation_form();
					} );
				}
			} )
			.catch( function () {
				body.innerHTML = '<p>' + i18n.error + '</p>';
			} );
	}

	/* ---------- Variation swatches: drive WooCommerce's hidden select ---------- */
	function initSwatches( root ) {
		root.querySelectorAll( '.rasta-swatches' ).forEach( function ( wrap ) {
			var holder = wrap.previousElementSibling;
			var select = holder && holder.querySelector( 'select' );
			if ( ! select || wrap.getAttribute( 'data-ready' ) ) {
				return;
			}
			wrap.setAttribute( 'data-ready', '1' );
			function sync() {
				var available = {};
				Array.prototype.forEach.call( select.options, function ( o ) {
					if ( o.value && ! o.disabled ) {
						available[ o.value ] = true;
					}
				} );
				wrap.querySelectorAll( '.rasta-swatch' ).forEach( function ( b ) {
					var v = b.getAttribute( 'data-value' );
					b.setAttribute( 'aria-pressed', v === select.value ? 'true' : 'false' );
					b.classList.toggle( 'is-disabled', ! available[ v ] );
				} );
				var name = wrap.querySelector( '.rasta-swatches__name' );
				if ( name ) {
					var cur = wrap.querySelector( '.rasta-swatch[aria-pressed="true"]' );
					name.textContent = cur ? cur.getAttribute( 'title' ) : '';
				}
			}
			wrap.addEventListener( 'click', function ( e ) {
				var b = e.target.closest( '.rasta-swatch' );
				if ( ! b || b.classList.contains( 'is-disabled' ) ) {
					return;
				}
				var v = b.getAttribute( 'data-value' );
				select.value = select.value === v ? '' : v;
				// WooCommerce listens through jQuery, so trigger the change there.
				if ( $ ) {
					$( select ).trigger( 'change' );
				} else {
					select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				}
				sync();
			} );
			select.addEventListener( 'change', sync );
			if ( $ ) {
				$( select ).closest( 'form' ).on( 'woocommerce_update_variation_values reset_data', function () {
					setTimeout( sync, 0 );
				} );
			}
			sync();
		} );
	}

	/* ---------- Frequently bought together: live total ---------- */
	function money( n ) {
		var p = cfg.price || { decimals: 0, dec: '.', thousand: ',', format: '%2$s %1$s', symbol: '' };
		var parts = n.toFixed( p.decimals ).split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, p.thousand );
		return p.format.replace( '%1$s', p.symbol ).replace( '%2$s', parts.join( p.dec ) );
	}
	function initFbt( form ) {
		var out = form.querySelector( '[data-rasta-fbt-total]' );
		form.addEventListener( 'change', function () {
			var sum = 0;
			form.querySelectorAll( 'input[name="rasta_fbt[]"]:checked' ).forEach( function ( c ) {
				sum += parseFloat( c.getAttribute( 'data-price' ) ) || 0;
			} );
			out.textContent = money( sum );
		} );
	}

	/* ---------- Slider (CSS scroll-snap does the motion) ---------- */
	function initSlider( el ) {
		var track = el.querySelector( '.rasta-slider__track' );
		var slides = track.children;
		var dots = el.querySelectorAll( '.rasta-slider__dots button' );
		var delay = ( +el.getAttribute( 'data-autoplay' ) || 0 ) * 1000;
		var timer;
		var raf;
		function current() {
			var t = track.getBoundingClientRect();
			for ( var i = 0; i < slides.length; i++ ) {
				var r = slides[ i ].getBoundingClientRect();
				if ( Math.abs( r.left - t.left ) < r.width / 2 ) {
					return i;
				}
			}
			return 0;
		}
		function go( i ) {
			i = ( i + slides.length ) % slides.length;
			// Scroll by the on-screen offset of the target slide: correct in both LTR and RTL.
			track.scrollBy( { left: slides[ i ].getBoundingClientRect().left - track.getBoundingClientRect().left, behavior: 'smooth' } );
		}
		function mark() {
			var c = current();
			dots.forEach( function ( d, i ) {
				d.setAttribute( 'aria-current', i === c ? 'true' : 'false' );
			} );
			Array.prototype.forEach.call( slides, function ( s, i ) {
				s.classList.toggle( 'is-active', i === c );
			} );
		}
		function stop() {
			clearInterval( timer );
		}
		function play() {
			stop();
			if ( delay && slides.length > 1 && ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
				timer = setInterval( function () {
					go( current() + 1 );
				}, delay );
			}
		}
		el.querySelectorAll( '[data-dir]' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				go( current() + +b.getAttribute( 'data-dir' ) );
				play();
			} );
		} );
		dots.forEach( function ( d ) {
			d.addEventListener( 'click', function () {
				go( +d.getAttribute( 'data-index' ) );
				play();
			} );
		} );
		track.addEventListener( 'scroll', function () {
			cancelAnimationFrame( raf );
			raf = requestAnimationFrame( mark );
		} );
		el.addEventListener( 'mouseenter', stop );
		el.addEventListener( 'mouseleave', play );
		el.addEventListener( 'focusin', stop );
		mark();
		play();
	}

	/* ---------- Portfolio filter ---------- */
	function initFilter( bar ) {
		var grid = bar.nextElementSibling;
		bar.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-filter]' );
			if ( ! b || ! grid ) {
				return;
			}
			var f = b.getAttribute( 'data-filter' );
			bar.querySelectorAll( '[data-filter]' ).forEach( function ( x ) {
				x.classList.toggle( 'is-active', x === b );
				x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' );
			} );
			grid.querySelectorAll( '[data-cats]' ).forEach( function ( item ) {
				item.hidden = !! f && ( ' ' + item.getAttribute( 'data-cats' ) + ' ' ).indexOf( ' ' + f + ' ' ) < 0;
			} );
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var t = e.target;
		var b;
		if ( ! t.closest ) {
			return;
		}
		if ( ( b = t.closest( '[data-rasta-wishlist]' ) ) ) {
			e.preventDefault();
			toggle( b, 'wishlist' );
		} else if ( ( b = t.closest( '[data-rasta-compare]' ) ) ) {
			e.preventDefault();
			toggle( b, 'compare' );
		} else if ( ( b = t.closest( '[data-rasta-quickview]' ) ) ) {
			e.preventDefault();
			quickview( b );
		} else if ( t.closest( '[data-rasta-modal-close]' ) || t.classList.contains( 'rasta-modal' ) ) {
			closeModal( t.closest( '.rasta-modal' ) );
		} else if ( ( b = t.closest( '[data-rasta-age]' ) ) ) {
			var gate = b.closest( '.rasta-age' );
			if ( 'yes' === b.getAttribute( 'data-rasta-age' ) ) {
				setCookie( 'rasta_age', '1', 365 );
				gate.remove();
				document.documentElement.classList.remove( 'rasta-modal-open' );
			} else {
				if ( gate.getAttribute( 'data-redirect' ) ) {
					window.location.href = gate.getAttribute( 'data-redirect' );
				} else {
					gate.querySelector( '.rasta-modal__box' ).textContent = gate.getAttribute( 'data-error' ) || '';
				}
			}
		} else if ( ( b = t.closest( '[data-rasta-cookie]' ) ) ) {
			setCookie( 'rasta_cookie', b.closest( '.rasta-cookie' ).getAttribute( 'data-version' ) || '1', 365 );
			b.closest( '.rasta-cookie' ).remove();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		var open = document.querySelector( '.rasta-modal.is-open:not(.rasta-age)' );
		if ( 'Escape' === e.key && open ) {
			closeModal( open );
		}
	} );

	document.addEventListener( 'DOMContentLoaded', function () {
		initSwatches( document );
		document.querySelectorAll( '.rasta-fbt__form' ).forEach( initFbt );
		document.querySelectorAll( '[data-rasta-slider]' ).forEach( initSlider );
		document.querySelectorAll( '[data-rasta-filter]' ).forEach( initFilter );
		if ( document.querySelector( '.rasta-age.is-open' ) ) {
			document.documentElement.classList.add( 'rasta-modal-open' );
		}
		var promo = document.querySelector( '.rasta-promo' );
		if ( promo && ! ( promo.getAttribute( 'data-hide-mobile' ) && window.matchMedia( '(max-width: 767px)' ).matches ) ) {
			var views = 0;
			try {
				views = +( localStorage.getItem( 'rasta_pv' ) || 0 ) + 1;
				localStorage.setItem( 'rasta_pv', views );
			} catch ( err ) {}
			var scrollAt = +promo.getAttribute( 'data-scroll' ) || 0;
			if ( views >= ( +promo.getAttribute( 'data-pages' ) || 0 ) ) {
				if ( scrollAt ) {
					var onScroll = function () {
						if ( window.scrollY >= scrollAt ) {
							window.removeEventListener( 'scroll', onScroll );
							openModal( promo );
						}
					};
					window.addEventListener( 'scroll', onScroll, { passive: true } );
				} else {
					setTimeout( function () {
						openModal( promo );
					}, ( +promo.getAttribute( 'data-delay' ) || 0 ) * 1000 );
				}
			}
		}
	} );
} )();
