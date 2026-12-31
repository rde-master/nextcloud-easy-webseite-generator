import AxeBuilder from '@axe-core/playwright'
import { expect, test } from '@playwright/test'

const WIDTHS = [390, 768, 1280]

/** Lädt alle Bilder, auch die weiter unten. */
async function loadImages(page) {
	await page.evaluate(() => Promise.all([...document.images].map((image) => {
		image.loading = 'eager'
		return image.decode()
	})))
	await page.evaluate(() => document.fonts.ready)
}

/** Klappt alles auf. */
async function openDetails(page) {
	await page.evaluate(() => {
		for (const details of document.querySelectorAll('details')) {
			details.open = true
		}
	})
}

for (const width of WIDTHS) {
	test.describe(`${width} px`, () => {
		test.use({ viewport: { width, height: 900 } })

		test('lädt vollständig, ohne fremde Server, Cookies und seitliches Scrollen', async ({ page, context }) => {
			const problems = []
			page.on('request', (request) => {
				if (new URL(request.url()).host !== '127.0.0.1:4173') {
					problems.push(request.url())
				}
			})
			page.on('response', (response) => response.ok() || problems.push(`${response.status()} ${response.url()}`))
			page.on('console', (message) => message.type() === 'error' && problems.push(message.text()))
			page.on('pageerror', (error) => problems.push(error.message))

			await page.goto('/beispiel/')
			await loadImages(page)
			expect(problems.filter((problem) => !problem.includes('favicon.ico'))).toEqual([])
			expect(await context.cookies()).toEqual([])
			expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
			expect(await page.evaluate(() => [...document.fonts].some((font) => font.status === 'loaded'))).toBe(true)
		})

		test('axe findet keine schweren Fehler', async ({ browser }) => {
			const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' })
			const page = await context.newPage()
			await page.goto('/beispiel/')
			await openDetails(page)
			const { violations } = await new AxeBuilder({ page }).analyze()
			const severe = violations.filter(({ impact }) => ['serious', 'critical'].includes(impact))
			expect(severe.map(({ id, nodes }) => `${id}: ${nodes.map((node) => node.target).join(', ')}`)).toEqual([])
			await context.close()
		})
	})
}

for (const [name, options] of [['ohne JavaScript', { javaScriptEnabled: false }], ['bei reduzierter Bewegung', { reducedMotion: 'reduce' }]]) {
	test(`alle Bereiche sind sichtbar ${name}`, async ({ browser }) => {
		const context = await browser.newContext(options)
		const page = await context.newPage()
		await page.goto('/beispiel/')
		for (const heading of await page.locator('h1, h2').all()) {
			await heading.evaluate((element) => element.scrollIntoView({ block: 'center' }))
			await expect(heading).toBeVisible()
			await expect.poll(() => heading.evaluate((element) => {
				let opacity = 1
				for (let node = element; node; node = node.parentElement) {
					opacity *= Number(getComputedStyle(node).opacity)
				}
				return opacity
			})).toBe(1)
		}
		await context.close()
	})
}

test('Filter und Aufklapper lassen sich mit der Tastatur bedienen', async ({ page }) => {
	await page.goto('/beispiel/')
	await expect(page.locator('.beitrag:visible')).toHaveCount(8)

	await page.locator('[data-filter=alle]').first().focus()
	const facebook = page.locator('button[data-filter=facebook]')
	await facebook.focus()
	await page.keyboard.press('Enter')
	await expect(facebook).toHaveAttribute('aria-pressed', 'true')
	await expect(page.locator('.beitrag:visible')).toHaveCount(4)

	const rehearsals = page.locator('#orchester summary').first()
	await rehearsals.focus()
	await page.keyboard.press('Enter')
	await expect(page.locator('#orchester .probe')).toBeVisible()
})

