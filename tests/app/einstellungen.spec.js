import { expect, test } from '@playwright/test'
import { open, section } from './helpers.js'

// Konto, Kalender und Webspace legt tests/integration.sh vorher an
test('Mitglieder stellen alles in der App ein', async ({ browser }) => {
	const errors = []
	const page = await open(browser, 'test-mitglied')
	page.on('pageerror', (error) => errors.push(error.message))

	await section(page, 'Kalender und Fotos')
	await expect(page.getByText('aus deinem Konto „test-mitglied“')).toBeVisible()
	await expect(page.getByLabel('Ordner', { exact: true })).toHaveValue('Webseite')
	await page.getByRole('button', { name: 'Speichern', exact: true }).click()
	await expect(page.getByText('Neue Termine und Fotos kommen jede Stunde von selbst.')).toBeVisible()

	await section(page, 'Webspace')
	await page.getByLabel('Adresse der Webseite').fill('https://www.example.org')
	await page.getByRole('button', { name: 'Speichern und prüfen' }).click()
	await expect(page.getByText('der Zielordner ist geeignet')).toBeVisible()
	await section(page, 'Störungen')
	await page.getByRole('button', { name: 'E-Mail-Adresse speichern' }).click()
	await expect(page.getByText('Es werden keine E-Mails verschickt.')).toBeVisible()

	// Nach dem Wechsel stehen die gespeicherten Werte noch da
	await section(page, 'Webspace')
	await expect(page.getByLabel('Adresse der Webseite')).toHaveValue('https://www.example.org')

	const second = await open(browser, 'test-kollegin')
	await section(second, 'Kalender und Fotos')
	await expect(second.getByText('Termine und Fotos kommen aus dem Konto „test-mitglied“')).toBeVisible()
	await expect(second.getByLabel('Ordner', { exact: true })).toHaveCount(0)
	await expect(second.getByRole('button', { name: 'Mein Konto verwenden' })).toBeVisible()
	expect(errors).toEqual([])
})
