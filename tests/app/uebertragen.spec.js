import { expect, test } from '@playwright/test'
import { readFile } from 'node:fs/promises'
import { open, preview, saved, section } from './helpers.js'

test('Inhalte exportieren, importieren und Fehler verstehen', async ({ browser }) => {
	const page = await open(browser, 'test-mitglied')
	const errors = []
	page.on('pageerror', (error) => errors.push(error.message))
	const write = async (title) => {
		await section(page, 'Willkommen')
		await page.getByLabel('Überschrift', { exact: true }).fill(title)
		await saved(page)
	}
	const choose = (text) => page.getByLabel('Datei zum Importieren').setInputFiles({ name: 'inhalte.json', mimeType: 'application/json', buffer: Buffer.from(text) })

	await write('Gesicherter Text')
	await section(page, 'Import und Export')
	const waiting = page.waitForEvent('download')
	await page.getByRole('button', { name: 'Inhalte exportieren' }).click()
	const download = await waiting
	expect(download.suggestedFilename()).toMatch(/^webseite-inhalte-\d{4}-\d\d-\d\d\.json$/)
	const text = await readFile(await download.path(), 'utf8')
	expect(JSON.parse(text).content.welcome.title).toBe('Gesicherter Text')

	await write('Späterer Text')
	await section(page, 'Import und Export')
	await choose(text)
	await page.getByRole('button', { name: 'Entwurf ersetzen' }).click()
	await expect(page.getByText('Importiert.')).toBeVisible()
	await expect(preview(page).getByRole('heading', { name: 'Gesicherter Text' })).toBeVisible()

	await choose('{"etwas": "anderes"}')
	await expect(page.getByText('stammt nicht aus dem Export')).toBeVisible()
	await choose(JSON.stringify({ format: 'easywebseitegenerator', version: 1, content: { club: { email: 'falsch' }, welcome: { title: 'Halb' } } }))
	await page.getByRole('button', { name: 'Entwurf ersetzen' }).click()
	await expect(page.getByText(/Verein, E-Mail-Adresse .*gültige E-Mail-Adresse/)).toBeVisible()

	await page.reload()
	await section(page, 'Willkommen')
	await expect(page.getByLabel('Überschrift', { exact: true })).toHaveValue('Gesicherter Text')
	expect(errors).toEqual([])
})
