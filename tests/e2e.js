/*
 * Browser tests. Needs a TEST site with sample products, support/mail-catcher.php and cash on delivery enabled.
 *
 *   MAIL=/path/wp-content/test-mail.jsonl ADMIN_USER=... ADMIN_PASS=... node tests/e2e.js http://localhost:8080 [screenshot-folder]
 */
const { chromium, devices } = require( 'playwright' );
const fs = require( 'fs' );
const base = process.argv[ 2 ] || 'http://localhost:8080';
const shots = process.argv[ 3 ];
const tag = Date.now().toString( 36 );
let pass = 0;
let fail = 0;
const check = ( name, ok, extra = '' ) => {
	ok ? pass++ : fail++;
	console.log( ( ok ? 'ok    ' : 'FAIL  ' ) + name + ( ok ? '' : '  ' + extra ) );
};
const mail = ( to, subject ) => fs.readFileSync( process.env.MAIL, 'utf8' ).trim().split( '\n' ).map( ( l ) => JSON.parse( l ) ).filter( ( m ) => m.to === to && m.subject.includes( subject ) ).pop();
const shot = async ( page, name ) => {
	if ( shots ) {
		await page.evaluate( () => scrollTo( 0, 0 ) );
		await page.screenshot( { path: `${ shots }/${ name }.png`, fullPage: true } );
	}
};
const overflow = ( page ) => page.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth );
const pick = async ( page, colour, size ) => {
	await page.click( `.i6-swatch[data-value="${ colour }"]` );
	if ( size ) {
		await page.click( `.i6-swatch[data-value="${ size }"]` );
	}
	await page.waitForSelector( '.woocommerce-variation-add-to-cart-enabled, .woocommerce-variation-add-to-cart-disabled' );
	await page.waitForTimeout( 250 );
};
const address = async ( page, email, state = 'ON' ) => {
	await page.fill( '#billing_email', email );
	await page.fill( '#billing_first_name', 'Test' );
	await page.fill( '#billing_last_name', 'Buyer' );
	await page.fill( '#billing_address_1', '1 Test Street' );
	await page.fill( '#billing_city', 'Toronto' );
	await page.selectOption( '#billing_state', state );
	await page.fill( '#billing_postcode', state === 'ON' ? 'M5V 2T6' : 'T2P 1J9' );
	await page.fill( '#billing_phone', '4165550100' );
	await page.press( '#billing_phone', 'Tab' );
	await settle( page );
};
const settle = async ( page ) => {
	await page.waitForTimeout( 700 );
	await page.waitForFunction( () => ! document.querySelector( '.blockUI.blockOverlay' ) );
};

