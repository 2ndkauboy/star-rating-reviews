/**
 * Announces the chosen star rating to screen-reader users.
 * The visual star display itself is pure CSS (see star-rating.css) and works without this script.
 */
( function () {
	'use strict';

	var group = document.querySelector( '.srr-star-rating' );

	if ( ! group ) {
		return;
	}

	var status = document.createElement( 'span' );
	status.className = 'screen-reader-text';
	status.setAttribute( 'aria-live', 'polite' );
	group.parentNode.appendChild( status );

	group.addEventListener( 'change', function ( event ) {
		if ( event.target && event.target.matches( 'input[type="radio"]' ) ) {
			status.textContent = event.target.value + ' / 5';
		}
	} );
} )();
