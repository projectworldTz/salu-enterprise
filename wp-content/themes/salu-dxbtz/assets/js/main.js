/**
 * SALU DXBTZ – small progressive enhancements (no dependencies).
 */
( function () {
	'use strict';

	// Mobile navigation toggle.
	var toggle = document.querySelector( '.nav-toggle' );
	var nav = document.getElementById( 'primary-nav' );

	if ( toggle && nav ) {
		toggle.addEventListener( 'click', function () {
			var isOpen = nav.classList.toggle( 'is-open' );
			toggle.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
		} );
	}

	// Language menu: opens from the globe button, closes on outside click, Escape or a choice.
	var langMenu = document.querySelector( '[data-lang-menu]' );

	if ( langMenu ) {
		var langToggle = langMenu.querySelector( '.lang-menu__toggle' );
		var setLangOpen = function ( open ) {
			langMenu.classList.toggle( 'is-open', open );
			if ( langToggle ) {
				langToggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			}
		};

		langMenu.classList.add( 'is-ready' );

		if ( langToggle ) {
			langToggle.addEventListener( 'click', function ( event ) {
				event.stopPropagation();
				setLangOpen( ! langMenu.classList.contains( 'is-open' ) );
			} );
		}

		document.addEventListener( 'click', function ( event ) {
			if ( ! langMenu.contains( event.target ) ) {
				setLangOpen( false );
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && langMenu.classList.contains( 'is-open' ) ) {
				setLangOpen( false );
				if ( langToggle ) {
					langToggle.focus();
				}
			}
		} );
	}

	// Header shadow once the page scrolls.
	var header = document.getElementById( 'site-header' );

	if ( header ) {
		var onScroll = function () {
			header.classList.toggle( 'is-scrolled', window.scrollY > 8 );
		};
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		onScroll();
	}

	// Reject oversized images before upload.
	var fileInput = document.querySelector( 'input[type="file"][data-max-bytes]' );

	if ( fileInput ) {
		fileInput.addEventListener( 'change', function () {
			var file = this.files && this.files[ 0 ];
			var max = parseInt( this.getAttribute( 'data-max-bytes' ), 10 );

			if ( file && file.size > max ) {
				this.value = '';
				this.setCustomValidity( ( window.saluI18n && window.saluI18n.fileTooLarge ) || 'File is larger than the allowed size.' );
				this.reportValidity();
			} else {
				this.setCustomValidity( '' );
			}
		} );
	}

	// Prevent double submission of the quotation form.
	var form = document.querySelector( '.quote-form' );

	if ( form ) {
		form.addEventListener( 'submit', function () {
			var button = form.querySelector( 'button[type="submit"]' );
			if ( button ) {
				button.disabled = true;
				button.classList.add( 'is-loading' );
				button.setAttribute( 'aria-busy', 'true' );
				button.textContent = 'Sending…';
			}
		} );
	}
}() );
