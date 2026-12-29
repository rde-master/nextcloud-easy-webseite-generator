import { defineConfig, devices } from '@playwright/test'

export default defineConfig({
	testDir: '.',
	outputDir: '../../test-results/app',
	forbidOnly: !!process.env.CI,
	workers: 1,
	reporter: 'list',
	use: { ...devices['Desktop Chrome'], viewport: { width: 1500, height: 900 }, baseURL: process.env.NC_URL },
})
