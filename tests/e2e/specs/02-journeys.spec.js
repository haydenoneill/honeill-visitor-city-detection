// What people do with HONeill Visitor City Detection, from its readme: its database arrives through Visitor Country
// Detection, a site owner looks an address up and saves the options, an editor adds locations and puts the blocks on
// a page, and visitors in different places each see their own version of it. Then the same site without Visitor
// Country Detection. This file is this plugin's own; the other specs are shared. It runs before them, so the screens
// they check have something on them.
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const AxeBuilder = require( '@axe-core/playwright' ).default;
const { test, expect, plugin, dir, wp, signIn } = require( '../support/site' );

const country = 'honeill-visitor-country-detection';
const screen = `/wp-admin/options-general.php?page=${ country }`;
const rest = '/index.php?rest_route=/honeill-visitor-city-detection/v1/location';

// Visitors, by the address their request comes from: maxmind.php says where each one is. The web server here is on
// this machine, so Visitor Country Detection reads it as the site's own proxy and believes what it adds.
const newcastle = { 'X-Forwarded-For': '81.2.69.160' };
const glasgow = { 'X-Forwarded-For': '203.0.113.7' };

/** The page the editor makes below. */
let address = '';

test.beforeAll( () => {
	fs.copyFileSync( path.join( __dirname, '../maxmind.php' ), path.join( dir, 'site/wp-content/mu-plugins/honeill-e2e-maxmind.php' ) );
	wp( 'honeill-country', 'update' );
} );

test( 'the City database is downloaded through Visitor Country Detection, and the City tab looks an address up', async ( { page } ) => {
	await signIn( page, 'administrator' );
	await page.goto( screen + '&tab=city' );
	await expect( page.locator( '#wpbody-content' ) ).toContainText( 'The City database is installed.' );

	await page.fill( '#honeill-city-ip', '81.2.69.160' );
	await page.click( '#honeill-city-lookup' );
	const result = page.locator( '#honeill-city-lookup-result' );
	await expect( result ).toBeFocused();
	await expect( result.locator( 'td' ) ).toHaveText( [ 'Newcastle upon Tyne', 'England (ENG)', 'NE1', 'Somewhere within 20 km of 54.9738, -1.6132', 'Europe/London' ] );

	await page.fill( '#honeill-city-ip', 'not an address' );
	await page.click( '#honeill-city-lookup' );
	await expect( page.locator( '.notice-error' ) ).toContainText( 'That isn\'t a valid IPv4 or IPv6 address.' );
} );

test( 'lookups that fail are logged once an hour, without the address', async ( { page } ) => {
	await signIn( page, 'administrator' );
	await page.goto( screen + '&tab=city' );
	for ( const ip of [ '2001:db8::1', '2001:db8::2' ] ) {
		await page.fill( '#honeill-city-ip', ip );
		await page.click( '#honeill-city-lookup' );
		await expect( page.locator( '#honeill-city-lookup-result caption' ) ).toHaveText( ip );
		await expect( page.locator( '#honeill-city-lookup-result td' ).first() ).toHaveText( '—' );
	}

	await page.goto( screen + '&tab=logs' );
	const log = await page.locator( '#honeill-city-log-export' ).inputValue();
	expect( log ).toContain( 'Error looking up [IP address].' );
	expect( log.match( /lookup_failed/g ) ).toHaveLength( 1 );
	expect( await page.content() ).not.toContain( '2001:db8' );
} );

test( 'the options and the logging level are saved, and still there when the tab is opened again', async ( { page } ) => {
	await signIn( page, 'administrator' );
	await page.goto( screen + '&tab=city' );
	await page.check( 'input[name="cloudflare"]' );
	await page.check( 'input[name="track"]' );
	await page.click( '#honeill-city-save' );
	await expect( page.locator( '.notice-success' ) ).toContainText( 'Settings saved.' );
	await page.goto( screen + '&tab=city' );
	await expect( page.locator( 'input[name="cloudflare"]' ) ).toBeChecked();
	await expect( page.locator( 'input[name="track"]' ) ).toBeChecked();

	await page.goto( screen + '&tab=logs' );
	await page.selectOption( '#honeill-city-log-level', { label: 'Everything (debug, switches off after 24 hours)' } );
	await page.click( '#honeill-city-log-save' );
	await expect( page.locator( '.notice-success' ) ).toContainText( 'Logging level saved.' );
	await expect( page.locator( '#honeill-city-log-level' ) ).toHaveValue( '4' );
} );

