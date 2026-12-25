import { test, expect } from '@wordpress/e2e-test-utils-playwright';

const PLUGIN = 'performant-duplicate-page/performant-duplicate-page';

// F1, the main flow: Pages → hover a published page → Duplicate → the editor opens on a new draft, and the
// original stays published (SPEC §8 F1).
test.describe( 'Duplicate from the pages list', () => {
	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: 'active' } } );
	} );

	test( 'opens the editor on a draft titled "<title> (Copy)" and leaves the original published', async ( {
		admin,
		page,
		requestUtils,
	} ) => {
		const title = `Duplicate spec ${ Date.now() }`;
		const original = await requestUtils.createPage( { title, content: 'Original.', status: 'publish' } );

		await admin.visitAdminPage( 'edit.php?post_type=page' );
		const row = page.locator( `#post-${ original.id }` );
		await row.hover();
		// The row's title is also a link; the row action is the one whose href runs the duplicate action.
		await row.locator( 'a[href*="action=perfdup_duplicate"]' ).click();

		await expect( page ).toHaveURL( /post\.php\?post=\d+&action=edit/ );
		await expect( page.locator( '#editor' ) ).toBeVisible();

		const copyId = Number( new URL( page.url() ).searchParams.get( 'post' ) );
		const copy = await requestUtils.rest( {
			method: 'GET',
			path: `/wp/v2/pages/${ copyId }?context=edit`,
		} );
		expect( copy.status ).toBe( 'draft' );
		expect( copy.title.raw ).toBe( `${ title } (Copy)` );

		const kept = await requestUtils.rest( {
			method: 'GET',
			path: `/wp/v2/pages/${ original.id }?context=edit`,
		} );
		expect( kept.status ).toBe( 'publish' );
	} );
} );
