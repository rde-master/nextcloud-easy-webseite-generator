<template>
	<form class="connection" @submit.prevent="send('put', 'youtube', { channel: social.youtubeChannel })">
		<h3>YouTube</h3>
		<p v-if="social.youtubeName">
			Verbunden mit „{{ social.youtubeName }}“
		</p>
		<NcTextField
			v-model="social.youtubeChannel"
			label="Kanal-ID"
			helperText="Beginnt mit UC. Sie steht bei YouTube unter Einstellungen → Erweiterte Einstellungen. Zum Trennen leeren."
			autocomplete="off" />
		<NcButton type="submit" variant="primary" :disabled="busy">
			YouTube speichern
		</NcButton>
		<NcNoteCard v-if="results.youtube" :type="results.youtube.ok ? 'success' : 'error'" :text="results.youtube.message" />
	</form>

	<form class="connection" @submit.prevent="connect">
		<h3>Facebook und Instagram</h3>
		<p>
			{{ social.hasMetaToken
				? `Verbunden: Facebook-Seite „${social.facebookName}“, ${social.instagramName ? `Instagram „${social.instagramName}“` : 'Instagram ist nicht verknüpft'}`
				: 'Noch nicht verbunden' }}
		</p>
		<MetaGuide />
		<NcTextField v-model="meta.appId" label="App-ID" autocomplete="off" />
		<NcPasswordField v-model="meta.secret" label="App-Geheimcode" autocomplete="new-password" />
		<NcPasswordField
			v-model="meta.token"
			label="Zugriffsschlüssel"
			autocomplete="new-password"
			helperText="Diese drei Angaben werden nur einmal zum Verbinden benutzt und nicht gespeichert." />
		<NcSelect
			v-if="pages.length > 0"
			v-model="page"
			inputLabel="Welche Seite gehört zum Verein?"
			:options="pages"
			:clearable="false" />
		<div class="connection__buttons">
			<NcButton type="submit" variant="primary" :disabled="busy || !meta.appId || !meta.secret || !meta.token">
				{{ social.hasMetaToken ? 'Neu verbinden' : 'Verbinden' }}
			</NcButton>
			<NcButton v-if="social.hasMetaToken" :disabled="busy" @click="send('delete', 'meta')">
				Trennen
			</NcButton>
		</div>
		<NcNoteCard v-if="results.meta" :type="results.meta.ok ? 'success' : 'error'" :text="results.meta.message" />
	</form>

	<form class="connection" @submit.prevent="send('put', 'stoerung', { email: social.alertEmail })">
		<h3>Störungen melden</h3>
		<p>Klappt etwas dreimal hintereinander nicht, kommt eine E-Mail, und noch eine, sobald es wieder läuft.</p>
		<NcTextField
			v-model="social.alertEmail"
			type="email"
			label="E-Mail-Adresse"
			helperText="Leer lassen für keine E-Mails" />
		<NcButton type="submit" variant="primary" :disabled="busy">
			E-Mail-Adresse speichern
		</NcButton>
		<NcNoteCard v-if="results.stoerung" :type="results.stoerung.ok ? 'success' : 'warning'" :text="results.stoerung.message" />
	</form>
</template>

<script setup>
import axios from '@nextcloud/axios'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import { ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcPasswordField from '@nextcloud/vue/components/NcPasswordField'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import MetaGuide from './MetaGuide.vue'

const social = ref(loadState('easywebseitegenerator', 'settings').social)
const meta = ref({ appId: '', secret: '', token: '' })
const pages = ref([])
const page = ref(null)
const busy = ref(false)
const results = ref({})

/**
 * @param {string} method put oder delete
 * @param {string} name youtube, meta oder stoerung
 * @param {object} [values] Angaben
 * @return {Promise<object|null>} Antwort oder null bei einem Fehler
 */
async function send(method, name, values) {
	busy.value = true
	results.value[name] = null
	let data = null
	try {
		data = (await axios({ method, url: generateUrl(`/apps/easywebseitegenerator/einstellungen/${name}`), data: values })).data
		if (data.social) {
			social.value = data.social
			results.value[name] = { ok: data.ok, message: data.message }
		}
	} catch ({ response }) {
		results.value[name] = { ok: false, message: response?.data?.message ?? 'Das hat nicht geklappt. Bitte versuche es noch einmal.' }
	}
	busy.value = false
	return data
}

/** Verbindet die Seite. Verwaltet die Person mehrere, muss sie erst eine auswählen. */
async function connect() {
	const data = await send('put', 'meta', { ...meta.value, page: page.value?.id ?? '' })
	if (data?.pages) {
		pages.value = data.pages
		results.value.meta = { ok: true, message: 'Fast fertig: Wähle noch die Seite aus und klicke noch einmal auf den Knopf.' }
	} else if (data) {
		meta.value = { appId: '', secret: '', token: '' }
		pages.value = []
		page.value = null
	}
}
</script>

<style scoped>
.connection { display: flex; flex-direction: column; align-items: flex-start; gap: 12px; max-width: 480px; margin-top: 24px; }
.connection h3 { margin: 0; font-weight: bold; }
.connection__buttons { display: flex; gap: 8px; }
</style>