for (const width of [390, 1280]) {
	test(`„Weiterlesen“ zeigt weitere Beiträge bei ${width} px`, async ({ page }) => {
		await page.setViewportSize({ width, height: 900 })
		await page.emulateMedia({ reducedMotion: 'reduce' }) // sonst bewegt sich der Bereich beim Messen
		await page.goto('/beispiel/')
		const visible = page.locator('.beitrag:visible')
		const more = page.getByRole('button', { name: 'Weiterlesen' })
		const total = await page.locator('.beitrag').count()
		expect(total).toBeGreaterThan(8)

		await more.scrollIntoViewIfNeeded()
		const [wall, button] = [await page.locator('.wand').boundingBox(), await more.boundingBox()]
		expect(button.y).toBeGreaterThanOrEqual(wall.y + wall.height)
		expect(Math.abs(button.x + button.width - wall.x - wall.width)).toBeLessThan(2)
		expect(button.width < wall.width / 2).toBe(width === 1280)

		await more.focus()
		for (let shown = 8; shown < total; shown += 8) {
			await expect(visible).toHaveCount(shown)
			await page.keyboard.press('Enter')
			await expect(page.locator('.beitrag').nth(shown)).toBeFocused()
			if (shown + 8 < total) {
				await more.focus()
			}
		}
		await expect(visible).toHaveCount(total)
		await expect(more).toBeHidden()

		// Ein Netzwerk zeigt ohnehin alles, „Alle“ beginnt wieder mit acht
		await page.locator('button[data-filter=facebook]').click()
		await expect(more).toBeHidden()
		await page.locator('button[data-filter=alle]').click()
		await expect(visible).toHaveCount(8)
		await expect(more).toBeVisible()
	})
}

test('YouTube wird erst nach dem Klick geladen', async ({ page }) => {
	const requests = []
	await page.route('https://www.youtube-nocookie.com/**', (route) => {
		requests.push(route.request().url())
		return route.fulfill({ contentType: 'text/html', body: 'Video' })
	})
	await page.goto('/beispiel/')
	const video = page.locator('button[data-video]:visible').first()
	await video.scrollIntoViewIfNeeded()
	expect(requests).toEqual([])
	await video.click()
	await expect(page.locator('.beitrag iframe')).toBeVisible()
	await expect(page.locator('.beitrag:has(iframe) .beitrag__titel')).toHaveText('Beispielvideo 2')
	await expect.poll(() => requests).toEqual(['https://www.youtube-nocookie.com/embed/Beispiel002?autoplay=1'])
})

for (const width of [390, 1280]) {
	test(`gleicht dem freigegebenen Design bei ${width} px`, async ({ browser }) => {
		const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' })
		const shots = []
		for (const folder of ['vorlage', 'referenz']) {
			const page = await context.newPage()
			await page.goto(`/${folder}/`)
			await loadImages(page)
			shots.push(await page.screenshot({ fullPage: true }))
			await openDetails(page)
			shots.push(await page.screenshot({ fullPage: true }))
			await page.close()
		}
		expect(shots[0].equals(shots[2]), 'zugeklappt').toBe(true)
		expect(shots[1].equals(shots[3]), 'aufgeklappt').toBe(true)
		await context.close()
	})
}

test('große Veranstaltungen lassen sich durchblättern', async ({ page }) => {
	await page.goto('/beispiel/')
	const carousel = page.locator('.veranstaltungen')
	const state = carousel.locator('.veranstaltungen__stand')
	const next = carousel.getByRole('button', { name: 'Nächste Veranstaltung' })
	await expect(carousel.locator('h2')).toHaveText(['Großes Frühlingskonzert', 'Sommerfest am Probenraum', 'Weihnachtskonzert'])
	// Erst hinscrollen: Beim Einblenden bewegt sich der Block, ein Klick im selben Moment ginge daneben
	await next.evaluate((button) => button.scrollIntoView({ block: 'center' }))
	await expect(state).toHaveText('1 von 3')
	await next.click()
	await expect(state).toHaveText('2 von 3')
	await expect(carousel.getByRole('heading', { name: 'Sommerfest' })).toBeInViewport()
	await expect(carousel.getByRole('heading', { name: 'Frühlingskonzert' })).not.toBeInViewport()
	await next.click()
	await expect(state).toHaveText('3 von 3')
	await next.click()
	await expect(state).toHaveText('1 von 3')
	await carousel.getByRole('button', { name: 'Vorherige Veranstaltung' }).click()
	await expect(state).toHaveText('3 von 3')
})

