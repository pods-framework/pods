import fs from 'fs';
import path from 'path';
import { chromium, request as playwrightRequest, type FullConfig, type Page } from '@playwright/test';
import { getAuthStatePath, getLocalConfig } from './config';

export async function loginAsAdmin( page: Page ): Promise<void> {
	const config = getLocalConfig();

	await page.goto( '/wp-login.php', { waitUntil: 'domcontentloaded' } );
	await page.locator( '#user_login' ).waitFor( { state: 'visible' } );
	await page.locator( '#user_login' ).fill( '' );
	await page.locator( '#user_login' ).fill( config.adminUser );
	await page.locator( '#user_pass' ).fill( config.adminPassword );

	await Promise.all( [
		page.waitForURL( /\/wp-admin(\/|$)/, { timeout: 60_000 } ),
		page.locator( '#wp-submit' ).click(),
	] );
}

function isAdminLocation( location: string ): boolean {
	return /wp-admin/i.test( location ) && ! /wp-login\.php/i.test( location );
}

/*
 * Prefer cookie login via form POST (same approach as @wordpress/e2e-test-utils-playwright).
 * Falls back to UI login if the request path does not establish an admin session.
 */
async function loginAndSaveStorageState( authPath: string ): Promise<void> {
	const local = getLocalConfig();
	const api = await playwrightRequest.newContext( {
		baseURL: local.baseURL,
		ignoreHTTPSErrors: local.ignoreHTTPSErrors,
	} );

	let requestLoginSucceeded = false;

	try {
		await api.get( 'wp-login.php' );
		const loginResponse = await api.post( 'wp-login.php', {
			form: {
				log: local.adminUser,
				pwd: local.adminPassword,
				'wp-submit': 'Log In',
				redirect_to: `${ local.baseURL.replace( /\/$/, '' ) }/wp-admin/`,
				testcookie: '1',
			},
			maxRedirects: 0,
		} );

		const status = loginResponse.status();
		const location = loginResponse.headers().location || '';
		await loginResponse.dispose();

		if ( status >= 300 && status < 400 && isAdminLocation( location ) ) {
			const verify = await api.get( 'wp-admin/', { maxRedirects: 0 } );
			const verifyStatus = verify.status();
			const verifyLocation = verify.headers().location || '';
			await verify.dispose();

			const landedOnAdmin =
				( verifyStatus >= 200 && verifyStatus < 300 ) ||
				( verifyStatus >= 300 && verifyStatus < 400 && isAdminLocation( verifyLocation ) );

			if ( landedOnAdmin ) {
				await api.storageState( { path: authPath } );
				requestLoginSucceeded = true;
			}
		}
	} catch ( error ) {
		console.warn( 'Request-based wp-login failed; falling back to UI login.', error );
	} finally {
		await api.dispose();
	}

	if ( requestLoginSucceeded ) {
		return;
	}

	const browser = await chromium.launch( {
		headless: ! local.headed,
		slowMo: local.slowMo,
	} );

	const context = await browser.newContext( {
		baseURL: local.baseURL,
		ignoreHTTPSErrors: local.ignoreHTTPSErrors,
	} );

	const page = await context.newPage();

	try {
		await loginAsAdmin( page );
		await context.storageState( { path: authPath } );
	} catch ( error ) {
		const loginError = page.locator( '#login_error' );
		if ( await loginError.count() ) {
			console.error( 'WordPress login error:', ( await loginError.innerText() ).trim() );
		}
		console.error( 'Login page URL after failure:', page.url() );
		throw error;
	} finally {
		await browser.close();
	}
}

export default async function globalSetup( _config: FullConfig ): Promise<void> {
	const authPath = getAuthStatePath();

	fs.mkdirSync( path.dirname( authPath ), { recursive: true } );
	await loginAndSaveStorageState( authPath );
}
