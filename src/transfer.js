/**
 * Inhalte als JSON sichern und wieder einlesen. Fotos stehen darin mit Ordner und
 * Dateiname, weil ihre Kennungen nur in dieser einen Nextcloud gelten.
 */
const FORMAT = 'easywebseitegenerator'
const VERSION = 1

const photoFields = (sections) => sections.flatMap(({ id, fields }) => fields.filter(({ type }) => type === 'photo').map(({ key }) => [id, key]))
const pathOf = ({ folder, name }) => folder ? `${folder}/${name}` : name
const isObject = (value) => typeof value === 'object' && value !== null && !Array.isArray(value)
const copy = (value) => JSON.parse(JSON.stringify(value))

/**
 * @param {object} content Inhalte des Entwurfs
 * @param {Array<{id: number, folder: string, name: string}>} photos Fotos im Ordner
 * @param {Array<object>} sections Bereiche mit ihren Feldern
 * @return {string} Text der Datei
 */
export function exportContent(content, photos, sections) {
	const paths = new Map(photos.map((photo) => [photo.id, pathOf(photo)]))
	const result = copy(content)
	for (const [section, key] of photoFields(sections)) {
		result[section][key] = paths.get(result[section][key]) ?? ''
	}
	result.photos.alts = result.photos.alts
		.filter(({ id }) => paths.has(id))
		.map(({ id, text }) => ({ photo: paths.get(id), text }))
	return JSON.stringify({ format: FORMAT, version: VERSION, content: result }, null, '\t')
}

/**
 * Bereiche und Felder, die in der Datei fehlen, bleiben wie im jetzigen Entwurf.
 * Ob die Werte gültig sind, prüft der Server.
 *
 * @param {string} text Text der Datei
 * @param {object} current jetziger Entwurf
 * @param {Array<{id: number, folder: string, name: string}>} photos Fotos im Ordner
 * @param {Array<object>} sections Bereiche mit ihren Feldern
 * @return {{content: object, missing: string[]}} neue Inhalte und nicht gefundene Fotos
 */
export function importContent(text, current, photos, sections) {
	let file
	try {
		file = JSON.parse(text)
	} catch {
		throw new Error('Die Datei ist kein gültiges JSON.')
	}
	if (!isObject(file) || file.format !== FORMAT || !isObject(file.content)) {
		throw new Error('Diese Datei stammt nicht aus dem Export dieser App.')
	}
	if (file.version !== VERSION) {
		throw new Error('Diese Datei stammt aus einer anderen Version der App. Bitte aktualisiere zuerst die App.')
	}

	const ids = new Map(photos.map((photo) => [pathOf(photo), photo.id]))
	const missing = new Set()
	const find = (path) => {
		if (typeof path !== 'string' || path === '') {
			return 0
		}
		if (!ids.has(path)) {
			missing.add(path)
		}
		return ids.get(path) ?? 0
	}

	const content = copy(current)
	for (const section of Object.keys(content)) {
		const values = file.content[section]
		if (!isObject(values)) {
			continue
		}
		for (const key of Object.keys(content[section])) {
			if (Object.hasOwn(values, key)) {
				content[section][key] = values[key]
			}
		}
	}
	for (const [section, key] of photoFields(sections)) {
		if (isObject(file.content[section]) && Object.hasOwn(file.content[section], key)) {
			content[section][key] = find(file.content[section][key])
		}
	}
	if (Array.isArray(file.content.photos?.alts)) {
		content.photos.alts = file.content.photos.alts
			.filter(isObject)
			.map(({ photo, text: description }) => ({ id: find(photo), text: description }))
			.filter(({ id }) => id !== 0)
	}
	return { content, missing: [...missing] }
}
