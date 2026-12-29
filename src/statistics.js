const pad = (number) => String(number).padStart(2, '0')
const utc = (day) => new Date(`${day}T00:00:00Z`)
const format = (day, options) => utc(day).toLocaleDateString('de-DE', { ...options, timeZone: 'UTC' })

/**
 * Säulen für die letzten 30 Tage oder 12 Monate. Tage ohne Besuch sind mit 0 dabei.
 *
 * @param {Array<{day: string, views: number, visitors: number, mobile: number, referrers: object}>} days Zahlen vom Server
 * @param {string} today heutiger Tag, zum Beispiel 2027-01-31
 * @param {string} range days oder months
 * @return {Array<{key: string, label: string, short: string, views: number, visitors: number, mobile: number}>}
 */
export function columns(days, today, range) {
	const result = []
	if (range === 'months') {
		const [year, month] = today.split('-').map(Number)
		for (let back = 11; back >= 0; back--) {
			const date = new Date(Date.UTC(year, month - 1 - back, 1))
			const key = `${date.getUTCFullYear()}-${pad(date.getUTCMonth() + 1)}`
			result.push({ key, label: format(`${key}-01`, { month: 'long', year: 'numeric' }), short: format(`${key}-01`, { month: 'short' }) })
		}
	} else {
		for (let back = 29; back >= 0; back--) {
			const date = utc(today)
			date.setUTCDate(date.getUTCDate() - back)
			const key = date.toISOString().slice(0, 10)
			result.push({ key, label: key === today ? 'Heute' : format(key, { weekday: 'long', day: 'numeric', month: 'long' }), short: format(key, { day: 'numeric', month: 'numeric' }) })
		}
	}
	return result.map((column) => ({ ...column, ...sum(days.filter(({ day }) => day.startsWith(column.key))) }))
}

/**
 * @param {Array<object>} rows Tage oder Säulen
 * @return {{views: number, visitors: number, mobile: number}} Summen
 */
export function sum(rows) {
	const total = (key) => rows.reduce((value, row) => value + row[key], 0)
	return { views: total('views'), visitors: total('visitors'), mobile: total('mobile') }
}

/**
 * @param {Array<{referrers: object}>} days Zahlen vom Server
 * @return {Array<{host: string, views: number}>} die zehn häufigsten Herkunftsseiten
 */
export function topReferrers(days) {
	const hosts = new Map()
	for (const { referrers } of days) {
		for (const [host, views] of Object.entries(referrers)) {
			hosts.set(host, (hosts.get(host) ?? 0) + views)
		}
	}
	return [...hosts].map(([host, views]) => ({ host, views })).sort((a, b) => b.views - a.views || a.host.localeCompare(b.host)).slice(0, 10)
}

/**
 * @param {number} value größter Wert
 * @return {number} runde gerade Zahl darüber für die Achse, damit auch die Mitte ganzzahlig ist
 */
export function axisMax(value) {
	for (let unit = 1; ; unit *= 10) {
		for (const step of [2, 4, 6, 8, 10]) {
			if (value <= step * unit) {
				return step * unit
			}
		}
	}
}
