/**
 * SALU DXBTZ management console – small enhancements (no dependencies).
 *
 * - Asks for confirmation before destructive actions (forms with data-confirm).
 * - Shows a busy state on forms while they save, so they are not sent twice.
 * - Live character count for the SEO description.
 */
( function () {
	'use strict';

	document.querySelectorAll( 'form[data-confirm]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			if ( ! window.confirm( form.getAttribute( 'data-confirm' ) ) ) {
				event.preventDefault();
			}
		} );
	} );

	document.querySelectorAll( '.sc-form' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			if ( event.defaultPrevented ) {
				return;
			}
			form.classList.add( 'is-busy' );
		} );
	} );

	// Phone and tablet: the sidebar menu opens and closes from the Menu button.
	var menuButton = document.querySelector( '.sc-menu-toggle' );
	var sidebar = document.querySelector( '.sc-sidebar' );
	if ( menuButton && sidebar ) {
		menuButton.addEventListener( 'click', function () {
			var open = sidebar.classList.toggle( 'is-open' );
			menuButton.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );
	}

	var seo = document.getElementById( 'sc-seo-desc' );
	var count = document.getElementById( 'sc-seo-count' );

	if ( seo && count ) {
		var update = function () {
			count.textContent = String( seo.value.length );
		};
		seo.addEventListener( 'input', update );
		update();
	}
}() );
