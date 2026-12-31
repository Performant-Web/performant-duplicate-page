import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';
import { wpCli } from './utils/debug-log';

const PLUGIN = 'performant-duplicate-page/performant-duplicate-page';

// Fixed title keeps the fixture deterministic (QUALITY §8.1 item 4). The copy is found by id, never by title.
const POST_TITLE = 'Settings spec original';
const SUFFIX = 'v2';

// F9 and F10 (SPEC §8): Settings → Duplicate Page sets the suffix and status of the copy; the admin bar's
// "Copy to a new draft" makes it. Refusals, other post types and the setting off are proved in PHPUnit.
test.describe( 'Settings: suffix and status reach the admin-bar copy', () => {
	const made: string[] = [];

	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: 'active' } } );
	} );

	test.afterEach( async ( { requestUtils } ) => {
		for ( const path of made.splice( 0 ) ) {
			await requestUtils.rest( { method: 'DELETE', path, params: { force: true } } );
		}
	} );

	// Restores the defaults so other specs see today's settings: the option is deleted, and the plugin
	// reads its defaults when it is missing.
	test.afterAll( () => {
		wpCli( 'option delete perfdup_settings' );
	} );

	test( 'the saved suffix and status apply to a copy made from the admin bar', async ( {
		admin,
		page,
		requestUtils,
	} ) => {
		// Settings → Duplicate Page: set the suffix to "v2" and the status to Pending review, then save.
		await admin.visitAdminPage( 'options-general.php', 'page=perfdup-settings' );
		await page.locator( '#perfdup-suffix' ).fill( SUFFIX );
		await page.getByRole( 'radio', { name: 'Pending review' } ).check();
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.locator( '#setting-error-settings_updated' ) ).toContainText( 'Settings saved.' );

		// A published post, viewed on the front end, where the admin bar offers the copy.
		const original = await requestUtils.createPost( { title: POST_TITLE, content: 'Original.', status: 'publish' } );
		made.push( `/wp/v2/posts/${ original.id }` );
		await page.goto( original.link );
		await page.locator( '#wp-admin-bar-perfdup-copy a' ).click();

		// The editor opens on the new post, not the original.
		await expect( page ).toHaveURL( /post\.php\?post=\d+&action=edit/ );
		const copyId = Number( new URL( page.url() ).searchParams.get( 'post' ) );
		expect( copyId ).not.toBe( original.id );
		made.push( `/wp/v2/posts/${ copyId }` );

		const copy = await requestUtils.rest( { method: 'GET', path: `/wp/v2/posts/${ copyId }`, params: { context: 'edit' } } );
		expect( copy.title.raw ).toBe( `${ POST_TITLE } ${ SUFFIX }` );
		expect( copy.status ).toBe( 'pending' );
	} );
} );
