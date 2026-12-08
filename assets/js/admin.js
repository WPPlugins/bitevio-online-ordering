/*
 * bitevio pages in wp-admin (loaded only on our own page): the green "found" card while the owner
 * types the ordering link, the six connection code boxes, "Are you sure?" questions, and the live
 * preview (colour, style and size change at once; Save puts them on the site).
 * Texts come from PHP (wp_localize_script), so they are translated.
 */
( function () {
	'use strict';
	var cfg = window.webfymtAdmin || { text: {} };
	var T = cfg.text || {};

	/* "Are you sure?" before dangerous buttons. */
	document.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		var q = form && form.getAttribute && form.getAttribute( 'data-webfymt-confirm' );
		if ( q && ! window.confirm( q ) ) {
			e.preventDefault();
		}
	} );

	/* Setup step 1: look the restaurant up while the link is typed. */
	var link = document.getElementById( 'webfymt_link' );
	var found = document.getElementById( 'webfymt_found' );
	if ( link && found && cfg.ajax ) {
		var timer = null;
		var last = '';
		var el = function ( tag, cls, text ) {
			var n = document.createElement( tag );
			if ( cls ) {
				n.className = cls;
			}
			if ( text ) {
				n.textContent = text;
			}
			return n;
		};
		var show = function ( data, error ) {
			found.textContent = '';
			found.hidden = false;
			found.classList.toggle( 'is-error', !! error );
			if ( error ) {
				found.appendChild( el( 'p', '', error ) );
				return;
			}
			found.appendChild( el( 'span', 'wf-found-ini', String( data.name || '?' ).trim().charAt( 0 ).toUpperCase() ) );
			var box = el( 'div' );
			box.appendChild( el( 'h3', '', data.name ) );
			var m = el( 'p', 'wf-found-m' );
			if ( data.city ) {
				m.appendChild( el( 'span', '', data.city ) );
			}
			m.appendChild( el( 'span', '', String( T.dishes || '%d dishes' ).replace( '%d', data.dishes ) ) );
			m.appendChild( el( 'span', data.open ? 'wf-found-open' : '', data.open ? T.open : T.closed ) );
			box.appendChild( m );
			found.appendChild( box );
			var ok = el( 'span', 'wf-found-ok' );
			ok.innerHTML = '<svg class="wf-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
			found.appendChild( ok );
		};
		var check = function () {
			var value = link.value.trim();
			if ( value === last ) {
				return;
			}
			last = value;
			if ( value.length < 3 ) {
				found.hidden = true;
				return;
			}
			if ( ! /\/order\/[a-z0-9-]+/i.test( value ) && ! /^[a-z0-9-]{3,80}$/i.test( value ) ) {
				show( null, T.notLink );
				return;
			}
			show( null, T.checking );
			found.classList.remove( 'is-error' );
			var body = new FormData();
			body.append( 'action', 'webfymt_lookup' );
			body.append( 'nonce', cfg.nonce );
			body.append( 'link', value );
			fetch( cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( r ) {
					if ( value !== last ) {
						return;
					}
					if ( r && r.success ) {
						show( r.data );
					} else {
						show( null, ( r && r.data && r.data.message ) || T.notLink );
					}
				} )
				.catch( function () {} );
		};
		link.addEventListener( 'input', function () {
			clearTimeout( timer );
			timer = setTimeout( check, 600 );
		} );
		if ( link.value ) {
			check();
		}
	}

	/* The six code boxes: one character each, jump to the next, paste the whole code at once. */
	var boxes = document.querySelectorAll( '.wf-code input' );
	Array.prototype.forEach.call( boxes, function ( box, i ) {
		box.addEventListener( 'input', function () {
			box.value = box.value.replace( /[^a-z0-9]/gi, '' ).slice( -1 ).toUpperCase();
			if ( box.value && boxes[ i + 1 ] ) {
				boxes[ i + 1 ].focus();
			}
		} );
		box.addEventListener( 'keydown', function ( e ) {
			if ( 'Backspace' === e.key && ! box.value && boxes[ i - 1 ] ) {
				boxes[ i - 1 ].focus();
			}
		} );
		box.addEventListener( 'paste', function ( e ) {
			var text = ( ( e.clipboardData || window.clipboardData ).getData( 'text' ) || '' ).replace( /[^a-z0-9]/gi, '' ).toUpperCase();
			if ( text.length > 1 ) {
				e.preventDefault();
				for ( var k = 0; k < boxes.length; k++ ) {
					boxes[ k ].value = text.charAt( k ) || '';
				}
				boxes[ Math.min( text.length, boxes.length ) - 1 ].focus();
			}
		} );
	} );

	/* Live preview: Computer or Phone. */
	var screens = document.querySelectorAll( '[data-webfymt-screen]' );
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest && e.target.closest( '[data-webfymt-device]' );
		if ( ! b ) {
			return;
		}
		var phone = 'phone' === b.getAttribute( 'data-webfymt-device' );
		Array.prototype.forEach.call( b.parentNode.querySelectorAll( 'button' ), function ( x ) {
			x.classList.toggle( 'is-on', x === b );
			x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' );
		} );
		Array.prototype.forEach.call( screens, function ( s ) {
			s.classList.toggle( 'is-phone', phone );
		} );
	} );

	/* Live preview: the choices change the preview at once (one class or colour each). */
	var CLASS = {
		preset: 'webfymt-preset-',
		card_style: 'webfymt-cards-',
		button_style: 'webfymt-btn-',
		scheme: 'webfymt-scheme-',
		photo_size: 'webfymt-photo-',
		photo_shape: 'webfymt-shape-'
	};
	var previews = function () {
		return document.querySelectorAll( '[data-webfymt-screen] .webfymt' );
	};
	document.addEventListener( 'input', function ( e ) {
		var input = e.target;
		var m = input && input.name && /\[([a-z_]+)\]$/.exec( input.name );
		if ( ! m ) {
			return;
		}
		var key = m[ 1 ];
		var out = input.id && document.querySelector( 'output[for="' + input.id + '"]' );
		if ( out ) {
			out.textContent = input.value + ' px';
		}
		// RUN PLUGIN W2: your own colour: the last circle takes it (when white text on it stays readable).
		if ( 'color_custom' === key ) {
			var hex = input.value;
			var lum = [ 1, 3, 5 ].reduce( function ( sum, at, i ) {
				var c = parseInt( hex.substr( at, 2 ), 16 ) / 255;
				return sum + [ 0.2126, 0.7152, 0.0722 ][ i ] * ( c <= 0.03928 ? c / 12.92 : Math.pow( ( c + 0.055 ) / 1.055, 2.4 ) );
			}, 0 );
			var ok = 1.05 / ( lum + 0.05 ) >= 4.5;
			var mix = function ( to, amount ) {
				return '#' + [ 1, 3, 5 ].map( function ( at ) {
					var c = parseInt( hex.substr( at, 2 ), 16 );
					return ( '0' + Math.round( c + ( to - c ) * amount ).toString( 16 ) ).slice( -2 );
				} ).join( '' );
			};
			var radio = document.querySelector( '.wf-color.is-custom input' );
			var warn = document.getElementById( 'webfymt_color_warn' );
			if ( warn ) {
				warn.hidden = ok;
			}
			if ( radio && ok ) {
				radio.dataset.base = hex;
				radio.dataset.deep = mix( 0, 0.18 );
				radio.dataset.tint = mix( 255, 0.9 );
				radio.nextElementSibling.style.background = hex;
				radio.checked = true;
				radio.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			}
			return;
		}
		Array.prototype.forEach.call( previews(), function ( p ) {
			if ( 'color' === key && input.dataset.base ) {
				p.style.setProperty( '--webfymt-accent', input.dataset.base );
				p.style.setProperty( '--webfymt-accent-deep', input.dataset.deep );
				p.style.setProperty( '--webfymt-accent-tint', input.dataset.tint );
			} else if ( 'radius' === key ) {
				p.style.setProperty( '--webfymt-radius', input.value + 'px' );
			} else if ( 'font' === key ) {
				p.classList.toggle( 'webfymt-font', 'webfymt' === input.value );
			} else if ( CLASS[ key ] ) {
				Array.prototype.slice.call( p.classList ).forEach( function ( c ) {
					if ( 0 === c.indexOf( CLASS[ key ] ) ) {
						p.classList.remove( c );
					}
				} );
				p.classList.add( CLASS[ key ] + input.value );
			} else if ( 'floating_text' === key ) {
				var b = p.querySelector( '.webfymt-fab-text b' );
				if ( b ) {
					b.textContent = input.value || input.placeholder;
				}
			} else if ( 'position' === key && p.classList.contains( 'webfymt-fab-preview' ) ) {
				p.classList.toggle( 'is-left', 'bottom-left' === input.value );
			} else if ( 'fb_offset' === key ) {
				p.style.setProperty( '--webfymt-fab-offset', input.value + 'px' );
			} else if ( 'fb_icon' === key ) {
				var ic = p.querySelector( '.webfymt-fab-ic' );
				if ( ic ) {
					ic.hidden = 'none' === input.value;
				}
			} else if ( 'fb_size' === key && p.classList.contains( 'webfymt-fab-preview' ) ) {
				p.classList.remove( 'webfymt-fab-s', 'webfymt-fab-m', 'webfymt-fab-l' );
				p.classList.add( 'webfymt-fab-' + input.value );
			}
		} );
	} );
}() );
