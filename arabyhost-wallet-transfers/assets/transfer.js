/* Copy buttons and the picture box on the order page. Without this script the numbers can still be selected by hand and the plain file field works. */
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

	/* The file field covers its whole box, so a tap anywhere opens it and a picture can be dropped on it. The buyer then sees what was picked. */
	document.querySelectorAll( '.ahwt-drop' ).forEach( function ( box ) {
		const field = box.querySelector( 'input[type="file"]' );
		const picked = box.querySelector( '.ahwt-picked' );
		const picture = picked.querySelector( 'img' );
		const show = function () {
			const file = field.files[ 0 ];
			if ( picture.src ) {
				URL.revokeObjectURL( picture.src );
				picture.removeAttribute( 'src' );
			}
			picked.hidden = ! file;
			box.classList.toggle( 'has-picture', !! file );
			if ( file ) {
				picture.hidden = false;
				picture.src = URL.createObjectURL( file );
				picked.querySelector( 'bdi' ).textContent = file.name;
			}
		};
		picture.addEventListener( 'error', function () {
			picture.hidden = true;
		} );
		field.addEventListener( 'change', show );
		[ 'dragenter', 'dragover' ].forEach( function ( name ) {
			box.addEventListener( name, function () {
				box.classList.add( 'is-over' );
			} );
		} );
		[ 'dragleave', 'drop' ].forEach( function ( name ) {
			box.addEventListener( name, function () {
				box.classList.remove( 'is-over' );
			} );
		} );
		box.classList.add( 'is-ready' );
		show();
	} );
} )();
