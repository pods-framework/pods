import fs from 'fs';
import path from 'path';
import type { Page } from '@playwright/test';
import { getLocalConfig } from './config';
import type { JourneyState } from './journey-state';

/*
 * Normalize Pods versions like 2.9.19.7 / 3.3.9.6-a-1 down to comparable
 * numeric segments (major.minor.patch[+extra numeric parts]).
 */
export function normalizePodsVersion( version: string ): number[] {
	const cleaned = String( version )
		.trim()
		.replace( /^v/i, '' )
		.split( /[-+]/ )[ 0 ]
		.replace( /[^0-9.]+/g, '.' )
		.replace( /\.+/g, '.' )
		.replace( /^\.|\.$/g, '' );

	if ( ! cleaned ) {
		return [ 0 ];
	}

	return cleaned.split( '.' ).map( ( part ) => {
		const n = Number.parseInt( part, 10 );
		return Number.isFinite( n ) ? n : 0;
	} );
}

export function versionCompare( a: string, b: string ): number {
	const left = normalizePodsVersion( a );
	const right = normalizePodsVersion( b );
	const len = Math.max( left.length, right.length );

	for ( let i = 0; i < len; i += 1 ) {
		const l = left[ i ] ?? 0;
		const r = right[ i ] ?? 0;
		if ( l > r ) {
			return 1;
		}
		if ( l < r ) {
			return -1;
		}
	}

	return 0;
}

export function podsVersionAtLeast( version: string, minimum: string ): boolean {
	return versionCompare( version, minimum ) >= 0;
}

export function supportsRelatedItemListBlock( state: Pick<JourneyState, 'podsVersion'> ): boolean {
	return podsVersionAtLeast( state.podsVersion, '3.2.0' );
}

export function supportsPodsDfvApi( state: Pick<JourneyState, 'podsVersion'> ): boolean {
	return podsVersionAtLeast( state.podsVersion, '3.0.0' );
}

function parsePodsVersionFromInitPhp( initPhpPath: string ): string | null {
	if ( ! fs.existsSync( initPhpPath ) ) {
		return null;
	}

	const contents = fs.readFileSync( initPhpPath, 'utf8' );
	const match = contents.match( /define\s*\(\s*['"]PODS_VERSION['"]\s*,\s*['"]([^'"]+)['"]\s*\)/ );
	return match?.[ 1 ]?.trim() || null;
}

function parseVersionFromPluginRowText( text: string ): string | null {
	const match = text.match( /\bVersion\s*([0-9]+(?:\.[0-9A-Za-z]+)*)/i );
	return match?.[ 1 ]?.trim() || null;
}

function parsePluginBasenameFromRow( href: string | null ): string | null {
	if ( ! href ) {
		return null;
	}

	try {
		const url = new URL( href, 'http://localhost' );
		const plugin = url.searchParams.get( 'plugin' );
		return plugin ? decodeURIComponent( plugin ) : null;
	} catch {
		const match = href.match( /[?&]plugin=([^&]+)/ );
		return match ? decodeURIComponent( match[ 1 ] ) : null;
	}
}

async function detectFromPluginsScreen( page: Page ): Promise<{ version: string | null; pluginFile: string | null }> {
	await page.goto( '/wp-admin/plugins.php', { waitUntil: 'domcontentloaded' } );

	const rows = page.locator( '#the-list > tr.active, table.plugins tr.active' );
	const count = await rows.count();

	for ( let i = 0; i < count; i += 1 ) {
		const row = rows.nth( i );
		const name = ( await row.locator( '.plugin-title strong, strong' ).first().innerText().catch( () => '' ) ).trim();
		if ( ! /^Pods(?:\s+Framework)?$/i.test( name ) && ! /^Pods$/i.test( name ) ) {
			/*
			 * Some installs label the plugin simply "Pods".
			 */
			if ( ! /pods/i.test( name ) || /gravity|beaver|facet|seo|alternative|network/i.test( name ) ) {
				continue;
			}
			if ( ! /^Pods\b/i.test( name ) ) {
				continue;
			}
		}

		const rowText = await row.innerText();
		const version = parseVersionFromPluginRowText( rowText );
		const actionHref = await row.locator( 'a[href*="plugin="]' ).first().getAttribute( 'href' ).catch( () => null );
		const pluginFile = parsePluginBasenameFromRow( actionHref );

		return { version, pluginFile };
	}

	return { version: null, pluginFile: null };
}

function detectFromPluginFile( pluginFile: string | null ): string | null {
	if ( ! pluginFile ) {
		return null;
	}

	const wordpressRoot = getLocalConfig().wordpressRoot;
	const pluginDir = path.dirname( pluginFile );
	const initPhp = path.join( wordpressRoot, 'wp-content', 'plugins', pluginDir, 'init.php' );
	return parsePodsVersionFromInitPhp( initPhp );
}

export async function detectActivePodsVersion( page: Page ): Promise<string> {
	const envVersion = process.env.E2E_PODS_VERSION?.trim();
	if ( envVersion ) {
		return envVersion;
	}

	const fromScreen = await detectFromPluginsScreen( page );
	if ( fromScreen.version ) {
		return fromScreen.version;
	}

	const fromFile = detectFromPluginFile( fromScreen.pluginFile );
	if ( fromFile ) {
		return fromFile;
	}

	/*
	 * Last resort when the plugins screen did not expose an active Pods row:
	 * probe the common plugin folders under wordpressRoot.
	 */
	const wordpressRoot = getLocalConfig().wordpressRoot;
	const candidates = [ 'pods', 'pods-e2e', 'pods-framework' ];
	for ( const folder of candidates ) {
		const version = parsePodsVersionFromInitPhp(
			path.join( wordpressRoot, 'wp-content', 'plugins', folder, 'init.php' ),
		);
		if ( version ) {
			/*
			 * Prefer an unambiguous single hit; if multiple exist this fallback is
			 * only used when the plugins screen failed, so throw rather than guess
			 * the wrong tree when more than one PODS_VERSION is present.
			 */
			const others = candidates
				.filter( ( name ) => name !== folder )
				.map( ( name ) => parsePodsVersionFromInitPhp(
					path.join( wordpressRoot, 'wp-content', 'plugins', name, 'init.php' ),
				) )
				.filter( Boolean );
			if ( others.length === 0 ) {
				return version;
			}
		}
	}

	throw new Error(
		'Unable to detect the active Pods version. Set E2E_PODS_VERSION or ensure Pods is active on /wp-admin/plugins.php.',
	);
}
