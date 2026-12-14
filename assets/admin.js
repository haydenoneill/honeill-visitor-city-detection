/* Honeill Visitor City Detection: the City tab. A lookup's result takes focus, so keyboard and screen-reader users land on it. */
( function () {
	var result = document.getElementById( 'honeill-city-lookup-result' );
	if ( result ) {
		result.focus();
	}
} )();