const suites = {
	async catalogue( browser ) {
		const page = await browser.newPage();
		const errors = [];
		page.on( 'pageerror', ( e ) => errors.push( e.message ) );
		await page.goto( base );
		check( 'Home: headline', ( await page.textContent( 'h1' ) ).includes( 'Built for strength' ) );
		check( 'Home: complete logo is square and undistorted', await page.$eval( '.site-header .site-logo img', ( i ) => i.naturalWidth === i.naturalHeight && i.offsetWidth === i.offsetHeight ) );
		check( 'Home: Organization schema', ( await page.content() ).includes( '"@type":"Organization"' ) );
		for ( const p of [ '/shop/', '/collection/men/', '/collection/women/women-leggings/', '/collection/accessories/caps/', '/new-arrivals/', '/best-sellers/', '/sale/' ] ) {
			const res = await page.goto( base + p );
			check( `Listing ${ p }`, res.status() === 200 && ( await page.$$( '.products .product' ) ).length > 0 );
		}
		for ( const p of [ 'about', 'contact', 'faq', 'shipping', 'returns', 'privacy-policy', 'terms', 'size-guide', 'order-tracking', 'my-account', 'wp-sitemap.xml' ] ) {
			check( `Page /${ p }/`, ( await page.goto( `${ base }/${ p }${ p.includes( '.' ) ? '' : '/' }` ) ).status() === 200 );
		}
		check( 'Missing page is a 404', ( await page.goto( base + '/nope/' ) ).status() === 404 );
		check( 'Missing page offers search, collections and products', await page.locator( '.hero--404 input[type=search]' ).isVisible() && await page.locator( '.hero--404 .hero__actions a' ).count() === 3 && await page.locator( 'ul.products li.product' ).count() > 0 );
		await page.fill( '.hero--404 input[type=search]', 'hoodie' );
		await page.press( '.hero--404 input[type=search]', 'Enter' );
		await page.waitForURL( /s=hoodie/ );
		check( 'Search from the missing page finds products', await page.locator( 'li.product' ).count() > 0 );
		await page.goto( base + '/shop/' );
		await page.click( '.filters__options--colour a:has-text("Red")' );
		await page.click( '.filters__options--size a:text-is("XXL")' ).catch( () => {} );
		check( 'Filters: red and XXL leaves one product', ( await page.$$( '.products .product' ) ).length === 1 );
		check( 'Filters: filtered pages are not indexed', ( await page.$eval( 'meta[name=robots]', ( m ) => m.content ) ).includes( 'noindex' ) );
		await page.fill( '[name=min_price]', '500' );
		await page.click( '.filters__price button' );
		check( 'Filters: no match can be cleared', await page.isVisible( '.filters__clear' ) );
		await page.click( '.filters__clear' );
		await Promise.all( [ page.waitForNavigation(), page.selectOption( '.orderby', 'price' ) ] );
		const prices = await page.$$eval( '.products .price', ( els ) => els.map( ( e ) => Number( ( e.querySelector( 'ins' ) || e ).textContent.replace( /[^\d.]/g, '' ) ) ) );
		check( 'Sorting: price, low to high', prices.every( ( v, i ) => ! i || v >= prices[ i - 1 ] ), prices.join() );
		await page.click( 'a.next' );
		check( 'Pagination', page.url().includes( '/page/2' ) );
		await page.click( '[data-bs-target="#site-search"]' );
		await page.fill( '#site-search input[type=search]', 'hoodie' );
		await page.press( '#site-search input[type=search]', 'Enter' );
		await page.waitForLoadState();
		check( 'Search: finds both hoodies', ( await page.$$( '.products .product' ) ).length === 2 );
		check( 'No script errors', ! errors.length, errors.join( ' | ' ) );
	},

	async product( browser ) {
		const page = await browser.newPage();
		await page.goto( base + '/product/foundation-training-tee/' );
		check( 'Product: cannot add before choosing', await page.$eval( '.single_add_to_cart_button', ( b ) => b.classList.contains( 'disabled' ) ) );
		check( 'Product: one Product schema', ( await page.content() ).split( '"@type":"Product"' ).length === 2 || ( await page.content() ).includes( 'ProductGroup' ) );
		await page.click( '.i6-swatch[data-value="white"]' );
		await page.waitForTimeout( 900 );
		check( 'Product: photo follows the colour alone', ( await page.getAttribute( '.flex-active-slide img', 'src' ) ).includes( 'white' ) );
		await pick( page, 'charcoal', 'm' );
		await page.waitForTimeout( 1300 );
		check( 'Product: SKU follows the choice', ( await page.textContent( '.sku' ) ) === 'I6-M-TEE-001-CHR-M', await page.textContent( '.sku' ) );
		check( 'Product: photo follows colour and size', ( await page.getAttribute( '.flex-active-slide img', 'src' ) ).includes( 'charcoal' ) );
		check( 'Product: stock is shown', ( await page.textContent( '.woocommerce-variation-availability' ) ).includes( 'in stock' ) );
		await page.click( '[data-i6-dialog]' );
		check( 'Product: size guide opens', await page.isVisible( '#i6-size-guide table' ) );
		await page.click( '.i6-dialog__close' );
		// Black, size S starts at zero stock in the sample data.
		await pick( page, 'black', 's' );
		check( 'Sold out: marked', await page.$eval( '.i6-swatch[data-value="s"]', ( b ) => b.classList.contains( 'is-out' ) && b.getAttribute( 'aria-label' ).includes( 'sold out' ) ) );
		check( 'Sold out: button is off', await page.waitForSelector( '.single_add_to_cart_button.disabled', { timeout: 3000 } ).then( () => true, () => false ) );
		const form = await page.$eval( 'form.cart', ( f ) => Object.fromEntries( new FormData( f ) ) );
		const res = await page.request.post( page.url(), { form } );
		check( 'Sold out: refused by the server too', /cannot add|out of stock/i.test( await res.text() ) );
	},

	async guest( browser ) {
		const context = await browser.newContext( { ...devices[ 'iPhone 13' ] } );
		const page = await context.newPage();
		const email = `guest-${ tag }@example.test`;
		await page.goto( base );
		await page.click( '[data-bs-target="#mobile-nav"]' );
		await page.waitForTimeout( 400 );
		await page.click( '#mobile-menu .submenu-toggle >> nth=0' );
		await page.click( '#mobile-menu a:has-text("Gym Shorts")' );
		await page.waitForLoadState();
		check( 'Mobile: menu reaches a category', page.url().includes( 'men-gym-shorts' ) );
		await page.goto( base + '/product/squat-rack-short/' );
		await pick( page, 'black', 'm' );
		await page.fill( '.quantity input', '2' );
		await page.click( '.single_add_to_cart_button' );
		await page.waitForSelector( '.woocommerce-message' );
		await page.goto( base + '/cart/' );
		check( 'Cart: size, colour and subtotal', /Black/i.test( await page.textContent( '.cart_item' ) ) && ( await page.textContent( '.cart_totals' ) ).includes( '92.00' ) );
		check( 'Cart: free shipping hint', ( await page.textContent( '.i6-free-shipping' ) ).includes( '58.00' ) );
		await shot( page, 'm-cart' );
		check( 'Mobile: cart fits the screen', ( await overflow( page ) ) <= 0 );
		await page.fill( '.cart_item .qty', '3' );
		await page.click( '[name=update_cart]' );
		await settle( page );
		check( 'Cart: quantity update', ( await page.textContent( '.cart-subtotal' ) ).includes( '138.00' ) );
		await page.fill( '#coupon_code', 'test10' );
		await page.click( '[name=apply_coupon]' );
		await settle( page );
		check( 'Cart: discount code', ( await page.textContent( '.cart_totals' ) ).includes( '13.80' ) );
		await page.goto( base + '/checkout/' );
		await address( page, email );
		const total = await page.textContent( '#order_review .order-total' );
		// 138.00 - 13.80 + 12.00 shipping = 136.20, plus 13% HST = 153.91
		check( 'Checkout: discount, shipping and HST', total.includes( '153.91' ), total );
		await shot( page, 'm-checkout' );
		check( 'Mobile: checkout fits the screen', ( await overflow( page ) ) <= 0 );
		check( 'Checkout: newsletter box is not pre-ticked', ! ( await page.isChecked( '#i6_newsletter' ) ) );
		await page.click( '#place_order' );
		await page.waitForSelector( '.woocommerce-error, .woocommerce-NoticeGroup' );
		check( 'Checkout: terms are required', /terms/i.test( await page.textContent( '.woocommerce-NoticeGroup' ) ) );
		await page.check( '#terms' );
		await page.check( '#i6_newsletter' );
		await settle( page );
		await page.click( '#place_order' );
		await page.waitForURL( /order-received/ );
		const order = ( await page.textContent( '.woocommerce-order-overview__order strong' ) ).trim();
		await shot( page, 'm-confirmation' );
		check( 'Guest order is placed', !! order );
		check( 'Guest: order email', !! mail( email, 'order' ) );
		check( 'Guest: newsletter needs confirmation', !! mail( email, 'Confirm' ) );
		const link = mail( email, 'Confirm' ).message.match( /href="([^"]*i6_confirm=[^"]+)"/ )[ 1 ].replace( /&#0?38;|&amp;/g, '&' );
		await page.goto( link );
		check( 'Newsletter: confirm link', ( await page.textContent( '.newsletter__note' ) ).includes( 'subscribed' ) );
		await page.goto( base + '/order-tracking/' );
		await page.fill( '#orderid', order );
		await page.fill( '#order_email', 'wrong@example.test' );
		await page.click( '.track_order button' );
		check( 'Tracking: wrong email is refused', await page.isVisible( '.woocommerce-error' ) );
		await page.fill( '#orderid', order );
		await page.fill( '#order_email', email );
		await page.click( '.track_order button' );
		await page.waitForLoadState();
		check( 'Tracking: guest finds the order', ( await page.textContent( '#content' ) ).includes( 'Squat Rack Short' ) );
		return { order, email, page };
	},

	async account( browser ) {
		const context = await browser.newContext();
		context.setDefaultTimeout( 12000 );
		const page = await context.newPage();
		const email = `member-${ tag }@example.test`;
		await page.goto( base + '/my-account/' );
		await shot( page, 'login' );
		await page.fill( '#reg_email', email );
		await page.click( '[name=register]' );
		await page.waitForSelector( '.woocommerce-MyAccount-navigation' );
		check( 'Account: registration', true );
		const link = mail( email, 'account' ).message.match( /href="([^"]*(?:set-password|lost-password)[^"]*)"/ );
		check( 'Account: email has a link to set a password', !! link );
		await page.goto( base + '/my-account/edit-account/' );
		await page.fill( '#account_first_name', 'Test' );
		await page.fill( '#account_last_name', 'Member' );
		await page.check( '[name=i6_newsletter]' );
		await page.click( '[name=save_account_details]' );
		await page.waitForSelector( '.woocommerce-message' );
		await page.goto( base + '/my-account/edit-account/' );
		check( 'Account: preferences are saved', await page.isChecked( '[name=i6_newsletter]' ) );
		await page.goto( base + '/product/loadout-gym-bag/' );
		await pick( page, 'black' );
		await page.click( '.single_add_to_cart_button' );
		await page.waitForSelector( '.woocommerce-message' );
		await page.click( 'a.cart-link' );
		await page.waitForTimeout( 500 );
		check( 'Mini cart: opens with the item', ( await page.textContent( '#mini-cart' ) ).includes( 'Loadout Gym Bag' ) );
		await shot( page, 'minicart' );
		await page.goto( base + '/checkout/' );
		await address( page, email, 'AB' );
		// 95.00 + 17.00 shipping = 112.00, plus 5% GST = 117.60
		check( 'Checkout: Alberta shipping and GST', ( await page.textContent( '#order_review .order-total' ) ).includes( '117.60' ) );
		await shot( page, 'checkout' );
		await page.check( '#terms' );
		await page.click( '#place_order' );
		await page.waitForURL( /order-received/ );
		const order = ( await page.textContent( '.woocommerce-order-overview__order strong' ) ).trim();
		await page.goto( base + '/my-account/orders/' );
		check( 'Account: order history', ( await page.textContent( '.woocommerce-orders-table' ) ).includes( order ) );
		// Password reset.
		await page.goto( base + '/my-account/lost-password/' );
		await context.clearCookies();
		await page.goto( base + '/my-account/lost-password/' );
		await page.fill( '#user_login', email );
		await page.click( '.lost_reset_password button[type=submit]' );
		await page.waitForLoadState();
		const reset = mail( email, 'eset' );
		check( 'Password reset: email', !! reset );
		await page.goto( reset.message.match( /href="([^"]*lost-password[^"]*)"/ )[ 1 ].replace( /&#0?38;|&amp;/g, '&' ) );
		await page.fill( '#password_1', 'Heavy-Bar-Path-6!' );
		await page.fill( '#password_2', 'Heavy-Bar-Path-6!' );
		await page.waitForTimeout( 400 );
		await page.click( '.lost_reset_password button[type=submit]' );
		await page.waitForLoadState();
		if ( ! ( await page.$( '#username' ) ) ) {
			await context.clearCookies();
			await page.goto( base + '/my-account/' );
		}
		await page.fill( '#username', email );
		await page.fill( '#password', 'Heavy-Bar-Path-6!' );
		await page.click( '[name=login]' );
		await page.waitForSelector( '.woocommerce-MyAccount-navigation' );
		check( 'Password reset: sign in with the new password', true );
		return { order, email, page };
	},

	async admin( browser, { guest, account } ) {
		const context = await browser.newContext( { viewport: { width: 1440, height: 1000 } } );
		const page = await context.newPage();
		await page.goto( base + '/wp-login.php' );
		await page.fill( '#user_login', process.env.ADMIN_USER );
		await page.fill( '#user_pass', process.env.ADMIN_PASS );
		await page.click( '#wp-submit' );
		await page.waitForURL( /wp-admin/ );
		await page.goto( `${ base }/wp-admin/admin.php?page=wc-orders&action=edit&id=${ guest.order }` );
		await page.selectOption( '#order_status', 'wc-completed' );
		await page.click( '.save_order' );
		await page.waitForSelector( '.updated, .notice-success' );
		await guest.page.goto( base + '/order-tracking/' );
		await guest.page.fill( '#orderid', guest.order );
		await guest.page.fill( '#order_email', guest.email );
		await guest.page.click( '.track_order button' );
		await guest.page.click( '.i6-returns__form summary' );
		await guest.page.fill( '.i6-returns__item input', '1' );
		await guest.page.selectOption( '#i6-r-reason', 'too_small' );
		await guest.page.click( '.i6-returns__form button' );
		await guest.page.waitForLoadState();
		check( 'Return: a guest can request one', ( await guest.page.textContent( '#content' ) ).includes( 'return request has been sent' ) && !! mail( guest.email, 'Return #' ) );
		await page.goto( `${ base }/wp-admin/admin.php?page=wc-orders&action=edit&id=${ account.order }` );
		check( 'Admin: fulfilment panel is available', ( await page.content() ).toLowerCase().includes( 'fulfillment' ) );
		await page.selectOption( '#order_status', 'wc-completed' );
		await page.click( '.save_order' );
		await page.waitForSelector( '.updated, .notice-success' );
		await account.page.goto( `${ base }/my-account/view-order/${ account.order }/` );
		await account.page.click( '.i6-returns__form summary' );
		await account.page.fill( '.i6-returns__item input', '1' );
		await account.page.selectOption( '#i6-r-reason', 'changed' );
		await shot( account.page, 'return-form' );
		await account.page.click( '.i6-returns__form button' );
		await account.page.waitForLoadState();
		check( 'Return: customer request is confirmed', ( await account.page.textContent( '#content' ) ).includes( 'return request has been sent' ) );
		// Another customer's order key must not work.
		const steal = await account.page.request.post( base + '/', { form: { i6_return: 1, i6_nonce: await account.page.$eval( '[name=i6_nonce]', ( i ) => i.value ).catch( () => '' ), order_id: guest.order, order_key: 'wc_order_wrong' }, maxRedirects: 0 } );
		check( 'Return: a stranger is refused', steal.status() === 403, String( steal.status() ) );
		await page.goto( base + '/wp-admin/admin.php?page=iron6-returns&status=requested' );
		await page.click( '.i6-panel tbody a >> nth=0' );
		await page.fill( '#i6-note', 'Send to 1 Test Street.' );
		await page.click( 'button[value=approved]' );
		await page.waitForSelector( '.notice-success' );
		check( 'Return: approval emails the customer', mail( account.email, 'Return #' ).message.includes( '1 Test Street' ) );
		await page.goto( base + '/wp-admin/admin.php?page=iron6-inventory' );
		await page.fill( '[name=sku]', 'I6-A-CAP-005-BLK' );
		await page.fill( '[name=qty]', '4' );
		await page.click( 'button:has-text("Save adjustment")' );
		check( 'Inventory: adjustment', ( await page.textContent( '.i6-wrap .notice-success' ) ).includes( 'I6-A-CAP-005-BLK now has' ) );
		await shot( page, 'a-inventory' );
		for ( const s of [ 'iron6', 'iron6-reports', 'iron6-inventory&filter=movements', 'iron6-returns', 'iron6-customers', 'iron6-news', 'iron6-audit', 'iron6-settings' ] ) {
			const res = await page.goto( `${ base }/wp-admin/admin.php?page=${ s }` );
			const html = await page.content();
			check( `Admin screen: ${ s }`, res.status() === 200 && ! /Fatal error|Warning:|critical error/.test( html ) && !! ( await page.$( '.i6-panel' ) ) );
			await shot( page, 'a-' + s.replace( /\W/g, '-' ) );
		}
		for ( const what of [ 'stock', 'sales', 'movements', 'subscribers' ] ) {
			const pageFor = { stock: 'iron6-inventory', sales: 'iron6-reports', movements: 'iron6-inventory&filter=movements', subscribers: 'iron6-news' }[ what ];
			await page.goto( `${ base }/wp-admin/admin.php?page=${ pageFor }` );
			const res = await page.request.get( await page.$eval( `a[href*="what=${ what }"]`, ( a ) => a.href ) );
			check( `CSV: ${ what }`, res.headers()[ 'content-type' ].includes( 'text/csv' ) && ( await res.text() ).split( '\n' ).length > 2 );
		}
		for ( const p of [ 'iron6', 'iron6-settings' ] ) {
			check( `Customer cannot open ${ p }`, ! ( await ( await account.page.request.get( `${ base }/wp-admin/admin.php?page=${ p }` ) ).text() ).includes( 'i6-wrap' ) );
		}
	},

	async security( browser ) {
		const page = await ( await browser.newContext() ).newPage();
		const res = await page.goto( base );
		const h = res.headers();
		check( 'Headers', h[ 'x-content-type-options' ] === 'nosniff' && h[ 'x-frame-options' ] === 'SAMEORIGIN' );
		check( 'User list is hidden', ( await page.request.get( base + '/wp-json/wp/v2/users' ) ).status() === 404 );
		check( 'Author pages are hidden', ! ( await page.request.get( base + '/?author=1' ) ).url().includes( 'author' ) );
		const anon = await page.request.post( base + '/wp-admin/admin-ajax.php', { form: { action: 'i6_setup', step: 'remove' } } );
		check( 'Setup is closed to visitors', ! ( await anon.text() ).includes( '"success":true' ) );
		const exp = await page.request.get( base + '/wp-admin/admin-post.php?action=i6_export&what=subscribers' );
		check( 'Exports are closed to visitors', ! ( exp.headers()[ 'content-type' ] || '' ).includes( 'csv' ) );
		await page.goto( base + '/contact/' );
		await page.fill( '#i6-c-name', 'Test' );
		await page.fill( '#i6-c-email', `ask-${ tag }@example.test` );
		await page.fill( '#i6-c-msg', 'Do the leggings run small?' );
		await page.click( '#contact-form button' );
		check( 'Contact form', ( await page.textContent( '#content' ) ).includes( 'has been sent' ) );
	},

	async responsive( browser ) {
		await Promise.all( [ 320, 390, 768, 1024, 1440 ].map( async ( width ) => {
			const page = await browser.newPage( { viewport: { width, height: 900 } } );
			const bad = [];
			for ( const p of [ '/', '/shop/', '/product/foundation-training-tee/', '/cart/', '/my-account/', '/size-guide/', '/contact/' ] ) {
				await page.goto( base + p );
				if ( ( await overflow( page ) ) > 0 ) {
					bad.push( p );
				}
			}
			check( `No sideways scrolling at ${ width } px`, ! bad.length, bad.join( ' ' ) );
		} ) );
	},
};

( async () => {
	const browser = await chromium.launch();
	const run = async ( name, arg ) => {
		try {
			return await suites[ name ]( browser, arg );
		} catch ( e ) {
			check( `${ name } finished`, false, e.message.split( '\n' ).slice( 0, 4 ).join( ' ' ) );
		}
	};
	const [ guest, account ] = await Promise.all( [ run( 'guest' ), run( 'account' ), run( 'catalogue' ), run( 'product' ), run( 'security' ), run( 'responsive' ) ] );
	if ( guest && account ) {
		await run( 'admin', { guest, account } );
	}
	await browser.close();
	console.log( `\n${ pass } passed, ${ fail } failed` );
	process.exit( fail ? 1 : 0 );
} )();
