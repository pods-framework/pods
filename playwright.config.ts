import { defineConfig, devices } from '@playwright/test';
import { getAuthStatePath, getLocalConfig } from './tests/e2e/helpers/config';

const local = getLocalConfig();

export default defineConfig( {
	testDir: './tests/e2e/specs',
	fullyParallel: false,
	forbidOnly: !! process.env.CI,
	retries: 0,
	workers: 1,
	timeout: 10 * 60 * 1000,
	expect: {
		timeout: 30_000,
	},
	reporter: [ [ 'list' ], [ 'html', { open: 'never', outputFolder: 'tests/e2e/playwright-report' } ] ],
	outputDir: 'tests/e2e/test-results',
	globalSetup: require.resolve( './tests/e2e/helpers/auth' ),
	use: {
		baseURL: local.baseURL,
		storageState: getAuthStatePath(),
		ignoreHTTPSErrors: local.ignoreHTTPSErrors,
		headless: ! local.headed,
		launchOptions: {
			slowMo: local.slowMo,
		},
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
		video: 'retain-on-failure',
		actionTimeout: 30_000,
		navigationTimeout: 60_000,
	},
	projects: [
		{
			name: 'chromium',
			use: { ...devices[ 'Desktop Chrome' ] },
		},
	],
} );
