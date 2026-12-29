import axios from '@nextcloud/axios'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import { reactive } from 'vue'

/** Gespeicherte Einstellungen: sources, social und target */
export const settings = reactive(loadState('easywebseitegenerator', 'settings'))

/**
 * Speichert eine Einstellung und übernimmt den neuen Stand aus der Antwort.
 *
 * @param {string} method put oder delete
 * @param {string} name quellen, ablage, youtube, meta oder stoerung
 * @param {object} [values] Angaben
 * @return {Promise<object>} Antwort mit ok und message
 */
export async function send(method, name, values) {
	try {
		const { data } = await axios({ method, url: generateUrl(`/apps/easywebseitegenerator/einstellungen/${name}`), data: values })
		for (const key of ['sources', 'social', 'target']) {
			if (data[key]) {
				settings[key] = data[key]
			}
		}
		return { ok: true, ...data }
	} catch ({ response }) {
		return { ok: false, failed: true, message: response?.data?.message ?? 'Das hat nicht geklappt. Bitte versuche es noch einmal.' }
	}
}
