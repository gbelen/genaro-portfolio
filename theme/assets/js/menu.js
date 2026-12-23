/**
 * Phone menu: opens and closes the panel and keeps the keyboard inside it.
 */
( () => {
	const header = document.querySelector( '.genaro-header' );
	const toggle = header?.querySelector( '.genaro-toggle' );
	const menu = header?.querySelector( '.genaro-menu' );
	if ( ! toggle || ! menu ) {
		return;
	}

	const rest = document.querySelectorAll(
		'.genaro-logo, main, .genaro-footer'
	);
	const isOpen = () => header.classList.contains( 'is-open' );

	function setOpen( open ) {
		header.classList.toggle( 'is-open', open );
		toggle.setAttribute( 'aria-expanded', String( open ) );
		rest.forEach( ( el ) => ( el.inert = open ) );
	}

	toggle.addEventListener( 'click', () => setOpen( ! isOpen() ) );
	menu.addEventListener( 'click', ( event ) => {
		if ( event.target.closest( 'a' ) ) {
			setOpen( false );
		}
	} );
	document.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Escape' && isOpen() ) {
			setOpen( false );
			toggle.focus();
		}
	} );
	window
		.matchMedia( '(min-width: 1024px)' )
		.addEventListener( 'change', () => setOpen( false ) );

	// Shadow under the bar once the page moves.
	const onScroll = () =>
		header.classList.toggle( 'is-scrolled', window.scrollY > 8 );
	window.addEventListener( 'scroll', onScroll, { passive: true } );
	onScroll();
} )();
