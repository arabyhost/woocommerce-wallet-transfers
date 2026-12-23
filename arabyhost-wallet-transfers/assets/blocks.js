/* The payment method in the block checkout: same title and text as the classic one. */
( function () {
	const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
	const { getSetting } = window.wc.wcSettings;
	const { createElement: el } = window.wp.element;
	const { decodeEntities } = window.wp.htmlEntities;

	const data = getSetting( 'ahwt_wallet_data', {} );
	const title = decodeEntities( data.title || '' );

	const Content = () =>
		el(
			'div',
			null,
			data.description ? el( 'p', null, decodeEntities( data.description ) ) : null,
			data.names ? el( 'p', null, decodeEntities( data.names ) ) : null
		);

	registerPaymentMethod( {
		name: 'ahwt_wallet',
		label: el( 'span', null, title ),
		ariaLabel: title,
		content: el( Content ),
		edit: el( Content ),
		canMakePayment: () => true,
		supports: { features: [ 'products' ] },
	} );
} )();
