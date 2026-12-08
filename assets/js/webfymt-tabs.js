/**
 * bitevio menu (RUN MENU, plugin 2.6). Category cards work as tabs: the dishes change in place, the
 * address follows the tab (#pizza) and Back goes to the previous one; arrow keys, Home and End move
 * between tabs. Search looks through every category. "+" flies the dish photo into "Your order" and
 * opens ordering at that dish; while closed it only says when ordering opens. "Your order" shows the
 * real basket of the ordering window. Without this script every category is shown, one after another.
 */
( function () {
	'use strict';
	var d = document, de = d.documentElement, calm = matchMedia( '(prefers-reduced-motion: reduce)' ).matches, KEY = 'webfymt-basket';
	var all = function ( s, r ) { return [].slice.call( ( r || d ).querySelectorAll( s ) ); };
	var bump = function ( el, c ) { el.classList.remove( c ); void el.offsetWidth; el.classList.add( c ); };
	var go = function () { return calm ? 'auto' : 'smooth'; };
	var key = function ( h ) { try { return decodeURIComponent( h ); } catch { return h; } };
	function sb() { de.style.setProperty( '--wf-sb', ( innerWidth - de.clientWidth ) + 'px' ); }
	sb();
	addEventListener( 'resize', sb );

	// "Your order": count and total from the ordering window, kept for this visit.
	var count = 0;
	function basket( b, grew ) {
		var n = b && b.count > 0 ? b.count : 0;
		all( '[data-wf3-fab]' ).forEach( function ( f ) {
			var money = n ? b.total : f.getAttribute( 'data-zero' );
			f.classList.toggle( 'is-empty', ! n );
			f.querySelector( '.wf3-n' ).textContent = n;
			f.querySelector( '.wf3-tot' ).textContent = f.getAttribute( 'data-label' ) + ( money ? ' · ' + money : '' );
			if ( grew && n > count ) { bump( f, 'is-bump' ); }
		} );
		count = n;
	}
	try { basket( JSON.parse( sessionStorage.getItem( KEY ) || 'null' ) ); } catch {}
	d.addEventListener( 'bitevio:basket', function ( e ) {
		var b = e.detail || {};
		try { sessionStorage.setItem( KEY, JSON.stringify( { count: b.count, total: b.total } ) ); } catch {}
		basket( b, true );
	} );
	d.addEventListener( 'webfymt:order-placed', function () {
		try { sessionStorage.removeItem( KEY ); } catch {}
		basket( null );
	} );
	// "See opening hours" only when the opening hours are on this page.
	all( '[data-wf3-hours]' ).forEach( function ( a ) { a.hidden = ! d.getElementById( 'webfymt-hours' ); } );

	all( '[data-webfymt-menu3]' ).forEach( function ( root ) {
		var list = root.querySelector( '.wf3-cats' ), bar = root.querySelector( '.wf3-catbar' ), tabs = all( '.wf3-cat', list );
		var panels = tabs.map( function ( t ) { return root.querySelector( '[data-tab="' + t.getAttribute( 'href' ).slice( 1 ) + '"]' ); } );
		var q = root.querySelector( '[data-wf3-search] input' ), res = root.querySelector( '.wf3-results' ), found = root.querySelector( '.wf3-found' );
		var toast = root.querySelector( '.wf3-toast' ), timer, cur = 0, searching = false;
		list.setAttribute( 'role', 'tablist' );
		tabs.forEach( function ( t, i ) {
			t.setAttribute( 'role', 'tab' );
			t.setAttribute( 'aria-controls', panels[ i ].id );
			panels[ i ].setAttribute( 'role', 'tabpanel' );
			t.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				if ( searching ) { q.value = ''; search(); }
				show( i, i !== cur && 'push' );
			} );
		} );
		function show( i, how, focus ) {
			var p = panels[ i ], t = tabs[ i ], L = list.getBoundingClientRect();
			cur = i;
			tabs.forEach( function ( x, j ) {
				x.setAttribute( 'aria-selected', i === j && ! searching );
				x.tabIndex = i === j ? 0 : -1;
				x.classList.toggle( 'is-on', i === j && ! searching );
				panels[ j ].hidden = i !== j || searching;
			} );
			[ p ].concat( all( '.wf3-fc', p ) ).forEach( function ( e ) { e.style.animation = 'none'; void e.offsetWidth; e.style.animation = ''; } );
			list.scrollTo( { left: list.scrollLeft + t.getBoundingClientRect().left - L.left - ( L.width - t.offsetWidth ) / 2, behavior: go() } );
			if ( focus ) { t.focus(); }
			if ( how ) {
				history[ how + 'State' ]( null, '', '#' + t.getAttribute( 'href' ).slice( 1 ) );
				var top = p.getBoundingClientRect().top, h = bar.getBoundingClientRect().bottom;
				if ( top < h || top > innerHeight - 120 ) { scrollTo( { top: scrollY + top - h - 8, behavior: go() } ); }
			}
		}
		function fromHash() {
			var h = key( location.hash.slice( 1 ) );
			for ( var i = 0; i < tabs.length; i++ ) {
				if ( h && ( key( tabs[ i ].getAttribute( 'href' ).slice( 1 ) ) === h || panels[ i ].getAttribute( 'data-id' ) === h ) ) { return i; }
			}
			return location.hash ? -1 : 0;
		}
		show( Math.max( 0, fromHash() ) );
		addEventListener( 'popstate', function () { var i = fromHash(); if ( i >= 0 ) { show( i ); } } );
		list.addEventListener( 'keydown', function ( e ) {
			var n = tabs.length, k = e.key, j = 'ArrowRight' === k || 'ArrowDown' === k ? ( cur + 1 ) % n : 'ArrowLeft' === k || 'ArrowUp' === k ? ( cur + n - 1 ) % n : 'Home' === k ? 0 : 'End' === k ? n - 1 : -1;
			if ( j >= 0 ) { e.preventDefault(); show( j, 'replace', true ); }
		} );

		// Search through every category (the Popular tab repeats dishes, so it is left out).
		function search() {
			var words = q.value.trim().toLowerCase().split( /\s+/ ).filter( Boolean ), ul = res.querySelector( 'ul' ), n = 0;
			ul.textContent = '';
			searching = words.length > 0;
			if ( searching ) {
				all( '.wf3-panels .wf3-sec:not([data-tab="popular"]) .wf3-fc', root ).forEach( function ( c ) {
					var cat = c.getAttribute( 'data-cat' ), k, tg;
					if ( words.every( function ( w ) { return ( c.textContent + ' ' + cat ).toLowerCase().indexOf( w ) >= 0; } ) ) {
						k = c.cloneNode( true );
						tg = k.querySelector( '.wf3-tg' ) || k.insertBefore( d.createElement( 'span' ), k.querySelector( '.wf3-dn' ) );
						tg.className = 'wf3-tg';
						tg.textContent = cat;
						k.style.setProperty( '--i', n++ % 12 );
						ul.appendChild( k );
					}
				} );
				found.querySelector( 'p' ).textContent = n ? '' : root.getAttribute( 'data-none' ).replace( '%s', q.value.trim() );
			}
			res.hidden = ! n;
			found.hidden = ! searching || n > 0;
			show( cur );
		}
		if ( q ) {
			q.form.hidden = false;
			q.addEventListener( 'input', search );
			q.addEventListener( 'keydown', function ( e ) { if ( 'Escape' === e.key ) { q.value = ''; search(); } } );
			q.form.addEventListener( 'submit', function ( e ) { e.preventDefault(); search(); q.blur(); } );
			found.querySelector( 'button' ).addEventListener( 'click', function () { q.value = ''; search(); q.focus(); } );
		}

		// "+": a bounce, the dish flies into "Your order", then ordering opens at that dish.
		root.addEventListener( 'click', function ( e ) {
			var a = e.target.closest && e.target.closest( '.wf3-add[data-dish]' ), closed = root.getAttribute( 'data-closed' );
			if ( ! a ) { return; }
			e.preventDefault();
			e.stopPropagation();
			bump( a, 'is-pop' );
			if ( closed ) {
				toast.textContent = closed;
				toast.classList.add( 'is-on' );
				clearTimeout( timer );
				timer = setTimeout( function () { toast.classList.remove( 'is-on' ); }, 2600 );
				return;
			}
			var open = function () { if ( window.bitevio ) { window.bitevio.open( { dish: a.getAttribute( 'data-dish' ) } ); } else { location.href = a.href; } };
			var img = a.closest( '.wf3-fc' ).querySelector( '.wf3-plt img' ), fab = root.querySelector( '[data-wf3-fab]' ), s = a.getBoundingClientRect(), z, f;
			if ( calm || ! img || ! fab || ! img.animate ) { return open(); }
			z = fab.getBoundingClientRect();
			z = z.top < innerHeight ? z : { left: innerWidth / 2 - 22, top: innerHeight - 70 };
			f = img.cloneNode();
			f.className = 'wf3-fly';
			f.style.left = s.left + 'px';
			f.style.top = s.top + 'px';
			d.body.appendChild( f );
			f.animate( [ { transform: 'none' }, { transform: 'translate(' + ( z.left - s.left ) / 2 + 'px,' + ( z.top - s.top - 160 ) + 'px) scale(1.2)', offset: 0.5 }, { transform: 'translate(' + ( z.left + 10 - s.left ) + 'px,' + ( z.top + 8 - s.top ) + 'px) scale(.3)', opacity: 0.6 } ], { duration: 750, easing: 'cubic-bezier(.5,0,.5,1)' } ).onfinish = function () {
				f.remove();
				bump( fab, 'is-bump' );
				open();
			};
		} );
	} );
}() );
