/**
 * SALU DXBTZ – public site motion and navigation behaviour. No dependencies.
 *
 * - Scroll reveal: marks key sections and cards, and animates each one once when it enters view.
 * - Mobile navigation: closes after a link is chosen, on Escape, and when the screen becomes wide.
 *
 * Without IntersectionObserver or with reduced-motion preferences, nothing is hidden.
 */
( function () {
	'use strict';

	var root = document.documentElement;
	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	// ---------- Mobile navigation ----------
	var toggle = document.querySelector( '.nav-toggle' );
	var nav = document.getElementById( 'primary-nav' );

	function setNavOpen( open ) {
		if ( ! nav || ! toggle ) {
			return;
		}
		nav.classList.toggle( 'is-open', open );
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	}

	if ( nav && toggle ) {
		nav.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( 'a' ) ) {
				setNavOpen( false );
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && nav.classList.contains( 'is-open' ) ) {
				setNavOpen( false );
				toggle.focus();
			}
		} );

		if ( window.matchMedia ) {
			var wide = window.matchMedia( '(min-width: 1200px)' );
			var closeWhenWide = function ( event ) {
				if ( event.matches ) {
					setNavOpen( false );
				}
			};
			if ( wide.addEventListener ) {
				wide.addEventListener( 'change', closeWhenWide );
			}
		}
	}

	// ---------- Scroll reveal ----------
	var targets = [
		{ selector: '.section-head', mode: 'up' },
		{ selector: '.split-text', mode: 'left' },
		{ selector: '.split-media', mode: 'right' },
		{ selector: '.card', mode: 'up' },
		{ selector: '.photo-card', mode: 'up' },
		{ selector: '.product-card', mode: 'up' },
		{ selector: '.value-card', mode: 'up' },
		{ selector: '.steps > *', mode: 'up' },
		{ selector: '.cta-inner', mode: 'up' }
	];

	var items = [];
	var perParent = new Map();

	targets.forEach( function ( target ) {
		document.querySelectorAll( target.selector ).forEach( function ( el ) {
			if ( el.closest( '.product-details' ) || el.hasAttribute( 'data-reveal' ) ) {
				return;
			}
			el.setAttribute( 'data-reveal', target.mode );

			// Stagger siblings that enter together, capped so long lists stay quick.
			var parent = el.parentElement;
			var index = perParent.get( parent ) || 0;
			perParent.set( parent, index + 1 );
			el.style.setProperty( '--reveal-delay', Math.min( index * 90, 360 ) + 'ms' );

			items.push( el );
		} );
	} );

	if ( ! reduceMotion && 'IntersectionObserver' in window && items.length ) {
		root.classList.add( 'js-reveal' );

		var observer = new IntersectionObserver( function ( entries, obs ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					entry.target.classList.add( 'is-visible' );
					obs.unobserve( entry.target );
				}
			} );
		}, { rootMargin: '0px 0px -10% 0px', threshold: 0.12 } );

		items.forEach( function ( el ) {
			observer.observe( el );
		} );
	}
}() );
