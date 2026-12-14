/**
 * SALU DXBTZ – product Details panels (public site). No dependencies.
 *
 * Details button: opens the panel for that product, or closes it if already open.
 * OK button (inside the panel) or the Escape key: closes it and returns focus to Details.
 */
( function () {
	'use strict';

	function setOpen( toggle, panel, open ) {
		panel.classList.toggle( 'is-open', open );
		panel.setAttribute( 'aria-hidden', open ? 'false' : 'true' );
		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
	}

	function toggleFor( panel ) {
		return document.querySelector( '[aria-controls="' + panel.id + '"]' );
	}

	function close( panel, returnFocus ) {
		var toggle = toggleFor( panel );
		setOpen( toggle, panel, false );
		if ( returnFocus && toggle ) {
			toggle.focus( { preventScroll: true } );
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var toggle = event.target.closest( '.product-details-toggle' );
		if ( toggle ) {
			var panel = document.getElementById( toggle.getAttribute( 'aria-controls' ) );
			if ( panel ) {
				setOpen( toggle, panel, ! panel.classList.contains( 'is-open' ) );
			}
			return;
		}

		var ok = event.target.closest( '.product-details-ok' );
		if ( ok ) {
			var owner = ok.closest( '.product-details' );
			if ( owner ) {
				close( owner, true );
			}
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( event.key !== 'Escape' ) {
			return;
		}
		var open = document.querySelector( '.product-details.is-open' );
		if ( open ) {
			close( open, true );
		}
	} );
} )();
