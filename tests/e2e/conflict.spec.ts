import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { setPluginStatus } from './utils/main-flow';
import { execFileSync } from 'node:child_process';
import { mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { clearDebugLog, ourLogLines, readDebugLog } from './utils/debug-log';

// WooCommerce and Elementor together need more than WordPress's 128M default under WP-CLI.
const MEMORY_FILE = join( mkdtempSync( join( tmpdir(), 'perfdup-conflict-' ) ), 'memory.php' );
writeFileSync( MEMORY_FILE, "<?php define( 'WP_MEMORY_LIMIT', '512M' );\n" );

// WP-CLI inside the site's folder (bin/check sets PERFDUP_WP_ROOT). Unlike utils' wpCli it keeps stderr, so a
// failure says why. With allowFail, a failing command returns its output instead of throwing.
function wpCli( command: string, allowFail = false ): string {
	try {
		return execFileSync( 'sh', [ '-c', `wp --require=${ MEMORY_FILE } ${ command } 2>&1` ], {
			encoding: 'utf8',
			cwd: process.env.PERFDUP_WP_ROOT,
		} );
	} catch ( error ) {
		const out = String( ( error as { stdout?: string } ).stdout ?? error );
		if ( allowFail ) {
			return out;
		}
		throw new Error( `wp ${ command } failed: ${ out }` );
	}
}

// The conflict set (SPEC §11): the plugins the SPEC names, each pinned to the version wordpress.org served
// when this spec was written. Raise a pin in SPEC §11 and here together.
const CONFLICT_SET = [
	{ slug: 'woocommerce', version: '11.4.1' },
	{ slug: 'elementor', version: '4.4.4' },
];
const ELEMENTOR_DATA = '[{"id":"a1b2c3d","elType":"section","settings":[],"elements":[]}]';

const installedHere: string[] = [];
const madeIds: number[] = [];

function activeSlugs(): string[] {
	return wpCli( 'plugin list --status=active --field=name' ).split( '\n' ).map( ( s ) => s.trim() ).filter( Boolean );
}

function installedSlugs(): string[] {
	return wpCli( 'plugin list --field=name' ).split( '\n' ).map( ( s ) => s.trim() ).filter( Boolean );
}

function makePost( type: 'page' | 'product', title: string ): number {
	const id = Number( wpCli( `post create --post_type=${ type } --post_status=publish --post_title='${ title }' --porcelain` ).trim() );
	expect( id, `${ type } was created` ).toBeGreaterThan( 0 );
	madeIds.push( id );
	wpCli( `post meta add ${ id } _elementor_data '${ ELEMENTOR_DATA }'` );
	return id;
}

const field = ( id: number, name: string ) => wpCli( `post get ${ id } --field=${ name }` ).trim();
const meta = ( id: number ) => wpCli( `post meta get ${ id } _elementor_data` ).trim();

test.describe( 'F1 with the conflict set active', () => {
	test.setTimeout( 300_000 );

	test.beforeAll( () => {
		for ( const { slug, version } of CONFLICT_SET ) {
			if ( ! installedSlugs().includes( slug ) ) {
				const out = wpCli( `plugin install ${ slug } --version=${ version }`, true );
				expect( installedSlugs(), `${ slug } ${ version } could not be downloaded: ${ out }` ).toContain( slug );
				installedHere.push( slug );
			}
			wpCli( `plugin activate ${ slug }` );
			expect( activeSlugs(), `${ slug } ${ version } is not active` ).toContain( slug );
		}
	} );

	test.afterAll( () => {
		for ( const id of madeIds.splice( 0 ) ) {
			wpCli( `post delete ${ id } --force`, true );
		}
		for ( const { slug } of CONFLICT_SET.slice().reverse() ) {
			if ( installedHere.includes( slug ) ) {
				wpCli( `plugin deactivate ${ slug }`, true );
				wpCli( `plugin delete ${ slug }`, true );
			}
		}
	} );

	test.beforeEach( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		clearDebugLog();
	} );

	for ( const { type, label } of [
		{ type: 'page', label: 'Pages' },
		{ type: 'product', label: 'Products' },
	] as const ) {
		test( `duplicates from the ${ label } list`, async ( { admin, page } ) => {
			const title = `Conflict spec ${ type }`;
			const id = makePost( type, title );
			const before = { status: field( id, 'post_status' ), name: field( id, 'post_name' ), modified: field( id, 'post_modified' ) };

			await admin.visitAdminPage( `edit.php?post_type=${ type }` );
			const row = page.locator( `#post-${ id }` );
			await row.hover();
			await row.locator( 'a[href*="action=perfdup_duplicate"]' ).click();
			await expect( page ).toHaveURL( /post\.php\?post=\d+&action=edit/ );

			const copyId = Number( new URL( page.url() ).searchParams.get( 'post' ) );
			expect( copyId ).not.toBe( id );
			madeIds.push( copyId );

			expect( field( copyId, 'post_status' ) ).toBe( 'draft' );
			expect( field( copyId, 'post_title' ) ).toBe( `${ title } (Copy)` );
			expect( meta( copyId ) ).toBe( ELEMENTOR_DATA );

			expect( field( id, 'post_status' ) ).toBe( before.status );
			expect( field( id, 'post_name' ) ).toBe( before.name );
			expect( field( id, 'post_modified' ) ).toBe( before.modified );
			expect( meta( id ) ).toBe( ELEMENTOR_DATA );

			expect( ourLogLines( readDebugLog() ) ).toEqual( [] );
		} );
	}
} );