test( 'an editor adds locations, and one without coordinates is marked as not shown', async ( { page } ) => {
	await signIn( page, 'editor' );
	// Editors can't open Settings, where administrators find Locations, so it is in their menu.
	await page.goto( '/wp-admin/' );
	await page.locator( '#adminmenu' ).getByRole( 'link', { name: 'Locations' } ).first().click();
	await expect( page.locator( 'h1' ) ).toHaveText( 'Locations' );
	await expect( page.locator( '.nav-tab' ), 'tabs an editor may not open' ).toHaveCount( 0 );
	for ( const [ name, latitude, longitude ] of [ [ 'Glasgow shop', '55.8609', '-4.2514' ], [ 'Newcastle shop', '54.9714', '-1.6174' ] ] ) {
		await page.goto( '/wp-admin/post-new.php?post_type=honeill_city_loc' );
		// WordPress ignores a click on Publish while it autosaves a title that has just been typed.
		await page.evaluate( () => window.wp.autosave.server.suspend() );
		await page.fill( '#title', name );
		await page.fill( '#honeill-city-address', '1 High Street' );
		await page.fill( '#honeill-city-lat', latitude );
		await page.fill( '#honeill-city-lng', longitude );
		await page.click( '#publish' );
		await expect( page.locator( '#message' ) ).toContainText( 'Location published.' );
	}
	wp( 'post', 'create', '--post_type=honeill_city_loc', '--post_title=New shop', '--post_status=publish' );

	await page.goto( '/wp-admin/edit.php?post_type=honeill_city_loc' );
	const coordinates = ( name ) => page.locator( 'tr', { hasText: name } ).locator( '.column-honeill_city_coordinates' );
	await expect( coordinates( 'Newcastle shop' ) ).toHaveText( '54.9714, -1.6174' );
	await expect( coordinates( 'New shop' ) ).toHaveText( 'Missing: not shown to visitors' );

	await signIn( page, 'administrator' );
	await page.goto( screen + '&tab=locations' );
	await expect( page.locator( '.nav-tab-active' ) ).toHaveText( 'Locations' );
	await expect( page.locator( '#adminmenu > li' ).filter( { hasText: 'Locations' } ), 'one way in is enough' ).toHaveCount( 0 );
} );

test( 'an editor puts both blocks and the shortcode on a page in the block editor', async ( { page } ) => {
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	await signIn( page, 'editor' );
	await page.goto( '/wp-admin/post-new.php?post_type=page' );
	await page.waitForFunction( () => window.wp?.blocks?.getBlockType( 'honeill-city/nearest-location' ) && window.wp.data.select( 'core/editor' ).getCurrentPostId() );
	await page.evaluate( () => {
		const { createBlock } = window.wp.blocks;
		const { dispatch } = window.wp.data;
		const text = ( content ) => [ createBlock( 'core/paragraph', { content } ) ];
		const offer = createBlock( 'honeill-city/show-for-location', { regions: 'Scotland', label: 'scottish-offer' }, text( 'Scottish offer' ) );
		dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false );
		dispatch( 'core/editor' ).editPost( { title: 'Find us', status: 'publish' } );
		dispatch( 'core/block-editor' ).insertBlocks( [
			offer,
			createBlock( 'honeill-city/show-for-location', { mode: 'hide', regions: 'SCT' }, text( 'Everyone else' ) ),
			createBlock( 'core/shortcode', { text: '[honeill_location cities="newcastle upon tyne"]Local offer[/honeill_location]' } ),
			createBlock( 'honeill-city/nearest-location' ),
		] );
		dispatch( 'core/block-editor' ).selectBlock( offer.clientId );
		dispatch( 'core/interface' ).enableComplementaryArea( 'core', 'edit-post/block' );
	} );

	// Changing a setting in the sidebar changes what the block says about itself.
	const offer = page.frameLocator( 'iframe[name="editor-canvas"]' ).locator( '.honeill-city-show-editor' ).first();
	await expect( offer ).toContainText( 'Only shown to visitors in: Scotland' );
	await page.getByLabel( 'Countries', { exact: true } ).fill( 'United Kingdom' );
	await expect( offer ).toContainText( 'This matches nobody: United Kingdom.' );
	await expect( page.getByLabel( 'Countries', { exact: true } ) ).toHaveAccessibleDescription( /^This matches nobody: United Kingdom\./ );
	await page.getByLabel( 'Countries', { exact: true } ).fill( 'UK' );
	await expect( offer ).toContainText( 'Only shown to visitors in: UK · Scotland' );

	const id = await page.evaluate( async () => {
		await window.wp.data.dispatch( 'core/editor' ).savePost();
		return window.wp.data.select( 'core/editor' ).getCurrentPostId();
	} );
	expect( wp( 'post', 'get', String( id ), '--field=post_status' ) ).toBe( 'publish' );
	expect( errors ).toEqual( [] );
	address = '/?page_id=' + id;
} );

