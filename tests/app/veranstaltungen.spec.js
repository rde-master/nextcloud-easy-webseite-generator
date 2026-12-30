import { expect, test } from '@playwright/test'
import { open, preview, saved, section } from './helpers.js'

test('Mehrere große Veranstaltungen anlegen und Texte formatieren', async ({ browser }) => {
	const page = await open(browser, 'test-mitglied')
	const errors = []
	page.on('pageerror', (error) => errors.push(error.message))
	const tool = (name) => page.getByRole('button', { name, exact: true })
	const text = page.getByLabel('Text', { exact: true })
	const blocks = preview(page).locator('.highlight__text')

	await test.step('zwei Veranstaltungen, Reihenfolge ändern', async () => {
		await section(page, 'Große Veranstaltungen')
		for (const [title, date] of [['Herbstkonzert', '2090-10-01'], ['Sommerfest', '2090-07-01']]) {
			await page.getByRole('button', { name: 'Veranstaltung hinzufügen' }).click()
			await page.getByLabel('Titel').fill(title)
			await page.getByLabel('Datum').fill(date)
		}
		await saved(page)
		await expect(blocks.locator('h2')).toHaveText(['Herbstkonzert', 'Sommerfest'])
		const up = page.getByRole('button', { name: 'Veranstaltungen: Eintrag 2 nach oben' })
		await up.click()
		await expect(blocks.locator('h2')).toHaveText(['Sommerfest', 'Herbstkonzert'])
		await page.getByRole('button', { name: 'Veranstaltungen: Eintrag 1 nach unten' }).click()
		await expect(blocks.locator('h2')).toHaveText(['Herbstkonzert', 'Sommerfest'])
		await up.click()
		await expect(blocks.locator('h2')).toHaveText(['Sommerfest', 'Herbstkonzert'])
		await expect(page.getByLabel('Titel')).toHaveCount(1)
	})

	await test.step('Karussell', async () => {
		const carousel = preview(page).locator('.veranstaltungen')
		await expect(carousel).toHaveCount(0)
		await page.getByText('Als Karussell zeigen').click()
		await expect(carousel.getByText('1 von 2')).toBeVisible()
		const next = carousel.getByRole('button', { name: 'Nächste Veranstaltung' })
		await next.evaluate((button) => button.scrollIntoView({ block: 'center' }))
		await next.click()
		await expect(carousel.getByText('2 von 2')).toBeVisible()
	})

	await test.step('abgelaufen heißt ausgeblendet, nicht gelöscht', async () => {
		const date = page.getByLabel('Datum')
		await date.fill('2020-07-01')
		await expect(page.getByRole('button', { name: 'Sommerfest, 1.7.2020, abgelaufen' })).toBeVisible()
		await expect(page.getByText('Abgelaufen und deshalb nicht mehr auf der Webseite')).toBeVisible()
		await expect(blocks.locator('h2')).toHaveText(['Herbstkonzert'])
		await date.fill('2090-07-01')
		await expect(blocks.locator('h2')).toHaveText(['Sommerfest', 'Herbstkonzert'])
	})

	await test.step('Link auf dem Bild nur zu erlaubten Zielen', async () => {
		const target = page.getByLabel('Link auf dem Bild')
		await target.fill('javascript:alert(1)')
		await expect(page.getByText('Bitte eine E-Mail-Adresse oder eine Adresse mit https://')).toBeVisible()
		await target.fill('https://example.org/plakat')
		await saved(page)
		await expect(page.getByText('Bitte eine E-Mail-Adresse oder eine Adresse mit https://')).toHaveCount(0)
	})

	await test.step('formatieren mit Knöpfen', async () => {
		const width = (locator) => locator.evaluate((element) => element.getBoundingClientRect().width)
		expect(await width(text)).toBeGreaterThan(await width(page.getByLabel('Titel')) - 10)
		await text.click()
		await page.keyboard.type('Programm')
		await tool('Große Überschrift').click()
		await page.keyboard.press('Enter')
		await tool('Fett').click()
		await expect(tool('Fett')).toHaveAttribute('aria-pressed', 'true')
		await page.keyboard.type('Filmmusik')
		await tool('Fett').click()
		await page.keyboard.press('Enter')
		await tool('Aufzählung').click()
		await page.keyboard.type('Kuchen')
		await saved(page)
		const block = blocks.first()
		await expect(block.locator('h3')).toHaveText('Programm')
		await expect(block.locator('strong')).toHaveText('Filmmusik')
		await expect(block.locator('ul.liste li')).toHaveText('Kuchen')
	})

	await test.step('Links nur zu erlaubten Zielen', async () => {
		await text.getByText('Filmmusik').dblclick()
		await tool('Link').click()
		await page.getByLabel('Ziel des Links').fill('javascript:alert(1)')
		await tool('Übernehmen').click()
		await expect(page.getByText('Bitte eine E-Mail-Adresse oder eine Adresse mit https://')).toBeVisible()
		await page.getByLabel('Ziel des Links').fill('example.org/film')
		await tool('Übernehmen').click()
		await saved(page)
		await expect(blocks.first().locator('a')).toHaveAttribute('href', 'https://example.org/film')
	})

	await test.step('HTML-Code einfügen, Gefährliches entfällt', async () => {
		await tool('HTML-Code').click()
		const code = page.getByLabel('Text: HTML-Code')
		await expect(code).toHaveValue(/<h3>Programm<\/h3>/)
		await code.fill('<h1 onclick="x()">Neu</h1><p>Ein <i>schöner</i> Tag<script>alert(1)</script></p>')
		await tool('HTML-Code').click()
		await expect(text.locator('h3')).toHaveText('Neu')
		await saved(page)
		await expect(blocks.first().locator('h3')).toHaveText('Neu')
		await expect(blocks.first().locator('em')).toHaveText('schöner')
	})

	await test.step('nach dem Neuladen zugeklappt, entfernen trifft die richtige', async () => {
		await page.reload()
		await section(page, 'Große Veranstaltungen')
		await expect(page.getByLabel('Titel')).toHaveCount(0)
		await page.getByRole('button', { name: 'Sommerfest, 1.7.2090' }).click()
		await expect(text).toContainText('schöner')
		await page.getByRole('button', { name: 'Veranstaltungen: Eintrag 2 entfernen' }).click()
		await expect(page.getByLabel('Titel')).toHaveValue('Sommerfest')
		await saved(page)
		await expect(blocks.locator('h2')).toHaveText(['Sommerfest'])
	})
	expect(errors).toEqual([])
})
