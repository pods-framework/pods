#!/usr/bin/env node

const fs = require( 'fs' );
const path = require( 'path' );
const { spawnSync } = require( 'child_process' );

const repoRoot = path.join( __dirname, '..', '..', '..' );
const localConfigPath = path.join( repoRoot, 'playwright.config.local.json' );
const exampleConfigPath = path.join( repoRoot, 'playwright.config.local.example.json' );

if ( ! fs.existsSync( localConfigPath ) ) {
	console.error(
		`Missing ${ localConfigPath }. Copy ${ exampleConfigPath } to playwright.config.local.json in the repo root first.`,
	);
	process.exit( 1 );
}

const config = JSON.parse( fs.readFileSync( localConfigPath, 'utf8' ) );
const args = [ 'playwright', 'codegen', config.baseURL ];

if ( config.ignoreHTTPSErrors !== false ) {
	args.push( '--ignore-https-errors' );
}

const result = spawnSync( 'npx', args, {
	stdio: 'inherit',
	shell: process.platform === 'win32',
} );

process.exit( result.status ?? 1 );
