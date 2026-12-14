/**
 * SALU DXBTZ – Page Images screen (admin). Uses the WordPress media picker.
 *
 * Each section is a form. Photos are rows; every field is marked with data-field and
 * receives its real name (items[n][field]) just before the form is submitted.
 */
( function () {
	'use strict';

	function esc( value ) {
		var div = document.createElement( 'div' );
		div.textContent = value;
		return div.innerHTML.replace( /"/g, '&quot;' );
	}

	function rowsOf( card ) {
		return card.querySelectorAll( '.salu-pi-item' );
	}

	function refresh( card ) {
		var rows = rowsOf( card );
		var max = parseInt( card.getAttribute( 'data-max' ), 10 ) || 1;
		var count = card.querySelector( '.salu-pi-count' );
		var empty = card.querySelector( '.salu-pi-empty' );
		var upload = card.querySelector( '.salu-pi-upload' );
		var i;

		count.textContent = rows.length + ' / ' + max;
		empty.hidden = rows.length > 0;
		upload.disabled = rows.length >= max;

		for ( i = 0; i < rows.length; i++ ) {
			var moves = rows[ i ].querySelectorAll( '.salu-pi-move' );
			moves[ 0 ].disabled = i === 0;
			moves[ 1 ].disabled = i === rows.length - 1;
		}
	}

	function addPhoto( card, attachment ) {
		var id = String( attachment.id );
		var rows = rowsOf( card );
		var max = parseInt( card.getAttribute( 'data-max' ), 10 ) || 1;
		var i;

		for ( i = 0; i < rows.length; i++ ) {
			if ( rows[ i ].getAttribute( 'data-id' ) === id ) {
				return;
			}
		}
		if ( rows.length >= max ) {
			window.alert( 'This section holds up to ' + max + ' photo' + ( max === 1 ? '' : 's' ) + '.' );
			return;
		}

		var thumb = ( attachment.sizes && attachment.sizes.thumbnail ) ? attachment.sizes.thumbnail.url : attachment.url;
		var li = document.createElement( 'li' );
		li.className = 'salu-pi-item';
		li.setAttribute( 'data-id', id );
		li.innerHTML =
			'<img src="' + esc( thumb ) + '" alt="" width="150" height="100" />' +
			'<div class="salu-pi-fields">' +
			'<input type="hidden" data-field="id" value="' + esc( id ) + '" />' +
			'<label>Title<input type="text" data-field="title" maxlength="120" value="" /></label>' +
			'<label>Description<textarea data-field="text" rows="3" maxlength="400"></textarea></label>' +
			'<label>Button text (optional)<input type="text" data-field="button" maxlength="40" value="" /></label>' +
			'<label>Button link (optional, leave empty for the quotation page)<input type="text" data-field="link" maxlength="255" value="" /></label>' +
			'</div>' +
			'<div class="salu-pi-tools">' +
			'<button type="button" class="button-link salu-pi-move" data-dir="-1">Move up</button>' +
			'<button type="button" class="button-link salu-pi-move" data-dir="1">Move down</button>' +
			'<button type="button" class="button-link salu-pi-remove">Remove</button>' +
			'</div>';
		card.querySelector( '.salu-pi-list' ).appendChild( li );
	}

	function openPicker( card ) {
		var max = parseInt( card.getAttribute( 'data-max' ), 10 ) || 1;
		var frame = wp.media( {
			title: 'Choose photos',
			button: { text: 'Use these photos' },
			library: { type: 'image' },
			multiple: max > 1
		} );

		frame.on( 'select', function () {
			frame.state().get( 'selection' ).each( function ( attachment ) {
				addPhoto( card, attachment.toJSON() );
			} );
			refresh( card );
		} );

		frame.open();
	}

	document.querySelectorAll( '.salu-pi-card' ).forEach( function ( card ) {
		refresh( card );

		card.querySelector( '.salu-pi-upload' ).addEventListener( 'click', function () {
			openPicker( card );
		} );

		card.addEventListener( 'click', function ( event ) {
			var target = event.target;
			var item = target.closest( '.salu-pi-item' );
			if ( ! item || ! target.classList.contains( 'button-link' ) ) {
				return;
			}

			if ( target.classList.contains( 'salu-pi-remove' ) ) {
				item.parentNode.removeChild( item );
				refresh( card );
				return;
			}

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
		} );

		card.addEventListener( 'submit', function () {
			rowsOf( card ).forEach( function ( row, index ) {
				row.querySelectorAll( '[data-field]' ).forEach( function ( field ) {
					field.name = 'items[' + index + '][' + field.getAttribute( 'data-field' ) + ']';
				} );
			} );
		} );
	} );
} )();
