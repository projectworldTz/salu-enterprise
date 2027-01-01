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
		{ selector: '.review-card', mode: 'up' },
		{ selector: '.views-grid > *', mode: 'up' },
		{ selector: '.product-feature', mode: 'up' },
		{ selector: '.value-card', mode: 'up' },
		{ selector: '.steps > *', mode: 'up' },
		{ selector: '.cta-inner', mode: 'up' }
	];

	var items = [];
	var perParent = new Map();

	targets.forEach( function ( target ) {
		document.querySelectorAll( target.selector ).forEach( function ( el ) {
			if ( el.hasAttribute( 'data-reveal' ) ) {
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
	// ---------- Company figures: count up once, when they come into view ----------
	function countUp( el ) {
		var end = parseFloat( el.getAttribute( 'data-count-to' ) );
		var decimals = parseInt( el.getAttribute( 'data-count-decimals' ) || '0', 10 );
		if ( ! end ) {
			return;
		}
		var start = null;
		var duration = 1400;
		el.textContent = ( 0 ).toFixed( decimals );
		var step = function ( timestamp ) {
			if ( start === null ) {
				start = timestamp;
			}
			var progress = Math.min( ( timestamp - start ) / duration, 1 );
			var eased = 1 - Math.pow( 1 - progress, 3 );
			el.textContent = ( end * eased ).toFixed( decimals );
			if ( progress < 1 ) {
				window.requestAnimationFrame( step );
			}
		};
		window.requestAnimationFrame( step );
	}

	var counters = document.querySelectorAll( '[data-count-to]' );
	if ( counters.length && ! reduceMotion && 'IntersectionObserver' in window ) {
		var countObserver = new IntersectionObserver( function ( entries, obs ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					obs.unobserve( entry.target );
					countUp( entry.target );
				}
			} );
		}, { threshold: 0.4 } );
		counters.forEach( function ( el ) {
			countObserver.observe( el );
		} );
	}

	// ---------- Rating bars: grow from zero when the summary comes into view ----------
	var bars = document.querySelectorAll( '[data-bars]' );
	if ( bars.length && ! reduceMotion && 'IntersectionObserver' in window ) {
		var barObserver = new IntersectionObserver( function ( entries, obs ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					entry.target.classList.add( 'is-in' );
					obs.unobserve( entry.target );
				}
			} );
		}, { threshold: 0.3 } );
		bars.forEach( function ( el ) {
			barObserver.observe( el.closest( '.reviews-summary' ) || el );
		} );
	}

	// ---------- Parallax: hero photos drift slower than the page (transform only) ----------
	var parallaxLayers = Array.prototype.slice.call( document.querySelectorAll( '[data-parallax]' ) );
	if ( parallaxLayers.length && ! reduceMotion && window.innerWidth >= 700 ) {
		var ticking = false;
		var updateParallax = function () {
			ticking = false;
			parallaxLayers.forEach( function ( layer ) {
				var banner = layer.parentElement;
				var rect = banner.getBoundingClientRect();
				if ( rect.bottom < 0 || rect.top > window.innerHeight ) {
					return; // Off screen: skip the work.
				}
				var speed = parseFloat( layer.getAttribute( 'data-parallax' ) ) || 0.2;
				var limit = rect.height * 0.15; // The layer is taller than the banner, so it never shows an edge.
				var shift = Math.max( -limit, Math.min( limit, -rect.top * speed ) );
				layer.style.transform = 'translate3d(0,' + shift.toFixed( 1 ) + 'px,0)';
			} );
		};
		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( updateParallax );
			}
		}, { passive: true } );
		updateParallax();
	}

	// ---------- 3D tilt on product cards (mouse only, never on touch screens) ----------
	var canTilt = window.matchMedia && window.matchMedia( '(hover: hover) and (pointer: fine)' ).matches && ! reduceMotion;
	if ( canTilt ) {
		document.querySelectorAll( '[data-tilt]' ).forEach( function ( card ) {
			var frame = null;
			card.addEventListener( 'pointermove', function ( event ) {
				if ( frame ) {
					return;
				}
				frame = window.requestAnimationFrame( function () {
					frame = null;
					var rect = card.getBoundingClientRect();
					var px = ( event.clientX - rect.left ) / rect.width - 0.5;
					var py = ( event.clientY - rect.top ) / rect.height - 0.5;
					card.style.transform = 'perspective(900px) rotateX(' + ( -py * 5 ).toFixed( 2 ) + 'deg) rotateY(' + ( px * 6 ).toFixed( 2 ) + 'deg) translateY(-4px)';
				} );
			} );
			card.addEventListener( 'pointerleave', function () {
				card.style.transform = '';
			} );
		} );
	}

	// ---------- Product search on the service pages (no page reload) ----------
	var searchTools = document.querySelector( '[data-product-search]' );
	var productGrid = document.getElementById( 'product-grid' );

	if ( searchTools && productGrid ) {
		var searchInput = searchTools.querySelector( '.product-search-input' );
		var clearButton = searchTools.querySelector( '.product-clear' );
		var countLabel = searchTools.querySelector( '.product-count' );
		var emptyNote = document.querySelector( '.product-empty' );
		var cards = Array.prototype.slice.call( productGrid.querySelectorAll( '.product-card' ) );
		var haystacks = cards.map( function ( card ) {
			return card.textContent.replace( /\s+/g, ' ' ).toLowerCase();
		} );

		var applySearch = function () {
			var query = searchInput.value.trim().toLowerCase();
			var shown = 0;
			cards.forEach( function ( card, index ) {
				var match = '' === query || haystacks[ index ].indexOf( query ) !== -1;
				card.hidden = ! match;
				if ( match ) {
					shown++;
				}
			} );
			countLabel.textContent = '' === query
				? cards.length + ' products'
				: shown + ' of ' + cards.length + ' products';
			clearButton.hidden = '' === query;
			if ( emptyNote ) {
				emptyNote.hidden = shown !== 0;
			}
		};

		searchInput.addEventListener( 'input', applySearch );
		clearButton.addEventListener( 'click', function () {
			searchInput.value = '';
			applySearch();
			searchInput.focus();
		} );
		searchInput.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && searchInput.value ) {
				event.preventDefault();
				searchInput.value = '';
				applySearch();
			}
		} );
		applySearch();
	}

}() );