for (const width of [390, 1280]) {
	test(`Fotos öffnen sich groß und lassen sich durchblättern bei ${width} px`, async ({ browser }) => {
		const context = await browser.newContext({ viewport: { width, height: 800 }, reducedMotion: 'reduce' })
		const page = await context.newPage()
		const problems = []
		page.on('console', (message) => message.type() === 'error' && !message.text().includes('404') && problems.push(message.text()))
		page.on('pageerror', (error) => problems.push(error.message))
		await page.goto('/beispiel/')
		const dialog = page.getByRole('dialog')
		const large = dialog.getByRole('img')
		const second = page.locator('.galerie').getByRole('button', { name: 'Foto 2 groß zeigen' })
		const small = await second.locator('img').boundingBox()

		await second.focus()
		await page.keyboard.press('Enter')
		await expect(dialog).toBeVisible()
		await expect(large).toHaveAttribute('alt', 'Beispielfoto 2')
		await expect(dialog.getByText('2 von 5')).toBeVisible()
		await expect.poll(async () => (await large.boundingBox()).width).toBeGreaterThan(small.width * 1.5)
		const box = await large.boundingBox()
		expect(box.x >= 0 && box.y >= 0 && box.x + box.width <= width && box.y + box.height <= 800).toBe(true)
		expect(Math.abs(box.width / box.height - 1.5)).toBeLessThan(0.02)

		await dialog.getByRole('button', { name: 'Nächstes Foto' }).click()
		await expect(large).toHaveAttribute('alt', 'Beispielfoto 3')
		await page.keyboard.press('ArrowLeft')
		await page.keyboard.press('ArrowLeft')
		await page.keyboard.press('ArrowLeft')
		await expect(dialog.getByText('5 von 5')).toBeVisible()
		const { violations } = await new AxeBuilder({ page }).include('.lichtbild').analyze()
		expect(violations.map(({ id }) => id)).toEqual([])

		await page.keyboard.press('Escape')
		await expect(dialog).toBeHidden()
		await expect(second).toBeFocused()

		// Die Schüler haben ihre eigene Galerie, ein Klick neben das Foto schließt
		await page.locator('.fotos button').last().click()
		await expect(dialog.getByText('4 von 4')).toBeVisible()
		await page.mouse.click(5, 300)
		await expect(dialog).toBeHidden()
		expect(problems).toEqual([])
		await context.close()
	})
}

test('Wischen blättert im großen Foto', async ({ page }) => {
	await page.goto('/beispiel/')
	await page.locator('.galerie button').first().click()
	const dialog = page.getByRole('dialog')
	const swipe = (from, to) => dialog.evaluate((element, [from, to]) => {
		const fire = (type, key, x) => element.dispatchEvent(Object.assign(new Event(type), { [key]: [{ clientX: x, clientY: 300 }] }))
		fire('touchstart', 'touches', from)
		fire('touchend', 'changedTouches', to)
	}, [from, to])
	await swipe(300, 100)
	await expect(dialog.getByText('2 von 5')).toBeVisible()
	await swipe(100, 120)
	await expect(dialog.getByText('2 von 5')).toBeVisible()
	await swipe(100, 300)
	await expect(dialog.getByText('1 von 5')).toBeVisible()
})

for (const [width, beside] of [[390, false], [1280, true]]) {
	test(`Bild des Orchesters steht richtig zum Text bei ${width} px`, async ({ browser }) => {
		const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' })
		const page = await context.newPage()
		await page.goto('/beispiel/')
		await loadImages(page)
		const box = (selector) => page.locator(`#orchester .orchester ${selector}`).first().boundingBox()
		const [text, chart, image] = [await box('p'), await box('.besetzung'), await box('img')]
		expect(chart.y).toBeGreaterThan(text.y)
		expect(image.x > text.x + text.width - 1).toBe(beside)
		expect(image.y < chart.y).toBe(beside)
		await context.close()
	})
}

test('das Bild einer Veranstaltung ist verlinkt', async ({ page }) => {
	await page.goto('/beispiel/')
	await expect(page.getByRole('link', { name: 'Plakat zum Frühlingskonzert' })).toHaveAttribute('href', 'https://example.org/plakat')
	await expect(page.locator('.highlight__bild a')).toHaveCount(1)
})
