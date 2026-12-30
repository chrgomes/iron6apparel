/* Clean install through the admin screens, then analytics consent.
   Usage: node install.js <url> [screenshot-folder]   Env: ADMIN_USER, ADMIN_PASS. Use only on an empty test site
   where WooCommerce, Iron 6 Core and the Iron 6 theme are uploaded but not active. */
const { chromium } = require( 'playwright' );
const base = process.argv[ 2 ];
let failed = 0;
let passed = 0;
const ok = ( name, good, extra = '' ) => {
	good ? passed++ : failed++;
	console.log( `${ good ? 'ok  ' : 'FAIL' } ${ name } ${ good ? '' : extra }` );
};

( async () => {
	const browser = await chromium.launch();
	const admin = await browser.newPage( { viewport: { width: 1440, height: 900 } } );
	const errors = [];
	admin.on( 'dialog', ( d ) => d.accept() );
	await admin.goto( `${ base }/wp-login.php` );
	await admin.fill( '#user_login', process.env.ADMIN_USER );
	await admin.fill( '#user_pass', process.env.ADMIN_PASS );
	await Promise.all( [ admin.waitForURL( /wp-admin/ ), admin.click( '#wp-submit' ) ] );

	for ( const slug of [ 'woocommerce', 'iron6-core' ] ) {
		await admin.goto( `${ base }/wp-admin/plugins.php` );
		const link = admin.locator( `tr[data-slug="${ slug }"] .activate a, tr[data-plugin^="${ slug }/"] .activate a` ).first();
		await admin.goto( new URL( await link.getAttribute( 'href' ), `${ base }/wp-admin/` ).href );
		await admin.goto( `${ base }/wp-admin/plugins.php` );
		ok( `${ slug } activates from the Plugins screen`, await admin.locator( `tr[data-plugin^="${ slug }/"].active` ).count() > 0, admin.url() );
	}
	await admin.goto( `${ base }/wp-admin/themes.php` );
	const theme = admin.locator( '.theme[data-slug="iron6"]' );
	if ( ! ( await theme.getAttribute( 'class' ) ).includes( 'active' ) ) {
		await theme.hover();
		await theme.locator( 'a.activate' ).click();
		await admin.waitForLoadState();
	}
	ok( 'theme activates', await admin.locator( '.theme.active[data-slug="iron6"]' ).count() === 1 );

	const settings = `${ base }/wp-admin/admin.php?page=iron6-settings`;
	await admin.goto( settings );
	admin.on( 'pageerror', ( e ) => errors.push( e.message ) );
	const run = async ( what, done ) => {
		await admin.click( `[data-i6-setup="${ what }"]` );
		await admin.waitForFunction( ( t ) => /^Stopped/.test( document.querySelector( '#i6-setup-status' ).textContent ) || document.querySelector( '#i6-setup-status' ).textContent.startsWith( t ), done, { timeout: 90000 } );
		const text = await admin.textContent( '#i6-setup-status' );
		ok( `button: ${ what }`, text.startsWith( done ), text );
	};
	await run( 'store', 'The store is set up.' );
	await run( 'store', 'The store is set up.' );
	await run( 'samples', 'Sample products added.' );
	ok( 'no script errors on the settings screen', ! errors.length, errors.join() );

	await admin.goto( settings );
	const id = admin.locator( 'tr', { hasText: 'GA4 measurement ID' } ).locator( 'input' );
	await id.fill( 'G-TEST12345' );
	await admin.click( 'text=Save settings' );
	await admin.waitForLoadState();
	ok( 'measurement ID is saved', await admin.locator( 'tr', { hasText: 'GA4 measurement ID' } ).locator( 'input' ).inputValue() === 'G-TEST12345' );

	// Visitor. Google is stubbed: only what the store would send is checked.
	const visit = async () => {
		const ctx = await browser.newContext( { storageState: process.env.STATE || undefined } );
		const google = [];
		await ctx.route( /googletagmanager|google-analytics/, ( r ) => {
			google.push( r.request().url() );
			r.fulfill( { contentType: 'text/javascript', body: '' } );
		} );
		return { ctx, google, page: await ctx.newPage() };
	};
	const events = ( page ) => page.evaluate( () => ( window.dataLayer || [] ).filter( ( a ) => a[ 0 ] === 'event' ).map( ( a ) => [ a[ 1 ], a[ 2 ] ] ) );

	const closed = await visit();
	await closed.page.goto( `${ base }/` );
	if ( process.argv[ 3 ] ) {
		await closed.page.screenshot( { path: `${ process.argv[ 3 ] }/coming-soon.png` } );
	}
	ok( 'a new store stays hidden behind the coming-soon page', /great things|coming soon/i.test( await closed.page.locator( 'body' ).innerText() ), await closed.page.title() );
	await admin.goto( `${ base }/wp-admin/admin.php?page=wc-settings&tab=site-visibility` );
	await admin.locator( 'input[type=radio][value=no]' ).first().check();
	await admin.click( 'button[name=save], .woocommerce-save-button' );
	await admin.waitForLoadState();

	const no = await visit();
	await no.page.goto( `${ base }/` );
	ok( 'cookie choice is offered', await no.page.locator( '.i6-consent' ).isVisible() );
	ok( 'nothing goes to Google before a choice', ! no.google.length );
	await no.page.locator( '.i6-consent button', { hasText: /decline|no|reject/i } ).first().click();
	await no.page.goto( `${ base }/shop/` );
	ok( 'nothing goes to Google after declining', ! no.google.length && ! await no.page.locator( '.i6-consent' ).count() );

	const yes = await visit();
	const p = yes.page;
	await p.goto( `${ base }/product/squat-rack-short/` );
	await p.locator( '.i6-consent button', { hasText: /accept|allow/i } ).first().click();
	await p.waitForFunction( () => window.dataLayer );
	ok( 'the tag loads once accepted', yes.google.length === 1 && yes.google[ 0 ].includes( 'G-TEST12345' ), yes.google.join() );
	const view = ( await events( p ) ).find( ( e ) => e[ 0 ] === 'view_item' );
	ok( 'view_item carries CAD', view && view[ 1 ].currency === 'CAD', JSON.stringify( await events( p ) ) );
	console.log( 'events:', JSON.stringify( await events( p ) ) );
	await browser.close();
	console.log( `\n${ passed } passed, ${ failed } failed` );
	process.exit( failed ? 1 : 0 );
} )().catch( ( e ) => {
	console.error( e );
	process.exit( 1 );
} );
