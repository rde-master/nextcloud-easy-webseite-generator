import { expect, test } from '@playwright/test'
import { open, preview, saved, section } from './helpers.js'

// Die Beiträge legt tests/integration.sh vorher an
test('Beiträge sehen, ausblenden, anheften und veröffentlichen', async ({ browser, request }) => {
	const page = await open(browser, 'test-mitglied')
	await section(page, 'Allgemein')
	await page.getByLabel('Vereinsname').fill('Musterverein')
	await saved(page)
	await section(page, 'Neues (Social Media)')
	const online = preview(page).locator('#neues .beitrag')
	const wall = page.getByRole('list', { name: 'Beiträge auf der Webseite' }).getByRole('listitem')
	const older = page.getByRole('list', { name: 'Ältere Beiträge' }).getByRole('listitem')
	const tile = (title) => page.locator(`.tile[title="${title}"]`)
	const menu = async (title, action) => {
		await page.getByRole('button', { name: `Beitrag bearbeiten: ${title}` }).click()
		await page.getByRole('menuitem', { name: action }).click()
	}
	const drag = async (from, to) => {
		await tile(from).hover()
		const { x, y } = await tile(from).boundingBox()
		await page.mouse.down()
		await page.mouse.move(x + 20, y + 60, { steps: 3 }) // das Ziehen beginnt, bevor die Seite scrollt
		await tile(to).hover()
		await tile(to).hover()
		await page.mouse.up()
	}
	// Dieselbe Reihenfolge wie auf der Webseite, ab dem neunten hinter der Linie
	await expect(wall).toHaveCount(8)
	await expect(older).toHaveCount(2)
	await expect(online).toHaveCount(10)
	for (const network of ['Instagram', 'Facebook']) {
		await expect(tile('Rückblick & Dank').getByRole('img', { name: network })).toBeVisible()
	}
	for (const post of await page.locator('.tile').all()) {
		await post.scrollIntoViewIfNeeded() // Bilder laden erst, wenn sie zu sehen sind
		await expect(post.locator('img').first()).toBeVisible()
	}

	// Ziehen über die Linie, in beide Richtungen
	await drag('Älterer Beitrag 37', 'Nur auf Instagram')
	await expect(wall.nth(1)).toHaveAttribute('title', 'Älterer Beitrag 37')
	await expect(wall).toHaveCount(8)
	await drag('Älterer Beitrag 31', 'Älterer Beitrag 36')
	await expect(older.last()).toHaveAttribute('title', 'Älterer Beitrag 31')
	await saved(page)
	await expect(online.nth(1)).toHaveAttribute('href', 'https://www.instagram.com/p/37/')
	await expect(online.last()).toHaveAttribute('href', 'https://www.instagram.com/p/31/')

	// Dasselbe ohne Maus
	await menu('Älterer Beitrag 37', 'Eins nach vorne')
	await expect(wall.first()).toHaveAttribute('title', 'Älterer Beitrag 37')
	await menu('Älterer Beitrag 37', 'Zu den älteren')
	await expect(older.first()).toHaveAttribute('title', 'Älterer Beitrag 37')
	await menu('Nur auf Instagram', 'Oben anheften')
	await saved(page)
	await expect(online.first().locator('.beitrag__titel')).toHaveText('Nur auf Instagram')

	await menu('Rückblick & Dank', 'Ausblenden')
	await expect(page.getByRole('button', { name: 'Wieder zeigen: Rückblick & Dank' })).toBeVisible()
	await saved(page)
	await expect(online).toHaveCount(9)
	await page.getByText('YouTube zeigen').click()
	await expect(online).toHaveCount(8)
	await saved(page)

	// Ohne Vorschau ist mehr Platz, auch nach dem Neuladen
	const width = async () => (await page.locator('.editor__form').boundingBox()).width
	const before = await width()
	await page.getByRole('button', { name: 'Vorschau ausblenden' }).click()
	await expect(page.locator('iframe[name=easywebseite-vorschau]')).toHaveCount(0)
	expect(await width()).toBeGreaterThan(before * 1.5)
	// Alle Beiträge auf beiden Seiten der Linie passen gleichzeitig ins Bild
	await page.locator('.areas').scrollIntoViewIfNeeded()
	expect((await page.locator('.areas').boundingBox()).height).toBeLessThan(600)
	await page.reload()
	await page.getByRole('button', { name: 'Vorschau einblenden' }).click()
	await expect(preview(page).locator('#neues')).toBeAttached()

	await page.getByRole('button', { name: 'Veröffentlichen', exact: true }).click()
	await page.getByRole('button', { name: 'Jetzt veröffentlichen' }).click()
	await expect(page.getByText('Die Webseite ist auf dem neuesten Stand')).toBeVisible()
	const html = await (await request.get(process.env.WEB_URL)).text()
	expect(html).toContain('https://www.instagram.com/p/12/')
	expect(html).not.toMatch(/Rückblick|abcdefghijk/)
})

test('Verbindungen einrichten, mit Anleitung und verständlichen Fehlern', async ({ browser }) => {
	const page = await open(browser, 'test-mitglied')
	await section(page, 'Netzwerke')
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
