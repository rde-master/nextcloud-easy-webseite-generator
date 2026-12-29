/**
 * Gleiche Regeln wie Html::safeUrl auf dem Server, dazu Hilfe bei fehlendem https://.
 *
 * @param {string} input Eingabe
 * @return {?string} Adresse für den Link, null wenn sie nicht erlaubt ist
 */
export function linkTarget(input) {
	const text = input.trim()
	if (/^[^\s@/:]+@[^\s@/:]+\.[^\s@/:]+$/.test(text)) {
		return `mailto:${text}`
	}
	const url = /^(www\.)?[\p{L}\d-]+(\.[\p{L}\d-]+)*\.\p{L}{2,}([/?#]|$)/u.test(text) ? `https://${text}` : text
	return isAllowed(url) ? url : null
}

/**
 * @param {string} url Adresse
 * @return {boolean} ob der Server diesen Link behält
 */
export function isAllowed(url) {
	// eslint-disable-next-line no-control-regex
	return !/[\x00-\x20\x7F\\]/.test(url) && /^(https:\/\/[^/?#]|mailto:.|tel:\+?\d)/i.test(url)
}

/**
 * Überschriften gibt es im Text nur in zwei Größen, die Seite selbst hat schon eine.
 *
 * @param {string} html eingefügtes HTML
 * @return {string} HTML mit passenden Überschriften
 */
export function alignHeadings(html) {
	return html
		.replace(/<(\/?)h[12](?=[\s>])/gi, '<$1h3')
		.replace(/<(\/?)h[56](?=[\s>])/gi, '<$1h4')
}
