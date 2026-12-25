/* Smarfle customer hub: open a button's small form, ask the site (never Smarfle directly) for the customer's link or
   a plan checkout, and say thanks after Stripe sends the visitor back. */
( function () {
	'use strict';

	function post( url, body ) {
		return fetch( url, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( body ),
			credentials: 'same-origin',
		} ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( data ) {
				return { status: r.status, data: data || {} };
			} );
		} );
	}

	function start( box ) {
		var cfg;
		try {
			cfg = JSON.parse( box.getAttribute( 'data-smarfle-hub' ) || '{}' );
		} catch ( e ) {
			return;
		}
		var s = cfg.strings || {};
		var shownAt = Date.now();
		var nonce = '';
		// The forms' nonce, asked for when a form opens (a cached page never holds an expired one).
		function getNonce() {
			return fetch( cfg.endpoints.nonce, { credentials: 'same-origin', cache: 'no-store' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( d ) {
					nonce = ( d && d.nonce ) || '';
				} );
		}
		function postWithNonce( url, body ) {
			var go = function () {
				body.smarfle_nonce = nonce;
				return post( url, body );
			};
			return ( nonce ? Promise.resolve() : getNonce() ).then( go ).then( function ( r ) {
				// An expired nonce (the tab stayed open a day): one fresh nonce, one more try.
				return r.status === 401 || r.status === 403 ? getNonce().then( go ) : r;
			} );
		}
		var notice = box.querySelector( '.smarfle-hub__notice' );

		// Back from Stripe Checkout.
		var back = new URLSearchParams( window.location.search ).get( 'subscription' );
		if ( notice && ( back === 'success' || back === 'canceled' ) ) {
			notice.textContent = back === 'success' ? s.joined : s.canceled;
			notice.hidden = false;
		}

		Array.prototype.forEach.call( box.querySelectorAll( '.smarfle-hub__button[data-panel]' ), function ( btn ) {
			btn.addEventListener( 'click', function () {
				var target = document.getElementById( btn.getAttribute( 'data-panel' ) );
				Array.prototype.forEach.call( box.querySelectorAll( '.smarfle-hub__panel' ), function ( p ) {
					if ( p !== target ) {
						p.hidden = true;
					}
				} );
				Array.prototype.forEach.call( box.querySelectorAll( '.smarfle-hub__button[data-panel]' ), function ( b ) {
					b.setAttribute( 'aria-pressed', b === btn && target && target.hidden ? 'true' : 'false' );
				} );
				if ( target ) {
					if ( target.hidden && ! nonce ) {
						getNonce().catch( function () {} );
					}
					target.hidden = ! target.hidden;
					if ( ! target.hidden ) {
						var first = target.querySelector( 'input:not([type=radio]):not([name=smarfle_hp])' );
						if ( first ) {
							first.focus();
						}
					}
				}
			} );
		} );

		Array.prototype.forEach.call( box.querySelectorAll( '.smarfle-hub__panel' ), function ( form ) {
			var status = form.querySelector( '.smarfle-hub__status' );
			var send = form.querySelector( '.smarfle-hub__send' );
			var say = function ( text, withCall ) {
				status.textContent = text;
				if ( withCall && cfg.call && cfg.call.url ) {
					var a = document.createElement( 'a' );
					a.href = cfg.call.url;
					a.textContent = ' ' + cfg.call.label;
					status.appendChild( a );
				}
			};
			form.addEventListener( 'submit', function ( ev ) {
				ev.preventDefault();
				var kind = form.getAttribute( 'data-kind' );
				var val = function ( name ) {
					var f = form.querySelector( '[name="' + name + '"]' + ( name === 'plan' ? ':checked' : '' ) );
					return f ? String( f.value || '' ).trim() : '';
				};
				var body = { smarfle_hp: val( 'smarfle_hp' ), smarfle_elapsed: Math.round( ( Date.now() - shownAt ) / 1000 ) };
				var url;
				if ( kind === 'plan' ) {
					body.plan = val( 'plan' );
					body.name = val( 'name' );
					body.email = val( 'email' );
					body.phone = val( 'phone' );
					body.page_url = window.location.href.split( '?' )[ 0 ].split( '#' )[ 0 ];
					body.page_title = document.title.slice( 0, 200 );
					if ( ! body.plan || ! body.name || body.email.indexOf( '@' ) < 1 ) {
						say( s.fields );
						return;
					}
					url = cfg.endpoints.plan;
				} else {
					body.kind = kind;
					body.contact = val( 'contact' );
					if ( ! body.contact ) {
						say( s.missing );
						return;
					}
					url = cfg.endpoints.link;
				}
				send.disabled = true;
				say( kind === 'plan' ? s.opening : s.sending );
				postWithNonce( url, body )
					.then( function ( r ) {
						if ( r.data && r.data.ok && kind === 'plan' && r.data.url ) {
							window.location.href = r.data.url;
							return;
						}
						send.disabled = false;
						if ( r.data && r.data.ok ) {
							say( s.sent );
							form.reset();
						} else {
							say( ( r.data && r.data.message ) || ( r.status === 400 ? ( kind === 'plan' ? s.fields : s.missing ) : s.error ), r.status !== 400 );
						}
					} )
					.catch( function () {
						send.disabled = false;
						say( s.error, true );
					} );
			} );
		} );
	}

	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '.smarfle-hub[data-smarfle-hub]' ), start );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
