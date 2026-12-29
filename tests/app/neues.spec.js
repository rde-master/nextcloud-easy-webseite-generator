import { expect, test } from '@playwright/test'
import { open, preview, saved, section } from './helpers.js'

// Die Beiträge legt tests/integration.sh vorher an
test('Beiträge sehen, ausblenden, anheften und veröffentlichen', async ({ browser, request }) => {
	const page = await open(browser, 'test-mitglied')
	await section(page, 'Allgemein')
	await page.getByLabel('Vereinsname').fill('Musterverein')
	await saved(page)
	await section(page, 'Neues')
	const tiles = preview(page).locator('#neues .beitrag')
	await expect(tiles).toHaveCount(3)
	await expect(page.getByText('Instagram und Facebook')).toBeVisible()
	await expect(page.locator('.posts img')).toHaveCount(3)

	await page.getByRole('button', { name: 'Oben anheften: Nur auf Instagram' }).click()
	await saved(page)
	await expect(tiles.first().locator('img')).toHaveAttribute('alt', 'Nur auf Instagram')

	await page.locator('.posts li').filter({ hasText: 'Rückblick & Dank' }).getByText('Auf der Webseite zeigen').click()
	await expect(tiles).toHaveCount(2)
	await saved(page)
	await page.getByText('YouTube zeigen').click()
	await expect(tiles).toHaveCount(1)
	await saved(page)

	await page.getByRole('button', { name: 'Veröffentlichen', exact: true }).click()
	await page.getByRole('button', { name: 'Jetzt veröffentlichen' }).click()
	await expect(page.getByText('Die Webseite ist auf dem neuesten Stand')).toBeVisible()
	const online = await (await request.get(process.env.WEB_URL)).text()
	expect(online).toContain('https://www.instagram.com/p/12/')
	expect(online).not.toMatch(/Rückblick|abcdefghijk/)
})

test('Verbindungen einrichten, mit Anleitung und verständlichen Fehlern', async ({ page }) => {
	await page.goto('/index.php/login?redirect_url=/index.php/settings/admin/additional')
	await page.locator('input[name=user]').fill('admin')
	await page.locator('input[name=password]').fill(process.env.ADMIN_PASSWORT)
	await page.locator('button[type=submit]').click()
	await expect(page.getByText('Verbunden: Facebook-Seite „Musterverein“, Instagram „musterverein“')).toBeVisible()
	await page.getByText('Anleitung: So bekommst du die drei Angaben').click()
	await expect(page.getByRole('link', { name: 'Graph API Explorer' })).toBeVisible()
	await page.getByLabel('Kanal-ID').fill('@musterverein')
	await page.getByRole('button', { name: 'YouTube speichern' }).click()
	await expect(page.getByText('Der Name mit @ genügt nicht.')).toBeVisible()
	expect(await page.content()).not.toContain('test-schluessel-der-nie-online-steht')
	await page.getByRole('button', { name: 'Trennen' }).click()
	await expect(page.getByText('Noch nicht verbunden')).toBeVisible()
})
