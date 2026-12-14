/**
 * SALU DXBTZ – Page Images screen (admin). Uses the WordPress media picker.
 */
( function () {
	'use strict';

	var MAX = 30;

	function cards() {
		return document.querySelectorAll( '.salu-pi-card' );
	}

	function refresh( card ) {
		var items = card.querySelectorAll( '.salu-pi-item' );
		var ids = [];
		var i;

		for ( i = 0; i < items.length; i++ ) {
			ids.push( items[ i ].getAttribute( 'data-id' ) );
		}

		card.querySelector( '.salu-pi-ids' ).value = ids.join( ',' );
		card.querySelector( '.salu-pi-count' ).textContent = ids.length === 1 ? '1 image' : ids.length + ' images';
		card.querySelector( '.salu-pi-empty' ).hidden = ids.length > 0;

		// Disable the arrows that cannot move further.
		for ( i = 0; i < items.length; i++ ) {
			var moves = items[ i ].querySelectorAll( '.salu-pi-move' );
			moves[ 0 ].disabled = i === 0;
			moves[ 1 ].disabled = i === items.length - 1;
		}
	}

	function addItem( card, attachment ) {
		var id = String( attachment.id );
		var list = card.querySelector( '.salu-pi-list' );
		var existing = card.querySelectorAll( '.salu-pi-item' );
		var i;

		for ( i = 0; i < existing.length; i++ ) {
			if ( existing[ i ].getAttribute( 'data-id' ) === id ) {
				return;
			}
		}
		if ( existing.length >= MAX ) {
			window.alert( 'This page can show up to ' + MAX + ' images.' );
			return;
		}

		var thumb = ( attachment.sizes && attachment.sizes.thumbnail ) ? attachment.sizes.thumbnail.url : attachment.url;

		var li = document.createElement( 'li' );
		li.className = 'salu-pi-item';
		li.setAttribute( 'data-id', id );
		li.innerHTML =
			'<img src="' + thumb + '" alt="" width="150" height="100" />' +
			'<div class="salu-pi-tools">' +
			'<button type="button" class="button-link salu-pi-move" data-dir="-1" aria-label="Move earlier">&larr;</button>' +
			'<button type="button" class="button-link salu-pi-move" data-dir="1" aria-label="Move later">&rarr;</button>' +
			'<button type="button" class="button-link salu-pi-remove">Remove</button>' +
			'</div>';
		list.appendChild( li );
	}

	function openPicker( card ) {
		var frame = wp.media( {
			title: 'Choose images for this page',
			button: { text: 'Add to page' },
			library: { type: 'image' },
			multiple: true
		} );

		frame.on( 'select', function () {
			frame.state().get( 'selection' ).each( function ( attachment ) {
				addItem( card, attachment.toJSON() );
			} );
			refresh( card );
		} );

		frame.open();
	}

	cards().forEach( function ( card ) {
		refresh( card );

		card.querySelector( '.salu-pi-upload' ).addEventListener( 'click', function () {
			openPicker( card );
		} );

		card.addEventListener( 'click', function ( event ) {
			var target = event.target;
			var item = target.closest( '.salu-pi-item' );
			if ( ! item ) {
				return;
			}

			if ( target.classList.contains( 'salu-pi-remove' ) ) {
				item.parentNode.removeChild( item );
				refresh( card );
			}

			if ( target.classList.contains( 'salu-pi-move' ) ) {
				var dir = parseInt( target.getAttribute( 'data-dir' ), 10 );
				var sibling = dir < 0 ? item.previousElementSibling : item.nextElementSibling;
				if ( sibling ) {
					if ( dir < 0 ) {
						item.parentNode.insertBefore( item, sibling );
					} else {
						item.parentNode.insertBefore( sibling, item );
					}
					refresh( card );
				}
			}
		} );
	} );
} )();
