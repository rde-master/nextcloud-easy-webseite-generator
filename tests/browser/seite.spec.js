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