test( 'each visitor sees the version for where they are, from HTML that is the same for everyone', async ( { browser } ) => {
	const served = [];
	for ( const visitor of [
		{ from: glasgow, sees: [ 'Scottish offer' ], not: [ 'Everyone else', 'Local offer' ], nearest: [ /Glasgow shop/, /Newcastle shop/ ], events: [ { event: 'vcd_location_variant_shown', variant: 'scottish-offer' } ] },
		{ from: newcastle, sees: [ 'Everyone else', 'Local offer' ], not: [ 'Scottish offer' ], nearest: [ /Newcastle shop/, /Glasgow shop/ ], events: [] },
	] ) {
		const context = await browser.newContext( { extraHTTPHeaders: visitor.from } );
		const page = await context.newPage();
		served.push( await ( await page.goto( address ) ).text() );

		await expect( page.locator( '.honeill-city-nearest [role="status"]' ) ).toHaveText( 'Sorted by distance from your approximate location.' );
		await expect( page.locator( '.honeill-city-nearest li' ) ).toHaveText( visitor.nearest );
		await expect( page.locator( '.honeill-city-nearest li' ).first() ).toContainText( 'Nearest to you' );
		for ( const text of visitor.sees ) {
			await expect( page.getByText( text, { exact: true } ) ).toBeVisible();
		}
		for ( const text of visitor.not ) {
			await expect( page.getByText( text, { exact: true } ) ).toBeHidden();
		}
		expect( await page.evaluate( () => window.dataLayer || [] ) ).toEqual( visitor.events );
		// The readme says what their browser keeps: this, no cookie and nothing else. (Keys that start with "wp" are WordPress's.)
		const kept = await page.evaluate( () => [ ...Object.keys( sessionStorage ), ...Object.keys( localStorage ) ].filter( ( key ) => ! key.startsWith( 'wp' ) ) );
		expect( kept ).toEqual( [ 'honeillCity' ] );
		expect( await context.cookies() ).toEqual( [] );
		expect( ( await new AxeBuilder( { page } ).include( '.honeill-city-nearest' ).analyze() ).violations ).toEqual( [] );
		await context.close();
	}
	expect( served[ 0 ] ).toContain( 'Scottish offer' );
	expect( served[ 1 ] ).toBe( served[ 0 ] );
} );

test( 'without JavaScript, "show" content stays hidden, and "hide" content and the locations are there', async ( { browser } ) => {
	const context = await browser.newContext( { javaScriptEnabled: false, extraHTTPHeaders: glasgow } );
	const page = await context.newPage();
	await page.goto( address );
	await expect( page.getByText( 'Everyone else', { exact: true } ) ).toBeVisible();
	await expect( page.getByText( 'Scottish offer', { exact: true } ) ).toBeHidden();
	await expect( page.locator( '.honeill-city-nearest li' ) ).toHaveCount( 2 );
	await context.close();
} );

