/**
 * Google Analytics 4, only for visitors who accept its cookies.
 *
 * Until then nothing is requested from Google. The answer is kept in the browser for a year.
 */
( function () {
	const id = window.genaroAnalyticsId;
	const key = 'genaro-cookies';
	const notice = document.getElementById( 'genaro-cookies' );
	const settings = document.querySelector( '.genaro-cookies-open' );
	let started = false;

	window.dataLayer = window.dataLayer || [];
	function gtag() {
		window.dataLayer.push( arguments ); // Google reads the arguments object, not an array.
	}

	function read() {
		try {
			const saved = JSON.parse( window.localStorage.getItem( key ) );
			const year = 365 * 24 * 60 * 60 * 1000;
			return saved && Date.now() - saved.date < year ? saved.answer : '';
		} catch {
			return '';
		}
	}

	function save( answer ) {
		try {
			window.localStorage.setItem(
				key,
				JSON.stringify( { answer, date: Date.now() } )
			);
		} catch {} // Private windows may block it: the notice will ask again.
	}

	function start() {
		window[ 'ga-disable-' + id ] = false;
		if ( started ) {
			return;
		}
		started = true;

		gtag( 'consent', 'default', {
			ad_storage: 'denied',
			ad_user_data: 'denied',
			ad_personalization: 'denied',
			analytics_storage: 'granted',
		} );
		gtag( 'js', new Date() );
		gtag( 'config', id );

		const script = document.createElement( 'script' );
		script.async = true;
		script.src = 'https://www.googletagmanager.com/gtag/js?id=' + id;
		document.head.append( script );
	}

	function stop() {
		window[ 'ga-disable-' + id ] = true;

		// Google saves its cookies for the whole domain, so each level is tried.
		const parts = window.location.hostname.split( '.' );
		for ( const cookie of document.cookie.split( '; ' ) ) {
			const name = cookie.split( '=' )[ 0 ];
			if ( ! name.startsWith( '_ga' ) ) {
				continue;
			}
			const expired = name + '=; path=/; max-age=0';
			document.cookie = expired;
			for ( let i = 0; i < parts.length - 1; i++ ) {
				document.cookie =
					expired + '; domain=.' + parts.slice( i ).join( '.' );
			}
		}
	}

	// Once the page has finished loading, so Google does not slow it down.
	if ( read() === 'yes' ) {
		if ( document.readyState === 'complete' ) {
			start();
		} else {
			window.addEventListener( 'load', start );
		}
	} else if ( read() !== 'no' ) {
		notice.hidden = false;
	}

	let openedByHand = false;
	settings?.addEventListener( 'click', () => {
		openedByHand = true;
		notice.hidden = false;
		notice.querySelector( 'button' ).focus();
	} );

	notice.addEventListener( 'click', ( event ) => {
		const answer = event.target.closest( 'button' )?.value;
		if ( ! answer ) {
			return;
		}
		save( answer );
		notice.hidden = true;
		if ( openedByHand ) {
			settings.focus();
			openedByHand = false;
		}
		if ( answer === 'yes' ) {
			start();
		} else {
			stop();
		}
	} );

	// GA4 already counts visits and outside links. These two are the ones that matter here.
	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( 'a[href]' );
		if ( ! link || ! started ) {
			return;
		}
		if ( link.protocol === 'mailto:' ) {
			gtag( 'event', 'contact_email' );
		} else if (
			link.host === window.location.host &&
			/^\/cv\/?$/.test( link.pathname )
		) {
			gtag( 'event', 'cv_open' );
		}
	} );
} )();
