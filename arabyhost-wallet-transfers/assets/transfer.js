/* Copy buttons on the order page. Without this script the numbers can still be selected by hand. */
( function () {
	document.addEventListener( 'click', function ( event ) {
		const button = event.target.closest( '.ahwt-copy' );
		if ( ! button ) {
			return;
		}
		const done = function () {
			const before = button.textContent;
			button.textContent = window.ahwtText.copied;
			button.disabled = true;
			setTimeout( function () {
				button.textContent = before;
				button.disabled = false;
			}, 1500 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( button.dataset.copy ).then( done, function () {} );
			return;
		}
		const value = button.closest( 'li' ).querySelector( '.ahwt-value' );
		const range = document.createRange();
		range.selectNodeContents( value );
		const selection = window.getSelection();
		selection.removeAllRanges();
		selection.addRange( range );
		if ( document.execCommand( 'copy' ) ) {
			done();
		}
	} );
} )();