test( 'where a visitor is may never be cached, and Cloudflare is believed about it only when the request came through Cloudflare', async ( { request } ) => {
	const city = async ( headers ) => {
		const response = await request.get( rest, { headers: { 'CF-IPCity': 'Leeds', ...headers } } );
		expect( response.headers()[ 'cache-control' ] ).toContain( 'no-store' );
		return ( await response.json() ).city;
	};
	expect( await city( newcastle ), 'the header came from the visitor' ).toBe( 'Newcastle upon Tyne' );
	expect( await city( { 'X-Forwarded-For': '81.2.69.160, 173.245.48.1' } ), 'the header came from Cloudflare' ).toBe( 'Leeds' );
} );

test( 'even with everything recorded, the log never says who visited or where they were', async () => {
	const log = wp( 'honeill-city', 'log', '--limit=1000' );
	expect( log ).toContain( '{"found_city":true}' );
	expect( log ).not.toMatch( /81\.2\.69|203\.0\.113|Newcastle|Glasgow|Leeds/ );
} );

test.describe( 'without Visitor Country Detection', () => {
	const folder = path.join( dir, 'site/wp-content/plugins', country );
	const away = path.join( dir, country );

	/** The add-on says what it needs, where that can be acted on, and the site carries on. */
	async function standsAside( page ) {
		const notice = page.locator( '.notice-error', { hasText: 'needs HONeill Visitor Country Detection 1.10.0 or later' } );
		await page.goto( '/wp-admin/plugins.php' );
		await expect( notice ).toBeVisible();
		await page.goto( '/wp-admin/' );
		await expect( notice ).toHaveCount( 0 );
		expect( wp( 'eval', 'echo honeill_city_site_health()["status"];' ) ).toBe( 'critical' );
		expect( ( await page.request.get( rest ) ).status() ).toBe( 404 );
		// Visitors get what somebody whose place isn't known gets: nothing meant for one place, and no shortcode as text.
		expect( ( await page.goto( address ) ).status() ).toBe( 200 );
		await expect( page.getByText( 'Everyone else', { exact: true } ) ).toBeVisible();
		await expect( page.getByText( 'Scottish offer', { exact: true } ) ).toBeHidden();
		await expect( page.getByText( 'Local offer', { exact: true } ) ).toBeHidden();
		await expect( page.locator( 'body' ) ).not.toContainText( 'honeill_location' );
		await expect( page.locator( '.honeill-city-nearest li' ) ).toHaveCount( 2 );

		// The tab that led to the locations has gone with the screen it was on, so they are in the menu.
		await page.goto( '/wp-admin/' );
		await page.locator( '#adminmenu' ).getByRole( 'link', { name: 'Locations' } ).first().click();
		await expect( page.locator( 'h1' ) ).toHaveText( 'Locations' );
		await expect( page.locator( '.nav-tab' ) ).toHaveCount( 0 );
	}

	test.beforeEach( async ( { page } ) => {
		await signIn( page, 'administrator' );
	} );

	test.afterEach( () => {
		if ( fs.existsSync( away ) ) {
			fs.renameSync( away, folder );
		}
		wp( 'plugin', 'activate', country );
		wp( 'honeill-country', 'update' );
	} );

	test( 'switched off, the add-on says so and stands aside', async ( { page } ) => {
		wp( 'plugin', 'deactivate', country );
		await standsAside( page );
	} );

	test( 'deleted, the same', async ( { page } ) => {
		fs.renameSync( folder, away );
		await standsAside( page );
	} );

	test( 'and carries on by itself once it is back', async ( { page } ) => {
		await page.goto( screen + '&tab=city' );
		await expect( page.locator( '#wpbody-content' ) ).toContainText( 'The City database is installed.' );
	} );
} );

test( 'switching the add-on off brings the Country database back, and on again the City one', async () => {
	for ( const [ change, edition ] of [ [ 'deactivate', 'GeoLite2-Country' ], [ 'activate', 'GeoLite2-City' ] ] ) {
		wp( 'eval', 'wp_clear_scheduled_hook( "honeill_vcd_switch" );' );
		wp( 'plugin', change, plugin.slug );
		// By name, which fails when the add-on has not asked for it. "--due-now" would skip everything, and say so only
		// in a warning, for a minute after WordPress last ran its own cron.
		wp( 'cron', 'event', 'run', 'honeill_vcd_switch' );
		expect( wp( 'eval', 'echo honeill_vcd_installed_edition();' ), 'after: plugin ' + change ).toBe( edition );
	}
} );
