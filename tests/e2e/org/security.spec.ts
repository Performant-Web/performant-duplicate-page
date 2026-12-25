import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { securityProbe } from '../utils/debug-log';
import { submitLoginForm } from '../utils/login';
import { setPluginStatus } from '../utils/main-flow';

// Org pain suite, security (QUALITY §3, SPEC §13): every entry point of ours refuses anonymous users,
// subscribers and requests without a valid nonce, and nothing changes. An empty plugin has none. The
// PR that adds one (a REST route, an admin-ajax or admin-post action) lists it here and adds its
// refusals: anonymous, a subscriber with their own valid nonce, and the administrator with a missing
// or wrong one. tests/e2e/fixtures/security-probe.php lists our hooks and routes, and gives a user's
// own nonce for an action (`nonce_for`).
const REST: string[] = [];
const AJAX: string[] = [];
const ADMIN_POST: string[] = [ 'admin_post_perfdup_duplicate' ];

type Probe = { ajax: string[]; admin_post: string[]; rest: string[]; nonce: string };

test.describe( 'Org pain suite: our entry points', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		securityProbe( 'on' );
	} );

	test.afterAll( () => securityProbe( 'off' ) );

	test( 'are the ones this spec checks', async ( { page } ) => {
		const response = await page.request.get( '/wp-admin/admin-ajax.php?action=e2e_security_probe' );
		expect( response.status(), 'the security probe answers' ).toBe( 200 );
		const found = ( await response.json() ) as Probe;
		expect( found.rest, 'REST routes of ours (add them to this spec)' ).toEqual( REST );
		expect( found.ajax, 'admin-ajax actions of ours (add them to this spec)' ).toEqual( AJAX );
		expect( found.admin_post, 'admin-post actions of ours (add them to this spec)' ).toEqual( ADMIN_POST );
	} );

	test( 'perfdup_duplicate refuses anonymous, subscribers and bad nonces, and creates nothing', async ( { page, requestUtils, browser } ) => {
		// The newest page id, whatever the site's size: a copy would take a higher one.
		const newest = async () => {
			const pages = ( await requestUtils.rest( {
				path: '/wp/v2/pages',
				params: { status: 'any', per_page: 1, orderby: 'id', order: 'desc', _fields: 'id' },
			} ) ) as { id: number }[];
			return pages[ 0 ]?.id;
		};
		const created = await requestUtils.createPage( { title: 'Security page', status: 'publish' } );
		const url = ( nonce?: string ) =>
			`/wp-admin/admin-post.php?action=perfdup_duplicate&post=${ created.id }` + ( nonce ? `&_wpnonce=${ nonce }` : '' );
		const before = await newest();

		const nonceFor = async ( request: typeof page.request ) => {
			const res = await request.get( `/wp-admin/admin-ajax.php?action=e2e_security_probe&nonce_for=perfdup_duplicate_${ created.id }` );
			return ( ( await res.json() ) as Probe ).nonce;
		};
		const nonce = await nonceFor( page.request );

		// Administrator: missing and wrong nonce.
		for ( const bad of [ undefined, 'wrong' ] ) {
			const response = await page.request.get( url( bad ), { maxRedirects: 0 } );
			expect( response.status(), 'a missing or wrong nonce is refused' ).toBe( 403 );
		}

		// Subscriber: their own valid nonce, but they cannot edit the page.
		const subscriber = await requestUtils.createUser( {
			username: 'perfdup-subscriber',
			email: 'perfdup-subscriber@example.com',
			password: 'perfdup-subscriber-pass',
			roles: [ 'subscriber' ],
		} );
		const subscriberContext = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		try {
			const subscriberPage = await subscriberContext.newPage();
			await submitLoginForm( subscriberPage, 'perfdup-subscriber', 'perfdup-subscriber-pass' );
			const ownNonce = await nonceFor( subscriberContext.request );
			expect( ownNonce, 'the subscriber has a nonce of their own' ).not.toBe( '' );
			const refused = await subscriberContext.request.get( url( ownNonce ), { maxRedirects: 0 } );
			expect( refused.status(), 'a subscriber with a valid nonce is refused' ).toBe( 403 );
		} finally {
			await subscriberContext.close();
			await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/users/${ subscriber.id }`, params: { force: true, reassign: 1 } } );
		}

		// Anonymous: core's admin-post.php answers 400 when no admin_post_nopriv_<action> hook exists.
		const visitor = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const anonymous = await visitor.request.get( url( nonce ), { maxRedirects: 0 } );
		expect( anonymous.status(), 'anonymous gets a bad request' ).toBe( 400 );
		await visitor.close();

		expect( await newest(), 'nothing was created' ).toBe( before );
	} );
} );
