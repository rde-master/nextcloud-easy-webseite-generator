import axios from '@nextcloud/axios'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import { shallowRef } from 'vue'

const url = (path) => generateUrl(`/apps/easywebseitegenerator${path}`)
const thumbnails = new Map()

/** Fotos, Dokumente, Termine und Status der Quellen */
export const sources = shallowRef(loadState('easywebseitegenerator', 'sources'))

/**
 * Holt neue Termine und Fotos und aktualisiert die Webseite.
 *
 * @param {(left: number) => void} onProgress erhält die Zahl der offenen Dateien
 */
export async function update(onProgress) {
	let left = -1
	while (left !== 0) {
		left = (await axios.post(url('/quellen/aktualisieren'))).data.left
		onProgress(left)
	}
	thumbnails.clear()
	await reload()
}

/** Liest den Stand der Quellen neu, zum Beispiel nach geänderten Einstellungen. */
export async function reload() {
	sources.value = (await axios.get(url('/quellen'))).data
}

/**
 * Lädt ein Vorschaubild. Ein normales <img> ginge nicht, weil auch diese Route den CSRF-Schlüssel verlangt.
 *
 * @param {string} path /fotos/… oder /beitraege/…
 * @return {Promise<string>} Adresse für <img>
 */
export function thumbnail(path) {
	if (!thumbnails.has(path)) {
		const loading = axios.get(url(path), { responseType: 'blob' }).then(({ data }) => URL.createObjectURL(data))
		loading.catch(() => thumbnails.delete(path))
		thumbnails.set(path, loading)
	}
	return thumbnails.get(path)
}
