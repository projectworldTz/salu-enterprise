/**
 * SALU DXBTZ – Page Images screen (admin). Uses the WordPress media picker.
 *
 * Each section is a form. Photos are rows. Every field is marked with data-field and
 * receives its real name (items[n][field]) just before the form is submitted.
 */
( function () {
	'use strict';

	// Messages in the console language (saluI18n from PHP); English when missing.
	function T() {
		var s = window.saluI18n || {};
		return {
			photoLimitOne: s.photoLimitOne || 'This section holds up to %d photo.',
			photoLimitMany: s.photoLimitMany || 'This section holds up to %d photos.',
			replacePhoto: s.replacePhoto || 'Replace this photo',
			choosePhotos: s.choosePhotos || 'Choose photos',
			useThisPhoto: s.useThisPhoto || 'Use this photo',
			useThesePhotos: s.useThesePhotos || 'Use these photos',
			photoDuplicate: s.photoDuplicate || 'That photo is already in this section.'
		};
	}

	function esc( value ) {
		var div = document.createElement( 'div' );
		div.textContent = value;
		return div.innerHTML.replace( /"/g, '&quot;' );
	}

	function rowsOf( card ) {
		return card.querySelectorAll( '.salu-pi-item' );
	}

	function maxOf( card ) {
		return parseInt( card.getAttribute( 'data-max' ), 10 ) || 1;
	}

	function hasId( card, id, except ) {
		var rows = rowsOf( card );
		for ( var i = 0; i < rows.length; i++ ) {
			if ( rows[ i ] !== except && rows[ i ].getAttribute( 'data-id' ) === id ) {
				return true;
			}
		}
		return false;
	}

	function refresh( card ) {
		var rows = rowsOf( card );
		var max = maxOf( card );
		var i;

		card.querySelector( '.salu-pi-count' ).textContent = rows.length + ' / ' + max;
		card.querySelector( '.salu-pi-empty' ).hidden = rows.length > 0;

		var upload = card.querySelector( '.salu-pi-upload' );
		upload.disabled = rows.length >= max;

		for ( i = 0; i < rows.length; i++ ) {
			var moves = rows[ i ].querySelectorAll( '.salu-pi-move' );
			moves[ 0 ].disabled = i === 0;
			moves[ 1 ].disabled = i === rows.length - 1;

			var feature = rows[ i ].querySelector( '.salu-pi-feature' );
			if ( feature ) {
				feature.disabled = i === 0;
			}
		}
	}

	function thumbOf( attachment ) {
		return ( attachment.sizes && attachment.sizes.thumbnail ) ? attachment.sizes.thumbnail.url : attachment.url;
	}

	function setRowImage( row, attachment ) {
		var id = String( attachment.id );
		row.setAttribute( 'data-id', id );
		row.querySelector( 'img' ).src = thumbOf( attachment );
		row.querySelector( '[data-field="id"]' ).value = id;

		// Suggest alt text from the Media Library only when the admin has not written one yet.
		var alt = row.querySelector( '[data-field="alt"]' );
		if ( alt && '' === alt.value && attachment.alt ) {
			alt.value = attachment.alt;
		}
	}

	function addPhoto( card, attachment ) {
		var id = String( attachment.id );
		if ( hasId( card, id, null ) ) {
			return;
		}
		if ( rowsOf( card ).length >= maxOf( card ) ) {
			window.alert( ( maxOf( card ) === 1 ? T().photoLimitOne : T().photoLimitMany ).replace( '%d', maxOf( card ) ) );
			return;
		}

		var li = document.createElement( 'li' );
		li.className = 'salu-pi-item';
		li.innerHTML =
			'<img src="" alt="" width="150" height="100" />' +
			'<div class="salu-pi-fields">' +
			'<input type="hidden" data-field="id" value="" />' +
			'<label>Title<input type="text" data-field="title" maxlength="120" value="" /></label>' +
			'<label>Description<textarea data-field="text" rows="3" maxlength="400"></textarea></label>' +
			( card.getAttribute( 'data-featurable' ) === '1' ? '<label>Detailed description (shown when a visitor clicks Details)<textarea data-field="details" rows="6" maxlength="3000"></textarea></label>' : '' ) +
			'<label>Alt text (describes the photo for screen readers and search engines)<input type="text" data-field="alt" maxlength="150" value="" /></label>' +
			'<label>Button text (optional)<input type="text" data-field="button" maxlength="40" value="" /></label>' +
			'<label>Button link (optional, leave empty for the quotation page)<input type="text" data-field="link" maxlength="255" value="" /></label>' +
			'</div>' +
			'<div class="salu-pi-tools">' +
			( card.getAttribute( 'data-featurable' ) === '1' ? '<button type="button" class="button-link salu-pi-feature">Make featured</button>' : '' ) +
			'<button type="button" class="button-link salu-pi-replace">Replace photo</button>' +
			'<button type="button" class="button-link salu-pi-move" data-dir="-1">Move up</button>' +
			'<button type="button" class="button-link salu-pi-move" data-dir="1">Move down</button>' +
			'<button type="button" class="button-link salu-pi-remove">Remove from section</button>' +
			'</div>';

		setRowImage( li, attachment );
		card.querySelector( '.salu-pi-list' ).appendChild( li );
	}

	function pick( card, row ) {
		var replacing = !! row;
		var frame = wp.media( {
			title: replacing ? T().replacePhoto : T().choosePhotos,
			button: { text: replacing ? T().useThisPhoto : T().useThesePhotos },
			library: { type: 'image' },
			multiple: ! replacing && maxOf( card ) > 1
		} );

		frame.on( 'select', function () {
			var selection = frame.state().get( 'selection' );

			if ( replacing ) {
				var chosen = selection.first();
				if ( ! chosen ) {
					return;
				}
				var attachment = chosen.toJSON();
				if ( hasId( card, String( attachment.id ), row ) ) {
					window.alert( T().photoDuplicate );
					return;
				}
				setRowImage( row, attachment );
			} else {
				selection.each( function ( attachment ) {
					addPhoto( card, attachment.toJSON() );
				} );
			}
			refresh( card );
		} );

		frame.open();
	}

	document.querySelectorAll( '.salu-pi-card' ).forEach( function ( card ) {
		refresh( card );

		card.querySelector( '.salu-pi-upload' ).addEventListener( 'click', function () {
			pick( card, null );
		} );

		card.addEventListener( 'click', function ( event ) {
			var target = event.target;
			var row = target.closest( '.salu-pi-item' );
			if ( ! row || ! target.classList.contains( 'button-link' ) ) {
				return;
			}

			if ( target.classList.contains( 'salu-pi-replace' ) ) {
				pick( card, row );
				return;
			}

			if ( target.classList.contains( 'salu-pi-feature' ) ) {
				var list = row.parentNode;
				list.insertBefore( row, list.firstElementChild );
				refresh( card );
				return;
			}

			if ( target.classList.contains( 'salu-pi-remove' ) ) {
				row.parentNode.removeChild( row );
				refresh( card );
				return;
			}

			var dir = parseInt( target.getAttribute( 'data-dir' ), 10 );
			var sibling = dir < 0 ? row.previousElementSibling : row.nextElementSibling;
			if ( sibling ) {
				if ( dir < 0 ) {
					row.parentNode.insertBefore( row, sibling );
				} else {
					row.parentNode.insertBefore( sibling, row );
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
