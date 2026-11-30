/**
 * Settings page of Ultra Simple PayPal Shopping Cart: tabs and discount code form.
 */
jQuery( function ( $ ) {
	// Tabbed interface of the settings page.
	$( '#tabs' ).tabs();

	// Edit a discount code: fill the form from the clicked button and show it.
	$( '.edit-discount' ).on( 'click', function () {
		var button = $( this );

		$( '#edit_discount_id' ).val( button.data( 'id' ) );
		$( '#edit_code' ).val( button.data( 'code' ) );
		$( '#edit_type' ).val( button.data( 'type' ) );
		$( '#edit_amount' ).val( button.data( 'amount' ) );
		$( '#edit_floor_price' ).val( button.data( 'floor-price' ) );
		$( '#edit_expiry_date' ).val( button.data( 'expiry-date' ) );
		$( '#edit_usage_limit' ).val( button.data( 'usage-limit' ) );
		$( '#edit_usage_count' ).val( button.data( 'usage-count' ) );
		$( '#edit_status' ).val( button.data( 'status' ) );

		$( '#edit-discount-form' ).show();
		$( 'html, body' ).animate( { scrollTop: $( '#edit-discount-form' ).offset().top - 50 }, 500 );
	} );

	// Cancel the edit: hide the form and go back to the list.
	$( '#cancel-edit' ).on( 'click', function ( e ) {
		e.preventDefault();
		$( '#edit-discount-form' ).hide();
		$( 'html, body' ).animate( { scrollTop: $( '#list-discounts' ).offset().top - 50 }, 500 );
	} );
} );
