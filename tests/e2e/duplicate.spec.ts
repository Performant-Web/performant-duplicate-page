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

// F2: block editor → Options menu → Duplicate → the editor opens on a new draft (SPEC §8 F2).
test.describe( 'Duplicate from the block editor', () => {
	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: 'active' } } );
	} );

	test( 'the Options menu entry copies the saved post, not unsaved editor edits', async ( {
		admin,
		editor,
		page,
		requestUtils,
	} ) => {
		const title = `Editor duplicate spec ${ Date.now() }`;
		const original = await requestUtils.createPost( { title, content: 'Original.', status: 'publish' } );

		await admin.editPost( original.id );
		await editor.setPreferences( 'core/edit-post', { welcomeGuide: false, fullscreenMode: false } );
		// An unsaved edit: the copy must carry the saved title, not this one (SPEC §8 F2).
		await editor.canvas.locator( 'h1.editor-post-title' ).click();
		await page.keyboard.press( 'End' );
		await page.keyboard.type( ' edited' );
		await expect( editor.canvas.locator( 'h1.editor-post-title' ) ).toContainText( 'edited' );
		// Navigating away with unsaved changes shows WordPress's own "leave site?" prompt; accept it.
		page.once( 'dialog', ( dialog ) => dialog.accept() );
		await page.getByRole( 'button', { name: 'Options' } ).click();
		// WordPress 7.2 lists plugin entries in the menu's "Panels" submenu; earlier versions list them directly.
		const entry = page.getByRole( 'menuitem', { name: 'Duplicate', exact: true } );
		const panels = page.getByRole( 'menuitem', { name: 'Panels', exact: true } );
		if ( await panels.isVisible() ) {
			await panels.click();
		}
		await entry.click();

		await expect( page ).toHaveURL( /post\.php\?post=\d+&action=edit/ );
		const copyId = Number( new URL( page.url() ).searchParams.get( 'post' ) );
		expect( copyId ).not.toBe( original.id );

		const copy = await requestUtils.rest( { method: 'GET', path: `/wp/v2/posts/${ copyId }?context=edit` } );
		expect( copy.status ).toBe( 'draft' );
		expect( copy.title.raw ).toBe( `${ title } (Copy)` );
		expect( copy.content.raw ).toContain( 'Original.' );

		const kept = await requestUtils.rest( { method: 'GET', path: `/wp/v2/posts/${ original.id }?context=edit` } );
		expect( kept.title.raw ).toBe( title );
	} );
} );
