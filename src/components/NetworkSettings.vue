<template>
	<form class="settings" @submit.prevent="run('put', 'youtube', { channel })">
		<h2>YouTube</h2>
		<p v-if="settings.social.youtubeName">
			Verbunden mit „{{ settings.social.youtubeName }}“
		</p>
		<NcTextField
			v-model="channel"
			label="Kanal-ID"
			helperText="Beginnt mit UC. Sie steht bei YouTube unter Einstellungen → Erweiterte Einstellungen. Zum Trennen leeren."
			autocomplete="off" />
		<NcButton type="submit" variant="primary" :disabled="busy">
			YouTube speichern
		</NcButton>
		<NcNoteCard v-if="results.youtube" :type="results.youtube.ok ? 'success' : 'error'" :text="results.youtube.message" />
	</form>

	<form class="settings" @submit.prevent="connect">
		<h2>Facebook und Instagram</h2>
		<p>
			{{ settings.social.hasMetaToken
				? `Verbunden: Facebook-Seite „${settings.social.facebookName}“, ${settings.social.instagramName ? `Instagram „${settings.social.instagramName}“` : 'Instagram ist nicht verknüpft'}`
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
		<div class="settings__buttons">
			<NcButton type="submit" variant="primary" :disabled="busy || !meta.appId || !meta.secret || !meta.token">
				{{ settings.social.hasMetaToken ? 'Neu verbinden' : 'Verbinden' }}
			</NcButton>
			<NcButton v-if="settings.social.hasMetaToken" :disabled="busy" @click="run('delete', 'meta')">
				Trennen
			</NcButton>
		</div>
		<NcNoteCard v-if="results.meta" :type="results.meta.ok ? 'success' : 'error'" :text="results.meta.message" />
	</form>
</template>

<script setup>
import { ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcPasswordField from '@nextcloud/vue/components/NcPasswordField'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import MetaGuide from './MetaGuide.vue'
import { send, settings } from '../settings.js'
import { reload } from '../sources.js'

const channel = ref(settings.social.youtubeChannel)
const meta = ref({ appId: '', secret: '', token: '' })
const pages = ref([])
const page = ref(null)
const busy = ref(false)
const results = ref({})

/**
 * @param {string} method put oder delete
 * @param {string} name youtube oder meta
 * @param {object} [values] Angaben
 * @return {Promise<object>} Antwort
 */
async function run(method, name, values) {
	busy.value = true
	results.value[name] = null
	const answer = await send(method, name, values)
	if (answer.social) {
		channel.value = name === 'youtube' ? settings.social.youtubeChannel : channel.value
		await reload().catch(() => {})
	}
	results.value[name] = answer
	busy.value = false
	return answer
}

/** Verbindet die Seite. Verwaltet die Person mehrere, muss sie erst eine auswählen. */
async function connect() {
	const answer = await run('put', 'meta', { ...meta.value, page: page.value?.id ?? '' })
	if (answer.pages) {
		pages.value = answer.pages
		results.value.meta = { ok: true, message: 'Fast fertig: Wähle noch die Seite aus und klicke noch einmal auf den Knopf.' }
	} else if (answer.ok) {
		meta.value = { appId: '', secret: '', token: '' }
		pages.value = []
		page.value = null
	}
}
</script>

<style scoped>
.settings { display: flex; flex-direction: column; align-items: flex-start; gap: 16px; max-width: 480px; }
.settings > :deep(.input-field), .settings > :deep(.notecard), .settings > :deep(.v-select) { width: 100%; margin: 0; }
.settings + .settings { margin-top: 16px; }
.settings h2 { margin: 0; font-size: 18px; font-weight: bold; }
.settings__buttons { display: flex; gap: 8px; }
</style>
