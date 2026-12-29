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
	sources.value = (await axios.get(url('/quellen'))).data
}

/**
 * Lädt ein Vorschaubild. Ein normales <img> ginge nicht, weil auch diese Route den CSRF-Schlüssel verlangt.
 *
 * @param {number} id Kennung des Fotos
 * @return {Promise<string>} Adresse für <img>
 */
export function thumbnail(id) {
	if (!thumbnails.has(id)) {
		const loading = axios.get(url(`/fotos/${id}`), { responseType: 'blob' }).then(({ data }) => URL.createObjectURL(data))
		loading.catch(() => thumbnails.delete(id))
		thumbnails.set(id, loading)
	}
	return thumbnails.get(id)
}
