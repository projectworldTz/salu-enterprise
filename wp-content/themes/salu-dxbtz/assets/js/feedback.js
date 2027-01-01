/**
 * SALU DXBTZ – Customer Reviews form: inline validation and a character counter. No dependencies.
 *
 * The server checks every value again, so this script only makes mistakes easier to fix.
 * Without JavaScript the form still works and shows the server's messages.
 */
( function () {
	'use strict';

	var form = document.querySelector( '.views-form' );
	if ( ! form ) {
		return;
	}

	var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
	// Messages come from the page's language (saluI18n); English is the fallback.
	var S = window.saluI18n || {};
	var rules = [
		{ id: 'views-name', min: 2, max: 120, label: S.nameError || 'Please enter your name (at least 2 characters).' },
		{ id: 'views-email', email: true, max: 150, label: S.emailError || 'Please enter a valid email address.' },
		{ id: 'views-subject', min: 3, max: 150, label: S.subjectError || 'Please enter a subject (at least 3 characters).' },
		{ id: 'views-message', min: 10, max: 2000, label: S.messageError || 'Please write your review in at least 10 characters.' }
	];

	function errorNode( field ) {
		var id = field.id + '-error';
		var node = document.getElementById( id );
		if ( ! node ) {
			node = document.createElement( 'small' );
			node.id = id;
			node.className = 'field-error';
			node.setAttribute( 'role', 'alert' );
			field.parentNode.appendChild( node );
		}
		return node;
	}

	function problemWith( field, rule ) {
		var value = field.value.trim();
		if ( '' === value ) {
			return S.required || 'This field is required.';
		}
		if ( rule.email && ! EMAIL.test( value ) ) {
			return rule.label;
		}
		if ( rule.min && value.length < rule.min ) {
			return rule.label;
		}
		if ( rule.max && value.length > rule.max ) {
			return ( S.tooLong || 'Please use no more than %d characters.' ).replace( '%d', rule.max );
		}
		return '';
	}

	function check( field, rule ) {
		var problem = problemWith( field, rule );
		var node = errorNode( field );
		node.textContent = problem;
		field.setAttribute( 'aria-invalid', problem ? 'true' : 'false' );
		if ( problem ) {
			field.setAttribute( 'aria-describedby', node.id );
		} else {
			field.removeAttribute( 'aria-describedby' );
		}
		return '' === problem;
	}

	rules.forEach( function ( rule ) {
		var field = document.getElementById( rule.id );
		if ( ! field ) {
			return;
		}
		field.addEventListener( 'blur', function () {
			if ( field.value.trim() !== '' ) {
				check( field, rule );
			}
		} );
		field.addEventListener( 'input', function () {
			if ( field.getAttribute( 'aria-invalid' ) === 'true' ) {
				check( field, rule );
			}
		} );
	} );

	form.addEventListener( 'submit', function ( event ) {
		var firstBad = null;
		rules.forEach( function ( rule ) {
			var field = document.getElementById( rule.id );
			if ( field && ! check( field, rule ) && ! firstBad ) {
				firstBad = field;
			}
		} );
		if ( firstBad ) {
			event.preventDefault();
			firstBad.focus();
		} else {
			form.classList.add( 'is-busy' );
		}
	} );

	var message = document.getElementById( 'views-message' );
	var counter = form.querySelector( '[data-views-count]' );
	if ( message && counter ) {
		var update = function () {
			counter.textContent = String( message.value.length );
		};
		message.addEventListener( 'input', update );
		update();
	}
}() );
