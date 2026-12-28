import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { execFileSync } from 'node:child_process';
import { mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { setPluginStatus } from './utils/main-flow';
import { clearDebugLog, ourLogLines, readDebugLog } from './utils/debug-log';

// The conflict set (SPEC §11): the plugins the SPEC names, each pinned to the version wordpress.org served
// when this spec was written. Raise a pin in SPEC §11 and here together.
const CONFLICT_SET = [
	{ slug: 'woocommerce', version: '11.4.1' },
	{ slug: 'elementor', version: '4.4.4' },
];
const ELEMENTOR_DATA = '[{"id":"a1b2c3d","elType":"section","settings":[],"elements":[]}]';

// WooCommerce and Elementor together need more than WordPress's 128M default under WP-CLI.
const MEMORY_FILE = join( mkdtempSync( join( tmpdir(), 'perfdup-conflict-' ) ), 'memory.php' );
writeFileSync( MEMORY_FILE, "<?php define( 'WP_MEMORY_LIMIT', '512M' );\n" );

type Made = { id: number; path: string };
const installedHere: string[] = [];
const made: Made[] = [];

/**
 * WP-CLI inside the site's folder (bin/check sets PERFDUP_WP_ROOT). Read results as the exit code, never
 * as printed output: `ok` is whether it succeeded, `out` is what it printed, for a failure message.
 */
function wp( command: string ): { ok: boolean; out: string } {
	try {
		const out = execFileSync( 'sh', [ '-c', `wp --require=${ MEMORY_FILE } ${ command } 2>&1` ], {
			encoding: 'utf8',
			cwd: process.env.PERFDUP_WP_ROOT,
		} );
		return { ok: true, out };
	} catch ( error ) {
		return { ok: false, out: String( ( error as { stdout?: string } ).stdout ?? error ) };
	}
}

// Whether the post's _elementor_data is the fixture (copy === 'original': equal to the original's).
function metaIs( id: number, sameAs: number ): boolean {
	const get = ( post: number ) => `get_post_meta( ${ post }, "_elementor_data", true )`;
	return wp( `eval 'exit( ${ get( id ) } !== "" && ${ get( id ) } === ${ get( sameAs ) } ? 0 : 1 );'` ).ok;
}

test.describe( 'F1 with the conflict set active', () => {
	test.setTimeout( 300_000 );

	test.beforeAll( () => {
		for ( const { slug, version } of CONFLICT_SET ) {
			if ( ! wp( `plugin is-installed ${ slug }` ).ok ) {
				const out = wp( `plugin install ${ slug } --version=${ version }` ).out;
				expect( wp( `plugin is-installed ${ slug }` ).ok, `${ slug } ${ version } could not be downloaded: ${ out }` ).toBe( true );
				installedHere.push( slug );
			}
			const activated = wp( `plugin activate ${ slug }` );
			expect( wp( `plugin is-active ${ slug }` ).ok, `${ slug } ${ version } is not active: ${ activated.out }` ).toBe( true );
		}
	} );

	test.afterAll( async ( { requestUtils } ) => {
		for ( const { path } of made.splice( 0 ) ) {
			await requestUtils.rest( { method: 'DELETE', path, params: { force: true } } ).catch( () => undefined );
		}
		for ( const { slug } of CONFLICT_SET.slice().reverse() ) {
			if ( installedHere.includes( slug ) ) {
				wp( `plugin deactivate ${ slug }` );
				wp( `plugin delete ${ slug }` );
			}
		}
	} );

	test.beforeEach( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		clearDebugLog();
	} );

	for ( const { type, rest, label } of [
		{ type: 'page', rest: 'pages', label: 'Pages' },
		{ type: 'product', rest: 'product', label: 'Products' },
	] as const ) {
		test( `duplicates from the ${ label } list`, async ( { admin, page, requestUtils } ) => {
			const title = `Conflict spec ${ type }`;
			const get = ( id: number ) =>
				requestUtils.rest< { status: string; slug: string; modified: string; title: { raw: string } } >( {
					method: 'GET',
					path: `/wp/v2/${ rest }/${ id }`,
					params: { context: 'edit' },
				} );

			const created = await requestUtils.rest< { id: number } >( {
				method: 'POST',
				path: `/wp/v2/${ rest }`,
				data: { title, status: 'publish' },
			} );
			const id = created.id;
			made.push( { id, path: `/wp/v2/${ rest }/${ id }` } );
			const added = wp( `post meta add ${ id } _elementor_data '${ ELEMENTOR_DATA }'` );
			expect( added.ok, `Elementor data was added: ${ added.out }` ).toBe( true );
			const before = await get( id );

			await admin.visitAdminPage( `edit.php?post_type=${ type }` );
			const row = page.locator( `#post-${ id }` );
			await row.hover();
			await row.locator( 'a[href*="action=perfdup_duplicate"]' ).click();
			await expect( page ).toHaveURL( /post\.php\?post=\d+&action=edit/ );

			const copyId = Number( new URL( page.url() ).searchParams.get( 'post' ) );
			expect( copyId ).not.toBe( id );
			made.push( { id: copyId, path: `/wp/v2/${ rest }/${ copyId }` } );

			const copy = await get( copyId );
			expect( copy.status ).toBe( 'draft' );
			expect( copy.title.raw ).toBe( `${ title } (Copy)` );
			expect( metaIs( copyId, id ), 'the copy has the original\'s Elementor data' ).toBe( true );

			const after = await get( id );
			expect( after.status ).toBe( before.status );
			expect( after.slug ).toBe( before.slug );
			expect( after.modified ).toBe( before.modified );
			expect( metaIs( id, id ), 'the original keeps its Elementor data' ).toBe( true );

			expect( ourLogLines( readDebugLog() ) ).toEqual( [] );
		} );
	}
} );
