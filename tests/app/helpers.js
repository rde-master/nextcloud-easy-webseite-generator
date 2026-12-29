import { expect } from '@playwright/test'

/**
 * @param {import('@playwright/test').Browser} browser
 * @param {string} user Benutzername
 */
export async function open(browser, user) {
	const context = await browser.newContext()
	const page = await context.newPage()
	await page.goto('/index.php/login?redirect_url=/index.php/apps/easywebseitegenerator/')
	await page.locator('input[name=user]').fill(user)
	await page.locator('input[name=password]').fill(process.env.TEST_PASSWORT)
	await page.locator('button[type=submit]').click()
	await page.waitForURL('**/apps/easywebseitegenerator/**')
	await expect(page.getByRole('heading', { name: 'Allgemein' })).toBeVisible()
	return page
}

export const section = (page, name) => page.locator('.app-navigation').getByRole('link', { name, exact: true }).click()
export const saved = (page) => expect(page.getByRole('status').filter({ hasText: 'Entwurf gespeichert' })).toBeVisible()
export const preview = (page) => page.frameLocator('iframe[name=easywebseite-vorschau]')
