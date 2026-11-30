/**
 * Ultra Simple PayPal Shopping Cart: front-end behaviour.
 *
 * - Builds the full product name ("Tee(Red)(Large)") from the selected
 *   variations before an "Add to cart" form is sent.
 * - Sends the quantity form as soon as a quantity is changed.
 */
( function () {
	'use strict';

	function readForm( form ) {
		var combo = '';
		var i, field;

		if ( ! form || ! form.product_tmp || ! form.product ) {
			return true;
		}

		for ( i = 0; i < form.elements.length; i++ ) {
			field = form.elements[ i ];
			if ( field.type === 'select-one' && field.name !== 'quantity' && field.name !== 'amount' ) {
				combo += '(' + field.options[ field.selectedIndex ].value + ')';
			}
		}

		form.product.value = form.product_tmp.value + combo;
		return true;
	}

	// Kept as a global for themes that call it from their own markup.
	window.ReadForm = readForm;

	document.addEventListener(
		'submit',
		function ( event ) {
			var form = event.target;
			if ( form && form.classList && form.classList.contains( 'wpus-cart-button-form' ) ) {
				readForm( form );
			}
		},
		true
	);

	document.addEventListener( 'change', function ( event ) {
		var field = event.target;
		if ( ! field || ! field.form || ! field.form.classList ) {
			return;
		}
		if ( field.form.classList.contains( 'wpus-cart-button-form' ) && field.type === 'select-one' ) {
			readForm( field.form );
		} else if ( field.form.classList.contains( 'update-quantity-form' ) && field.name === 'quantity' ) {
			field.form.submit();
		}
	} );
} )();
