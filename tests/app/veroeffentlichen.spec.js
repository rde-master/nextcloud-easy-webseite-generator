import { expect, test } from '@playwright/test'
import { open, preview, saved, section } from './helpers.js'

test('Veröffentlichen, frühere Stände ansehen und wiederherstellen', async ({ browser, request }) => {
	const page = await open(browser, 'test-mitglied')
	const online = async () => (await (await request.get(process.env.WEB_URL)).text()).match(/<h1>(.*?)<\/h1>/)?.[1]
	const write = async (title) => {
		await section(page, 'Willkommen')
		await page.getByLabel('Überschrift', { exact: true }).fill(title)
		await saved(page)
	}
	const publish = async () => {
		await page.getByRole('button', { name: 'Veröffentlichen', exact: true }).click()
		await page.getByRole('button', { name: 'Jetzt veröffentlichen' }).click()
		await expect(page.getByText('Die Webseite ist auf dem neuesten Stand')).toBeVisible()
	}

	await section(page, 'Allgemein')
	await page.getByLabel('Vereinsname').fill('Musterverein')
	await saved(page)
	await expect(page.getByText('Noch nicht veröffentlicht')).toBeVisible()
	await write('Erster Stand')
	await publish()
	expect(await online()).toBe('Erster Stand')

	// Das Favicon hat fotos.spec.js gewählt
	const visitor = await browser.newPage()
	await visitor.goto(process.env.WEB_URL)
	const icon = await visitor.locator('link[rel=icon]').evaluate((link) => link.href)
	expect((await request.get(icon)).headers()['content-type']).toBe('image/png')
	await visitor.close()

	await write('Zweiter Stand')
	await expect(page.getByText('Es gibt unveröffentlichte Änderungen')).toBeVisible()
	expect(await online()).toBe('Erster Stand')
	await publish()
	expect(await online()).toBe('Zweiter Stand')

	await page.getByRole('button', { name: 'Frühere Stände' }).click()
	await page.getByRole('button', { name: /ansehen$/ }).last().click()
	await expect(preview(page).getByRole('heading', { name: 'Erster Stand' })).toBeVisible()
	await page.getByRole('button', { name: 'Zurück zum Entwurf' }).click()
	await expect(preview(page).getByRole('heading', { name: 'Zweiter Stand' })).toBeVisible()

	await page.getByRole('button', { name: 'Frühere Stände' }).click()
	await page.getByRole('button', { name: /wiederherstellen$/ }).last().click()
	await page.getByRole('button', { name: 'Entwurf ersetzen' }).click()
	await expect(page.getByLabel('Überschrift', { exact: true })).toHaveValue('Erster Stand')
	expect(await online()).toBe('Zweiter Stand')
	await publish()
	expect(await online()).toBe('Erster Stand')

	await page.getByRole('button', { name: 'Frühere Stände' }).click()
	await expect(page.getByText(/test-mitglied hat den Stand vom .* als Entwurf wiederhergestellt/)).toBeVisible()
})
