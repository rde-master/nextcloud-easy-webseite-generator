import { expect, test } from '@playwright/test'
import { open, preview, saved, section } from './helpers.js'

// Kalender, Testfoto und Dokument legt tests/integration.sh vorher an
test('Aktualisieren, Foto wählen und beschreiben, Termine sehen', async ({ browser }) => {
	const page = await open(browser, 'test-mitglied')
	const errors = []
	page.on('pageerror', (error) => errors.push(error.message))

	await section(page, 'Status')
	await page.getByRole('button', { name: 'Jetzt aktualisieren' }).click()
	await expect(page.getByText('Alles ist auf dem neuesten Stand.')).toBeVisible()
	await expect(page.getByText(/kein-foto\.jpg: Dieses Format/)).toBeVisible()
	await expect(preview(page).locator('#orchester .galerie img')).toHaveCount(1)

	await section(page, 'Startbild')
	await page.getByRole('button', { name: 'Startbild: Foto wählen' }).click()
	await expect(page.getByRole('dialog').locator('img')).toHaveCount(1)
	await page.getByRole('button', { name: 'Orchester: probe.jpg' }).click()
	await page.getByLabel('Bildbeschreibung für probe.jpg').fill('Probe im Saal')
	await page.getByLabel('Bildausschnitt von oben nach unten').fill('80')
	await saved(page)
	const hero = preview(page).getByRole('img', { name: 'Probe im Saal' }).first()
	await expect(hero).toBeVisible()
	await expect(hero).toHaveCSS('object-position', '50% 80%')

	await section(page, 'Allgemein')
	await page.getByRole('button', { name: 'Favicon: Foto wählen' }).click()
	await page.getByRole('button', { name: 'Orchester: probe.jpg' }).click()
	await expect(page.getByRole('button', { name: 'Favicon: Foto entfernen' })).toBeVisible()
	await expect(page.getByLabel('Bildbeschreibung für probe.jpg')).toHaveCount(0)
	await saved(page)
	await expect(preview(page).locator('link[rel=icon]')).toHaveAttribute('href', /^data:image\/png/)

	await section(page, 'Bildbeschreibungen')
	await expect(page.getByLabel('Orchester: probe.jpg')).toHaveValue('Probe im Saal')
	await expect(page.getByText('Alle Fotos haben eine Beschreibung.')).toBeVisible()

	await section(page, 'Termine')
	await expect(page.getByText('Probe & Fest')).toBeVisible()
	await expect(page.getByText('Geheime Sitzung')).toHaveCount(0)
	expect(errors).toEqual([])
})
