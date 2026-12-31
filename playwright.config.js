// Playwright smoke tests for Blog Pro.
//
// Runs against the local XAMPP site by default:
//   npx playwright test
// Against another host (e.g. live after deploy):
//   $env:BLOGPRO_E2E_ROOT="https://smartlifehubs.com"; npx playwright test
//
// Uses the system Google Chrome (channel: chrome), so no browser download
// is required. Install dev deps once with: npm install

const { defineConfig } = require( '@playwright/test' );

const ROOT = process.env.BLOGPRO_E2E_ROOT || 'https://localhost/wordpress';

module.exports = defineConfig( {
	testDir: './tests/e2e',
	fullyParallel: false,
	workers: 1,
	retries: 0,
	timeout: 60000,
	expect: { timeout: 15000 },
	reporter: [ [ 'list' ] ],
	use: {
		baseURL: ROOT,
		ignoreHTTPSErrors: true,
		channel: 'chrome',
		headless: true,
		viewport: { width: 1366, height: 900 },
		actionTimeout: 15000,
		navigationTimeout: 45000,
		permissions: [ 'clipboard-read', 'clipboard-write' ],
	},
} );
