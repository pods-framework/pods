import fs from 'fs';
import path from 'path';

export type E2ELocalConfig = {
	baseURL: string;
	adminUser: string;
	adminPassword: string;
	wordpressRoot: string;
	activeTheme: string;
	ignoreHTTPSErrors?: boolean;
	headed?: boolean;
	slowMo?: number;
};

const e2eRoot = path.resolve( __dirname, '..' );
const repoRoot = path.resolve( e2eRoot, '../..' );
const localConfigPath = path.join( repoRoot, 'playwright.config.local.json' );
const exampleConfigPath = path.join( repoRoot, 'playwright.config.local.example.json' );

type E2EStringConfigKey =
	| 'baseURL'
	| 'adminUser'
	| 'adminPassword'
	| 'wordpressRoot'
	| 'activeTheme';

const ENV_OVERRIDES: Record<E2EStringConfigKey, string> = {
	baseURL: 'E2E_BASE_URL',
	adminUser: 'E2E_ADMIN_USER',
	adminPassword: 'E2E_ADMIN_PASSWORD',
	wordpressRoot: 'E2E_WORDPRESS_ROOT',
	activeTheme: 'E2E_ACTIVE_THEME',
};

let cachedConfig: E2ELocalConfig | null = null;

export function getE2ERoot(): string {
	return e2eRoot;
}

export function getAuthStatePath(): string {
	return path.join( e2eRoot, '.auth', 'admin.json' );
}

function readEnvOverride( envName: string ): string | undefined {
	const value = process.env[ envName ];

	if ( typeof value !== 'string' ) {
		return undefined;
	}

	const trimmed = value.trim();

	return trimmed === '' ? undefined : trimmed;
}

function applyEnvOverrides( config: E2ELocalConfig ): E2ELocalConfig {
	const next: E2ELocalConfig = { ...config };

	( Object.keys( ENV_OVERRIDES ) as E2EStringConfigKey[] ).forEach( ( key ) => {
		const override = readEnvOverride( ENV_OVERRIDES[ key ] );

		if ( override ) {
			next[ key ] = override;
		}
	} );

	return next;
}

export function getLocalConfig(): E2ELocalConfig {
	if ( cachedConfig ) {
		return cachedConfig;
	}

	if ( ! fs.existsSync( localConfigPath ) ) {
		throw new Error(
			`Missing ${ localConfigPath }. Copy playwright.config.local.example.json to playwright.config.local.json in the repo root and update values for your local WordPress site, or run npm run test:e2e:config against wp-env.`,
		);
	}

	const raw = JSON.parse( fs.readFileSync( localConfigPath, 'utf8' ) ) as Partial<E2ELocalConfig>;

	const required: Array<keyof E2ELocalConfig> = [
		'baseURL',
		'adminUser',
		'adminPassword',
		'wordpressRoot',
		'activeTheme',
	];

	for ( const key of required ) {
		if ( ! raw[ key ] || typeof raw[ key ] !== 'string' ) {
			throw new Error( `playwright.config.local.json is missing required string field: ${ key }` );
		}
	}

	cachedConfig = applyEnvOverrides( {
		baseURL: raw.baseURL as string,
		adminUser: raw.adminUser as string,
		adminPassword: raw.adminPassword as string,
		wordpressRoot: raw.wordpressRoot as string,
		activeTheme: raw.activeTheme as string,
		ignoreHTTPSErrors: raw.ignoreHTTPSErrors !== false,
		headed: Boolean( raw.headed ),
		slowMo: typeof raw.slowMo === 'number' ? raw.slowMo : 0,
	} );

	return cachedConfig;
}

export function getThemeDirectory( config: E2ELocalConfig = getLocalConfig() ): string {
	return path.join( config.wordpressRoot, 'wp-content', 'themes', config.activeTheme );
}

export function getViewFixtureSourcePath(): string {
	return path.join( e2eRoot, 'fixtures', 'pods-e2e-view.php' );
}

export function getViewFixtureThemeRelativePath(): string {
	return 'pods-e2e-view.php';
}

export function getViewFixtureThemePath( config: E2ELocalConfig = getLocalConfig() ): string {
	return path.join( getThemeDirectory( config ), getViewFixtureThemeRelativePath() );
}

export function getUploadFixturePath(): string {
	return path.join( e2eRoot, 'fixtures', 'sample.png' );
}
