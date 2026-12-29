import { defineConfig, devices } from '@playwright/test'

export default defineConfig({
	testDir: 'tests/browser',
	fullyParallel: true,
	forbidOnly: !!process.env.CI,
	workers: 4,
	reporter: 'list',
	use: { baseURL: 'http://127.0.0.1:4173' },
	webServer: { command: 'node tests/browser/server.js', url: 'http://127.0.0.1:4173/beispiel/', reuseExistingServer: false },
	projects: [
		{ name: 'chromium', use: { ...devices['Desktop Chrome'] } },
		{ name: 'firefox', use: { ...devices['Desktop Firefox'] } },
		{ name: 'webkit', use: { ...devices['Desktop Safari'] } },
	],
})
