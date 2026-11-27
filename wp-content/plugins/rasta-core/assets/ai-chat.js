/**
 * Rasta AI chat widget. Data: window.rastaChat (wp_localize_script in modules/ai.php).
 * Replies are inserted as text (never HTML). History lives only in this page view.
 */
( function () {
	var C = window.rastaChat;
	if ( ! C ) {
		return;
	}
	var history = [];
	var wrap = document.createElement( 'div' );
	wrap.className = 'rasta-chat';
	wrap.innerHTML =
		'<button type="button" class="rasta-chat__toggle" aria-expanded="false"><span aria-hidden="true">💬</span></button>' +
		'<section class="rasta-chat__panel" role="dialog" hidden>' +
		'<header class="rasta-chat__head"><strong></strong><span></span><button type="button" class="rasta-chat__close">×</button></header>' +
		'<div class="rasta-chat__log" aria-live="polite"></div>' +
		'<div class="rasta-chat__questions"></div>' +
		'<form class="rasta-chat__form"><input type="text" maxlength="1000" required><button type="submit"></button></form>' +
		'</section>';
	document.body.appendChild( wrap );

	var toggle = wrap.querySelector( '.rasta-chat__toggle' );
	var panel = wrap.querySelector( '.rasta-chat__panel' );
	var log = wrap.querySelector( '.rasta-chat__log' );
	var form = wrap.querySelector( 'form' );
	var input = form.querySelector( 'input' );
	var send = form.querySelector( 'button' );
	toggle.setAttribute( 'aria-label', C.open );
	panel.setAttribute( 'aria-label', C.name );
	wrap.querySelector( '.rasta-chat__head strong' ).textContent = C.name;
	wrap.querySelector( '.rasta-chat__head span' ).textContent = C.title;
	wrap.querySelector( '.rasta-chat__close' ).setAttribute( 'aria-label', C.close );
	input.placeholder = C.placeholder;
	input.setAttribute( 'aria-label', C.placeholder );
	send.textContent = C.send;

	function bubble( text, who ) {
		var p = document.createElement( 'p' );
		p.className = 'rasta-chat__msg rasta-chat__msg--' + who;
		p.textContent = text;
		log.appendChild( p );
		log.scrollTop = log.scrollHeight;
		return p;
	}
	if ( C.intro ) {
		bubble( C.intro, 'bot' );
	}
	var qbox = wrap.querySelector( '.rasta-chat__questions' );
	( C.questions || [] ).forEach( function ( q ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.textContent = q;
		b.addEventListener( 'click', function () {
			ask( q );
		} );
		qbox.appendChild( b );
	} );

	function setOpen( open ) {
		panel.hidden = ! open;
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		toggle.setAttribute( 'aria-label', open ? C.close : C.open );
		if ( open ) {
			input.focus();
		} else {
			toggle.focus();
		}
	}
	toggle.addEventListener( 'click', function () {
		setOpen( panel.hidden );
	} );
	wrap.querySelector( '.rasta-chat__close' ).addEventListener( 'click', function () {
		setOpen( false );
	} );
	panel.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			setOpen( false );
		}
	} );

	function ask( text ) {
		text = String( text ).trim();
		if ( ! text || send.disabled ) {
			return;
		}
		bubble( text, 'user' );
		qbox.hidden = true;
		input.value = '';
		send.disabled = true;
		var wait = bubble( '…', 'bot' );
		wait.classList.add( 'is-wait' );
		var body = new FormData();
		body.append( 'action', 'rasta_ai_chat' );
		body.append( 'nonce', C.nonce );
		body.append( 'message', text );
		body.append( 'history', JSON.stringify( history.slice( -10 ) ) );
		fetch( C.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( r ) {
				var reply = r && r.success ? r.data.reply : ( r && r.data && r.data.message ) || C.error;
				wait.textContent = reply;
				wait.classList.remove( 'is-wait' );
				if ( r && r.success ) {
					history.push( { role: 'user', content: text }, { role: 'assistant', content: reply } );
				}
			} )
			.catch( function () {
				wait.textContent = C.error;
				wait.classList.remove( 'is-wait' );
			} )
			.finally( function () {
				send.disabled = false;
				log.scrollTop = log.scrollHeight;
				input.focus();
			} );
	}
	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		ask( input.value );
	} );
}() );
