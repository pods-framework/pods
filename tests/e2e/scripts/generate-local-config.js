#!/usr/bin/env node

/*
 * Generate playwright.config.local.json in the repo root for CI (wp-env) or local reuse.
 *
 * Resolution order for each field:
 * 1. Matching E2E_* environment variable when set
 * 2. Discovery via wp-env status / WP-CLI when needed
 * 3. wp-env defaults (http://localhost:8888, admin / password)
 */

const fs = require( 'fs' );
const path = require( 'path' );
const { execFileSync } = require( 'child_process' );

const repoRoot = path.join( __dirname, '..', '..', '..' );
const localConfigPath = path.join( repoRoot, 'playwright.config.local.json' );

let cachedStatus = null;

function readEnv( name ) {
	const value = process.env[ name ];

	if ( typeof value !== 'string' ) {
		return null;
	}

	const trimmed = value.trim();

	return trimmed === '' ? null : trimmed;
}

function runCommand( file, args ) {
	try {
		return execFileSync( file, args, {
			encoding: 'utf8',
			stdio: [ 'ignore', 'pipe', 'pipe' ],
			shell: process.platform === 'win32',
		} ).trim();
	} catch ( error ) {
		const stderr = error && error.stderr ? String( error.stderr ).trim() : '';
		const stdout = error && error.stdout ? String( error.stdout ).trim() : '';
		const detail = stderr || stdout || ( error && error.message ) || 'unknown error';

		throw new Error( `${ file } ${ args.join( ' ' ) } failed: ${ detail }` );
	}
}

function runWpEnv( args ) {
	return runCommand( 'npx', [ 'wp-env', ...args ] );
}

function getWpEnvStatus() {
	if ( cachedStatus ) {
		return cachedStatus;
	}

	const raw = runWpEnv( [ 'status', '--json' ] );

	try {
		cachedStatus = JSON.parse( raw );
	} catch ( error ) {
		throw new Error( `Could not parse wp-env status JSON: ${ raw }` );
	}

	return cachedStatus;
}

function resolveWordpressRoot() {
	const fromEnv = readEnv( 'E2E_WORDPRESS_ROOT' );

	if ( fromEnv ) {
		return fromEnv;
	}

	const status = getWpEnvStatus();
	const installPath = status.installPath;

	if ( ! installPath ) {
		throw new Error( 'wp-env status did not include installPath.' );
	}

	const wordpressRoot = path.join( installPath, 'WordPress' );

	if ( ! fs.existsSync( path.join( wordpressRoot, 'wp-load.php' ) ) ) {
		throw new Error(
			`Expected WordPress at ${ wordpressRoot } (from wp-env installPath). Did wp-env start finish successfully?`,
		);
	}

	return wordpressRoot;
}

function resolveBaseURL() {
	const fromEnv = readEnv( 'E2E_BASE_URL' );

	if ( fromEnv ) {
		return fromEnv;
	}

	const status = getWpEnvStatus();
	const developmentUrl = status.urls && status.urls.development;

	if ( typeof developmentUrl === 'string' && developmentUrl.trim() !== '' ) {
		return developmentUrl.trim().replace( /\/$/, '' );
	}

	return 'http://localhost:8888';
}

function stripCliNoise( output ) {
	return output
		.split( /\r?\n/ )
		.map( ( line ) => line.replace( /\u001b\[[0-9;]*m/g, '' ).trim() )
		.filter( ( line ) => {
			if ( ! line ) {
				return false;
			}
			if ( /^(ℹ|✔|✖|⚠|Starting|Ran `)/i.test( line ) ) {
				return false;
			}
			return true;
		} );
}

function resolveActiveTheme() {
	const fromEnv = readEnv( 'E2E_ACTIVE_THEME' );

	if ( fromEnv ) {
		return fromEnv;
	}

	const theme = runWpEnv( [
		'run',
		'cli',
		'--',
		'wp',
		'theme',
		'list',
		'--status=active',
		'--field=name',
	] );

	const lines = stripCliNoise( theme );
	const active = lines[ lines.length - 1 ];

	if ( ! active ) {
		throw new Error( 'Could not determine the active WordPress theme via wp-env.' );
	}

	return active;
}

function buildConfig() {
	const wordpressRoot = resolveWordpressRoot();
	const activeTheme = resolveActiveTheme();

	if ( ! wordpressRoot ) {
		throw new Error( 'wordpressRoot resolved to an empty path.' );
	}

	if ( ! activeTheme ) {
		throw new Error( 'activeTheme resolved to an empty value.' );
	}

	return {
		baseURL: resolveBaseURL(),
		adminUser: readEnv( 'E2E_ADMIN_USER' ) || 'admin',
		adminPassword: readEnv( 'E2E_ADMIN_PASSWORD' ) || 'password',
		wordpressRoot,
		activeTheme,
		ignoreHTTPSErrors: true,
		headed: false,
		slowMo: 0,
	};
}

const config = buildConfig();

fs.writeFileSync( localConfigPath, `${ JSON.stringify( config, null, 2 ) }\n`, 'utf8' );

console.log( `Wrote ${ localConfigPath }` );
console.log( JSON.stringify( config, null, 2 ) );
