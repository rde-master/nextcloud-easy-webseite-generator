import { expect, test } from '@playwright/test'
import { open, preview, saved, section } from './helpers.js'

test('Text ändern, Vorschau sehen, Fehler verstehen, gemeinsam arbeiten', async ({ browser }) => {
	const errors = []
	const first = await open(browser, 'test-mitglied')
	first.on('pageerror', (error) => errors.push(error.message))

	await test.step('Änderung erscheint in der Vorschau', async () => {
		await section(first, 'Willkommen')
		await first.getByLabel('Überschrift', { exact: true }).fill('Hallo Musterstadt')
		await expect(preview(first).getByRole('heading', { name: 'Hallo Musterstadt' })).toBeVisible()
		await saved(first)
	})

	await test.step('Vorschau ist von der Nextcloud getrennt', async () => {
		const frame = first.frames().find((candidate) => candidate.name() === 'easywebseite-vorschau')
		expect(await frame.evaluate(() => {
			try {
				return String(window.parent.document.title)
			} catch {
				return 'gesperrt'
			}
		})).toBe('gesperrt')
		await first.getByText('Handy', { exact: true }).click()
		expect(await frame.evaluate(() => innerWidth)).toBe(390)
	})

	await test.step('die Vorschau wächst nicht über das Fenster hinaus', async () => {
		await first.getByText('Computer', { exact: true }).click()
		const height = () => first.locator('.editor__preview').evaluate((element) => element.getBoundingClientRect().height)
		for (let check = 0; check < 5; check++) {
			await first.waitForTimeout(100)
			expect(await height()).toBeLessThanOrEqual(first.viewportSize().height)
		}
	})

	await test.step('ungültige Eingabe wird am Feld erklärt', async () => {
		await section(first, 'Verein')
		await first.getByLabel('E-Mail-Adresse').fill('falsch')
		await expect(first.getByText('Bitte eine gültige E-Mail-Adresse eingeben.')).toBeVisible()
		await first.getByLabel('E-Mail-Adresse').fill('info@example.org')
		await saved(first)
	})

	await test.step('Listen bearbeiten', async () => {
		await section(first, 'Orchester')
		await first.getByRole('button', { name: 'Probenzeit hinzufügen' }).click()
		await first.getByLabel('Wochentag').selectOption('Mittwoch')
		await saved(first)
		await expect(preview(first).locator('#orchester .probe')).toContainText('Mittwoch', { useInnerText: false })
	})

	const second = await open(browser, 'test-kollegin')

	await test.step('verschiedene Bereiche werden zusammengeführt', async () => {
		await section(second, 'Schüler')
		await second.getByLabel('Text', { exact: true }).fill('Text der Kollegin')
		await saved(second)
		await section(first, 'Rechtliches')
		await first.getByLabel('Impressum', { exact: true }).fill('Unser Impressum')
		await saved(first)
		await section(first, 'Schüler')
		await expect(first.getByLabel('Text', { exact: true })).toHaveText('Text der Kollegin')
	})

	await test.step('derselbe Bereich fragt nach', async () => {
		await section(second, 'Rechtliches')
		await second.getByLabel('Datenschutz', { exact: true }).fill('Fassung der Kollegin')
		await expect(second.getByText('test-mitglied hat gleichzeitig etwas geändert')).toBeVisible()
		await second.getByRole('button', { name: 'Meine Fassung behalten' }).click()
		await saved(second)
		await section(first, 'Rechtliches')
		await first.getByLabel('Impressum', { exact: true }).fill('Neues Impressum')
		await first.getByRole('button', { name: 'Fassung von test-kollegin übernehmen' }).click()
		await saved(first)
		await expect(first.getByLabel('Datenschutz', { exact: true })).toHaveText('Fassung der Kollegin')
	})

	await test.step('nach dem Neuladen ist alles noch da', async () => {
		await first.reload()
		await section(first, 'Willkommen')
		await expect(first.getByLabel('Überschrift', { exact: true })).toHaveValue('Hallo Musterstadt')
	})
	expect(errors).toEqual([])
})
