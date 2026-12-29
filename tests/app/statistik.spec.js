import { expect, test } from '@playwright/test'
import { open, preview, saved, section } from './helpers.js'

test('Besucher zählen: einschalten, besuchen, Zahlen sehen', async ({ browser }) => {
	const page = await open(browser, 'test-mitglied')
	const errors = []
	page.on('pageerror', (error) => errors.push(error.message))
	await page.getByLabel('Vereinsname').fill('Musterverein')
	await saved(page)
	await section(page, 'Statistik')
	await page.getByText('Besucher zählen', { exact: true }).click()
	await saved(page)
	await expect(page.getByText('Gezählt wird, sobald du veröffentlichst.')).toBeVisible()
	await expect(page.getByText('Textvorschlag für die Datenschutzerklärung')).toBeVisible()
	await expect(preview(page).locator('script[src]')).toHaveCount(0)
	await page.getByRole('button', { name: 'Veröffentlichen', exact: true }).click()
	await page.getByRole('button', { name: 'Jetzt veröffentlichen' }).click()
	await expect(page.getByText('Die Webseite ist auf dem neuesten Stand')).toBeVisible()

	const visitor = await browser.newContext()
	const site = await visitor.newPage()
	const problems = []
	site.on('console', (message) => message.type() === 'error' && problems.push(message.text()))
	for (let visit = 0; visit < 2; visit++) {
		const counted = site.waitForResponse('**/zaehler.php')
		await site.goto(process.env.WEB_URL)
		expect((await counted).status()).toBe(204)
	}
	expect(await visitor.cookies()).toEqual([])
	expect(problems).toEqual([])

	await section(page, 'Status')
	await page.getByRole('button', { name: 'Jetzt aktualisieren' }).click()
	await expect(page.getByText('Alles ist auf dem neuesten Stand.')).toBeVisible()
	await section(page, 'Statistik')
	await expect(page.locator('.stats__readout')).toHaveText('1 Besucher, 2 Aufrufe · Heute')
	await page.locator('.stats__chart').press('ArrowLeft')
	await expect(page.locator('.stats__readout')).toContainText('0 Besucher, 0 Aufrufe')
	await page.getByText('12 Monate').click()
	await expect(page.locator('.stats__readout')).toContainText('1 Besucher, 2 Aufrufe')
	expect(errors).toEqual([])
})
