/**
 * bitevio widgets (RUN MARKET W1-W4, plugin 2.7.0). Small and without libraries, loaded deferred only on pages with
 * the new widgets or with design choices. Everything that depends on the time is worked out here, in the visitor's
 * browser, so a cached page never shows a stale "Open now" or an ended deal:
 *  - Dish slider: the arrow buttons scroll one screen (right-to-left aware); swipe and keyboard scroll work anyway.
 *  - Deal of the day: the countdown ticks; when the deal ends the widget hides itself.
 *  - Open now badge: open or closed from the opening hours in the restaurant's time zone.
 *  - Dish search: filters the dishes as the guest types.
 *  - Category list: filters the Category products on the same page (else the link opens the menu there).
 *  - Floating cart: the real basket of the ordering window (count and total).
 *  - W3 click: "Open this dish in the main menu" / "Open the bitevio ordering page" / the order popup (as before).
 */
( function () {
	'use strict';
	var d = document, KEY = 'webfymt-basket';
	var all = function ( s, r ) { return [].slice.call( ( r || d ).querySelectorAll( s ) ); };
	var rtl = function ( el ) { return getComputedStyle( el ).direction === 'rtl'; };
	var fill = function ( text, values ) { var i = 0; return String( text ).replace( /%(\d\$)?s/g, function ( m, n ) { return values[ n ? parseInt( n, 10 ) - 1 : i++ ]; } ); };

	// W2: the button text chosen for the widget.
	all( '[data-wf-button]' ).forEach( function ( w ) {
		all( '[data-wf-label]', w ).forEach( function ( b ) { b.textContent = w.getAttribute( 'data-wf-button' ); } );
	} );

	// Dish slider.
	all( '.wf-slider' ).forEach( function ( s ) {
		var track = s.querySelector( '[data-wf-track]' );
		var go = function ( dir ) { track.scrollBy( { left: dir * track.clientWidth * 0.85 * ( rtl( track ) ? -1 : 1 ), behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } ); };
		s.querySelector( '[data-wf-prev]' ).addEventListener( 'click', function () { go( -1 ); } );
		s.querySelector( '[data-wf-next]' ).addEventListener( 'click', function () { go( 1 ); } );
	} );

	// Deal of the day: countdown, then gone.
	var deals = all( '[data-wf-countdown]' );
	function tick() {
		deals.forEach( function ( c ) {
			var left = Math.floor( ( Date.parse( c.getAttribute( 'data-wf-countdown' ) ) - Date.now() ) / 1000 );
			var box = c.closest( '.webfymt-design' ) || c.closest( '.wf-deal' );
			if ( left <= 0 ) { box.hidden = true; return; }
			var h = Math.floor( left / 3600 ), m = Math.floor( left % 3600 / 60 ), sec = left % 60;
			c.querySelector( 'span' ).textContent = fill( c.getAttribute( 'data-wf-text' ), [ h + ':' + ( m < 10 ? '0' : '' ) + m + ':' + ( sec < 10 ? '0' : '' ) + sec ] );
		} );
	}
	if ( deals.length ) { tick(); setInterval( tick, 1000 ); }

	// Open now badge.
	function local( tz ) {
		var p = {};
		new Intl.DateTimeFormat( 'en-GB', { timeZone: tz, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', weekday: 'short', hourCycle: 'h23' } ).formatToParts( new Date() ).forEach( function ( x ) { p[ x.type ] = x.value; } );
		return { ymd: p.year + '-' + p.month + '-' + p.day, min: parseInt( p.hour, 10 ) * 60 + parseInt( p.minute, 10 ), wd: [ 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ].indexOf( p.weekday ) };
	}
	var mins = function ( t ) { return parseInt( t.slice( 0, 2 ), 10 ) * 60 + parseInt( t.slice( 3, 5 ), 10 ); };
	function clockText( t, h12, lang ) {
		var dt = new Date( Date.UTC( 2026, 0, 5, parseInt( t.slice( 0, 2 ), 10 ), parseInt( t.slice( 3, 5 ), 10 ) ) );
		return new Intl.DateTimeFormat( lang || undefined, { hour: 'numeric', minute: '2-digit', hour12: h12, timeZone: 'UTC' } ).format( dt );
	}
	function status( h, words, lang ) {
		var now = local( h.tz ), closed = function ( ymd ) { return h.closed.some( function ( c ) { return ymd >= c[ 0 ] && ymd <= c[ 1 ]; } ); };
		var h12 = h.clock === '12h';
		// Open now? (a range may end after midnight: then it is open on the next day's early hours too).
		for ( var back = 0; back <= 1; back++ ) {
			var wd = ( now.wd - back + 7 ) % 7, ranges = h.week[ wd ] || [], ymd = new Date( Date.parse( now.ymd ) - back * 864e5 ).toISOString().slice( 0, 10 );
			if ( closed( ymd ) ) { continue; }
			for ( var i = 0; i < ranges.length; i++ ) {
				var o = mins( ranges[ i ][ 0 ] ), c = mins( ranges[ i ][ 1 ] ), m = now.min + back * 1440;
				if ( o === 0 && c === 0 ) { if ( ! back ) { return { open: true, text: words.open24 }; } continue; }
				var end = c <= o ? c + 1440 : c;
				if ( m >= o && m < end ) { return { open: true, text: fill( words.open, [ clockText( ranges[ i ][ 1 ], h12, lang ) ] ) }; }
			}
		}
		// Next opening in the coming week.
		for ( var ahead = 0; ahead < 8; ahead++ ) {
			var day = ( now.wd + ahead ) % 7, ymd2 = new Date( Date.parse( now.ymd ) + ahead * 864e5 ).toISOString().slice( 0, 10 ), list = ( h.week[ day ] || [] ).slice().sort();
			if ( closed( ymd2 ) ) { continue; }
			for ( var j = 0; j < list.length; j++ ) {
				if ( ahead || mins( list[ j ][ 0 ] ) > now.min ) {
					var at = clockText( list[ j ][ 0 ], h12, lang );
					if ( ! ahead ) { return { open: false, text: fill( words.today, [ at ] ) }; }
					var name = new Intl.DateTimeFormat( lang || undefined, { weekday: 'long', timeZone: 'UTC' } ).format( new Date( Date.parse( ymd2 + 'T12:00:00Z' ) ) );
					return { open: false, text: fill( words.later, [ name, at ] ) };
				}
			}
		}
		return { open: false, text: words.closed };
	}
	function badges() {
		all( '[data-wf-hours]' ).forEach( function ( b ) {
			try {
				var s = status( JSON.parse( b.getAttribute( 'data-wf-hours' ) ), JSON.parse( b.getAttribute( 'data-wf-words' ) ), b.getAttribute( 'lang' ) );
				b.classList.toggle( 'is-open', s.open );
				b.classList.toggle( 'is-closed', ! s.open );
				b.querySelector( '[data-wf-status]' ).textContent = s.text;
			} catch { /* keep the server's text */ }
		} );
	}
	badges();
	setInterval( badges, 60000 );

	// Dish search.
	all( '.wf-search' ).forEach( function ( s ) {
		var q = s.querySelector( '[data-wf-q]' ), list = s.querySelector( '[data-wf-results]' ), none = s.querySelector( '[data-wf-none]' );
		q.addEventListener( 'input', function () {
			var words = q.value.trim().toLowerCase().split( /\s+/ ).filter( Boolean ), n = 0;
			all( '.wf-card', list ).forEach( function ( c ) {
				var hit = words.length > 0 && words.every( function ( w ) { return c.getAttribute( 'data-name' ).indexOf( w ) >= 0; } );
				c.hidden = ! hit || n >= 12;
				if ( hit ) { n++; }
			} );
			list.hidden = ! n;
			none.hidden = ! words.length || n > 0;
			none.textContent = n ? '' : fill( none.getAttribute( 'data-wf-none' ), [ q.value.trim() ] );
		} );
		q.addEventListener( 'keydown', function ( e ) { if ( 'Escape' === e.key ) { q.value = ''; q.dispatchEvent( new Event( 'input' ) ); } } );
	} );

	// Category list: filter the Category products on this page, if there is one.
	d.addEventListener( 'click', function ( e ) {
		var a = e.target.closest && e.target.closest( '[data-wf-cat]' );
		var grids = all( '.wf-products [data-wf-products]' );
		if ( ! a || ! grids.length ) { return; }
		e.preventDefault();
		var cat = a.getAttribute( 'data-wf-cat' );
		all( '[data-wf-cat]', a.closest( 'ul' ) ).forEach( function ( x ) { x.classList.toggle( 'is-on', x === a ); x.setAttribute( 'aria-current', x === a ? 'true' : 'false' ); } );
		grids.forEach( function ( g ) { all( '.wf-card', g ).forEach( function ( c ) { c.hidden = !! cat && c.getAttribute( 'data-cat' ) !== cat; } ); } );
	} );

	// Floating cart.
	function cart( b ) {
		var n = b && b.count > 0 ? b.count : 0;
		all( '[data-wf-cart]' ).forEach( function ( w ) {
			w.classList.toggle( 'is-empty', ! n && ! w.classList.contains( 'wf-keep' ) );
			w.querySelector( '[data-wf-count]' ).textContent = n;
			var t = w.querySelector( '[data-wf-total]' );
			t.textContent = t.getAttribute( 'data-label' ) + ( n && b.total ? ' · ' + b.total : '' );
		} );
	}
	try { cart( JSON.parse( sessionStorage.getItem( KEY ) || 'null' ) ); } catch { /* private window */ }
	d.addEventListener( 'bitevio:basket', function ( e ) {
		var b = e.detail || {};
		try { sessionStorage.setItem( KEY, JSON.stringify( { count: b.count, total: b.total } ) ); } catch { /* not kept */ }
		cart( b );
	} );
	d.addEventListener( 'webfymt:order-placed', function () { try { sessionStorage.removeItem( KEY ); } catch { /* not kept */ } cart( null ); } );

	// W3: what a click on a dish does (before the order script, which listens later).
	d.addEventListener( 'click', function ( e ) {
		var a = e.target.closest && e.target.closest( 'a[data-dish]' ), w = a && a.closest( '[data-wf-click]' );
		if ( ! w ) { return; }
		var how = w.getAttribute( 'data-wf-click' ), menu = w.getAttribute( 'data-wf-menu' );
		if ( 'page' === how ) {
			e.preventDefault(); e.stopImmediatePropagation();
			location.href = a.href;
		} else if ( 'menu' === how && menu ) {
			e.preventDefault(); e.stopImmediatePropagation();
			var cat = ( a.closest( '[data-cat]' ) || a ).getAttribute( 'data-cat' );
			location.href = menu + ( menu.indexOf( '?' ) < 0 ? '?' : '&' ) + 'wf_dish=' + encodeURIComponent( a.getAttribute( 'data-dish' ) ) + ( cat ? '#' + encodeURIComponent( cat ) : '' );
		}
	}, true );

	// On the menu page: open the dish that was clicked elsewhere (scrolled into view and highlighted for a moment).
	var want = new URLSearchParams( location.search ).get( 'wf_dish' );
	if ( want && /^[A-Za-z0-9-]{1,64}$/.test( want ) ) {
		addEventListener( 'load', function () {
			var hit = d.querySelector( '[data-dish="' + want + '"]' ), card = hit && ( hit.closest( '.wf3-fc, .webfymt-dish, .wf-card, li' ) || hit );
			if ( ! card ) { return; }
			card.scrollIntoView( { block: 'center', behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
			card.classList.add( 'wf-highlight' );
			setTimeout( function () { card.classList.remove( 'wf-highlight' ); }, 2600 );
		} );
	}
}() );
