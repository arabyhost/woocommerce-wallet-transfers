// A buyer orders in the block checkout and uploads a receipt; the shop approves it. Stops at the first thing that is not right.
import { chromium } from 'playwright';

const [ product, lang = 'en' ] = process.argv.slice( 2 );
const url = process.env.URL;
const ar = lang === 'ar';
const say = ( ok, what ) => {
	console.log( ( ok ? 'ok   ' : 'FAIL ' ) + what );
	if ( ! ok ) process.exitCode = 1;
};
const shot = ( target, name ) => target.screenshot( { path: `/tmp/pictures/${ name }-${ lang }.png` } );

const browser = await chromium.launch();
const buyer = await ( await browser.newContext( { viewport: { width: 1180, height: 1000 }, deviceScaleFactor: 2 } ) ).newPage();
const errors = [];
buyer.on( 'pageerror', ( e ) => errors.push( e.message ) );
try {
	await buyer.goto( `${ url }/?add-to-cart=${ product }` );
	await buyer.goto( url ); // shows the "added to your cart" message here rather than at checkout
	await buyer.goto( `${ url }/?page_id=${ await pageId( buyer, 'checkout' ) }` );
	await buyer.waitForSelector( '#email', { timeout: 30000 } );
	await buyer.fill( '#email', 'buyer@example.com' );
	for ( const [ field, value ] of Object.entries( { first_name: 'Omar', last_name: 'Ali', address_1: '5 Tahrir Street', city: 'Cairo', postcode: '11511', phone: '01000000000' } ) ) {
		const box = buyer.locator( `#billing-${ field }` );
		if ( await box.count() ) await box.fill( value );
	}
	const method = buyer.locator( 'input[name="radio-control-wc-payment-method-options"][value="ahwt_wallet"]' );
	await method.waitFor( { state: 'attached', timeout: 30000 } ).catch( () => {} ); // the block draws the ways to pay after the page
	say( await method.count() === 1, 'the block checkout offers the method' );
	await method.check( { force: true } );
	await buyer.waitForTimeout( 1500 );
	await shot( buyer, 'checkout' );
	await buyer.click( '.wc-block-components-checkout-place-order-button' );
	await buyer.waitForSelector( '#ahwt', { timeout: 45000 } );
	await buyer.waitForTimeout( 1500 ); // the theme fades from one page to the next
	const box = buyer.locator( '#ahwt' );
	const text = await box.innerText();
	say( /01012345678/.test( text ) && /1[,٬.]?250/.test( text ), 'the order page shows the number and the amount' );
	if ( ar ) say( /حوّل إجمالي الطلب/.test( text ), 'the order page speaks Arabic' );
	await shot( box, 'order' );
	const file = buyer.locator( '#ahwt-file' );
	await file.setInputFiles( '/tmp/receipt.png' );
	const picked = box.locator( '.ahwt-picked' );
	await picked.waitFor( { state: 'visible', timeout: 5000 } ).catch( () => {} );
	const preview = await picked.locator( 'img' ).evaluate( async ( i ) => { await i.decode().catch( () => {} ); return i.naturalWidth; } );
	say( preview === 540 && /receipt\.png/.test( await picked.innerText() ), 'the buyer sees the picture that was picked' );
	const area = await box.locator( '.ahwt-drop' ).boundingBox();
	const field = await file.boundingBox();
	say( Math.abs( area.width - field.width ) < 6 && Math.abs( area.height - field.height ) < 6, 'the whole box opens the file window' );
	await shot( box, 'picked' );

	const early = await ( await browser.newContext( { viewport: { width: 390, height: 844 }, deviceScaleFactor: 3, storageState: await buyer.context().storageState() } ) ).newPage();
	await early.goto( buyer.url() );
	await early.waitForTimeout( 800 );
	await shot( early.locator( '#ahwt' ), 'phone-empty' );
	await early.locator( '#ahwt-file' ).setInputFiles( '/tmp/receipt.png' );
	await early.waitForTimeout( 800 );
	await shot( early.locator( '#ahwt' ), 'phone-picked' );
	await Promise.all( [ buyer.waitForURL( /ahwt=sent/ ), buyer.locator( '.ahwt-form button[type=submit]' ).click() ] );
	say( await buyer.locator( '.ahwt-notice.is-ok' ).count() === 1, 'the buyer is told the picture arrived' );
	await buyer.waitForTimeout( 1000 );
	await shot( buyer.locator( '#ahwt' ), 'sent' );

	const phone = await ( await browser.newContext( { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, storageState: await buyer.context().storageState() } ) ).newPage();
	await phone.goto( buyer.url() );
	const over = await phone.evaluate( () => document.querySelector( '#ahwt' ).scrollWidth - document.querySelector( '#ahwt' ).clientWidth );
	const lines = await phone.locator( '.ahwt-value' ).evaluateAll( ( all ) => all.map( ( v ) => v.getClientRects().length ) );
	say( over <= 0 && lines.every( ( n ) => n === 1 ), 'the box fits a phone and no number is broken' );
	await shot( phone.locator( '#ahwt' ), 'phone' );

	const shop = await ( await browser.newContext( { viewport: { width: 1360, height: 1000 }, deviceScaleFactor: 2 } ) ).newPage();
	await shop.goto( `${ url }/wp-login.php` );
	await shop.fill( '#user_login', 'shop' );
	await shop.fill( '#user_pass', process.env.SHOP_PASS );
	await shop.click( '#wp-submit' );
	await shop.waitForURL( /wp-admin/ );
	const id = new URL( buyer.url() ).searchParams.get( 'order-received' ) || buyer.url().match( /order-received[/=](\d+)/ )[ 1 ];
	await shop.goto( `${ url }/wp-admin/admin.php?page=wc-orders` );
	await shot( shop, 'orders' );
	await shop.goto( `${ url }/wp-admin/admin.php?page=wc-orders&action=edit&id=${ id }` );
	const meta = shop.locator( '#ahwt' );
	const loaded = await meta.locator( 'img' ).first().evaluate( async ( i ) => { await i.decode().catch( () => {} ); return i.naturalWidth; } );
	say( loaded === 540, 'the shop sees the picture' );
	await meta.scrollIntoViewIfNeeded();
	await shot( meta, 'review' );
	await Promise.all( [ shop.waitForNavigation(), meta.locator( '.button-primary' ).click() ] );
	say( ( await shop.locator( '#order_status' ).inputValue() ) === 'wc-processing', 'approving moves the order to processing' );
	await shop.goto( `${ url }/wp-admin/admin.php?page=wc-settings&tab=checkout&section=ahwt_wallet` );
	await shop.waitForTimeout( 1000 );
	await shot( shop, 'settings' );
	say( errors.length === 0, 'no script errors for the buyer ' + errors.slice( 0, 2 ).join( ' | ' ) );
} catch ( e ) {
	say( false, String( e.message ).split( '\n' ).slice( 0, 6 ).join( ' ' ) );
	await shot( buyer, 'stopped' );
}
await browser.close();

async function pageId( page, slug ) {
	const list = await ( await page.request.get( `${ url }/?rest_route=/wp/v2/pages&slug=${ slug }` ) ).json();
	return list[ 0 ].id;
}
