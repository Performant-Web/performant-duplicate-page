import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

const PLUGIN = 'performant-duplicate-page/performant-duplicate-page';

// Fixed titles keep the fixture deterministic (QUALITY §8.1 item 4). Rows and copies are found by id; the titles
// are only used to find leftovers after the test.
const TITLE_ONE = 'Bulk duplicate spec original one';
const TITLE_TWO = 'Bulk duplicate spec original two';

// Deletes what the test made, by id, then checks that no post with one of the fixed titles is left, in any status.
async function cleanUp( requestUtils: RequestUtils, made: string[] ) {
	for ( const path of made.splice( 0 ) ) {
		await requestUtils.rest( { method: 'DELETE', path, params: { force: true } } );
	}
	for ( const title of [ TITLE_ONE, TITLE_TWO ] ) {
		const left = await requestUtils.rest( {
			method: 'GET',
			path: '/wp/v2/posts',
			params: { search: title, status: 'any', per_page: 100 },
		} );
		for ( const post of left ) {
			await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/posts/${ post.id }`, params: { force: true } } );
		}
	}
	const remaining = await requestUtils.rest( {
		method: 'GET',
		path: '/wp/v2/posts',
		params: { search: 'Bulk duplicate spec original', status: 'any', per_page: 100 },
	} );
	expect( remaining ).toHaveLength( 0 );
}

// F7, the bulk flow: tick two published posts, choose "Duplicate" in Bulk Actions, apply, and land on the list of
// drafts with one draft per ticked post. The originals stay published (SPEC §8 F7).
test.describe( 'Bulk duplicate from the posts list', () => {
	const made: string[] = [];

	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: 'active' } } );
	} );

	test.afterEach( async ( { requestUtils } ) => {
		await cleanUp( requestUtils, made );
	} );

	test( 'two ticked posts become two drafts in the list and the originals stay published', async ( {
		admin,
		page,
		requestUtils,
	} ) => {
		const one = await requestUtils.createPost( { title: TITLE_ONE, content: 'First original.', status: 'publish' } );
		made.push( `/wp/v2/posts/${ one.id }` );
		const two = await requestUtils.createPost( { title: TITLE_TWO, content: 'Second original.', status: 'publish' } );
		made.push( `/wp/v2/posts/${ two.id }` );

		await admin.visitAdminPage( 'edit.php?post_type=post' );
		await page.locator( `#cb-select-${ one.id }` ).check();
		await page.locator( `#cb-select-${ two.id }` ).check();
		await page.locator( '#bulk-action-selector-top' ).selectOption( 'perfdup_duplicate' );
		await page.locator( '#doaction' ).click();

		// The handler redirects to the list filtered to drafts (SPEC §8 F7).
		await expect( page ).toHaveURL( /post_status=draft/ );

		const copies = await requestUtils.rest( {
			method: 'GET',
			path: '/wp/v2/posts',
			params: { status: 'draft', search: 'Bulk duplicate spec original', context: 'edit', per_page: 100 },
		} );
		expect( copies ).toHaveLength( 2 );
		for ( const copy of copies ) {
			made.push( `/wp/v2/posts/${ copy.id }` );
		}
		expect( copies.map( ( copy: { title: { raw: string } } ) => copy.title.raw ).sort() ).toEqual(
			[ `${ TITLE_ONE } (Copy)`, `${ TITLE_TWO } (Copy)` ].sort()
		);

		for ( const copy of copies ) {
			const row = page.locator( `#post-${ copy.id }` );
			await expect( row ).toBeVisible();
			// The row's state: WordPress marks a draft row with the status-draft class (the list hides the status column).
			await expect( row ).toHaveClass( /status-draft/ );
			await expect( row ).toContainText( `${ copy.title.raw }` );
		}

		// The plugin adds no notice to the list (SPEC §7, §6.5).
		await expect( page.locator( '.notice' ).filter( { hasText: /copy|duplicat/i } ) ).toHaveCount( 0 );

		for ( const original of [ one, two ] ) {
			const kept = await requestUtils.rest( {
				method: 'GET',
				path: `/wp/v2/posts/${ original.id }`,
				params: { context: 'edit' },
			} );
			expect( kept.status ).toBe( 'publish' );
		}
	} );
} );
