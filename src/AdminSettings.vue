<template>
	<NcSettingsSection name="Easy Webseite Generator" description="Mitglieder dieser Gruppe dürfen die Webseite bearbeiten. Auch Administratoren brauchen dafür die Mitgliedschaft.">
		<NcNoteCard v-if="!exists" type="warning">
			Die Gruppe „{{ settings.group }}“ gibt es noch nicht. Lege sie unter „Konten“ an oder wähle eine andere.
		</NcNoteCard>
		<NcSelect
			v-model="group"
			inputLabel="Gruppe für die Webseite"
			:options="settings.groups"
			:clearable="false"
			@update:modelValue="saveGroup" />
		<p role="status">
			{{ groupMessage }}
		</p>

		<form class="target" @submit.prevent="saveTarget">
			<h3>Webspace</h3>
			<p>Hier landet die fertige Webseite. Der Ordner muss leer sein und nur für diese Webseite gedacht.</p>
			<NcCheckboxRadioSwitch
				v-model="target.type"
				type="radio"
				name="target-type"
				value="local">
				Ordner auf diesem Server
			</NcCheckboxRadioSwitch>
			<NcCheckboxRadioSwitch
				v-model="target.type"
				type="radio"
				name="target-type"
				value="ftps">
				Anderer Webspace über FTPS (verschlüsselt)
			</NcCheckboxRadioSwitch>

			<NcTextField v-if="target.type === 'local'" v-model="target.path" label="Vollständiger Pfad des Ordners" />
			<template v-if="target.type === 'ftps'">
				<NcTextField v-model="target.host" label="Server" helperText="Der Name muss zum Zertifikat des Anbieters passen." />
				<NcInputField
					v-model="target.port"
					type="number"
					:min="1"
					:max="65535"
					label="Port" />
				<NcTextField v-model="target.user" label="Benutzername" autocomplete="off" />
				<NcPasswordField
					v-model="password"
					label="Passwort"
					autocomplete="new-password"
					:helperText="target.hasPassword ? 'Hinterlegt. Leer lassen, um es zu behalten.' : 'Fehlt noch'" />
				<NcTextField v-model="target.folder" label="Ordner" helperText="Leer lassen, wenn der Benutzer nur den Ordner der Webseite sieht." />
			</template>
			<NcTextField v-model="target.address" label="Adresse der Webseite" helperText="Freiwillig, zum Beispiel https://www.example.org" />

			<NcButton type="submit" variant="primary" :disabled="busy || !target.type">
				Speichern und prüfen
			</NcButton>
			<NcNoteCard v-if="result" :type="result.ok ? 'success' : 'warning'" :text="result.message" />
		</form>
	</NcSettingsSection>
</template>

<script setup>
import axios from '@nextcloud/axios'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import { ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcInputField from '@nextcloud/vue/components/NcInputField'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcPasswordField from '@nextcloud/vue/components/NcPasswordField'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcSettingsSection from '@nextcloud/vue/components/NcSettingsSection'
import NcTextField from '@nextcloud/vue/components/NcTextField'

const FAILED = 'Die Einstellung konnte nicht gespeichert werden.'
const settings = loadState('easywebseitegenerator', 'settings')
const exists = ref(settings.groupExists)
const group = ref(settings.groups.find(({ id }) => id === settings.group) ?? null)
const groupMessage = ref('')
const target = ref(settings.target)
const password = ref('')
const busy = ref(false)
const result = ref(null)

/** Speichert die gewählte Gruppe. */
async function saveGroup() {
	try {
		await axios.put(generateUrl('/apps/easywebseitegenerator/einstellungen'), { group: group.value.id })
		exists.value = true
		groupMessage.value = 'Gespeichert'
	} catch ({ response }) {
		groupMessage.value = response?.data?.message ?? FAILED
	}
}

/** Speichert das Ablageziel und zeigt, ob es funktioniert. */
async function saveTarget() {
	busy.value = true
	result.value = null
	try {
		const { type, path, host, port, user, folder, address } = target.value
		const { data } = await axios.put(generateUrl('/apps/easywebseitegenerator/einstellungen/ablage'), { type, path, host, port: Number(port), user, password: password.value, folder, address })
		result.value = data
		target.value = data.target
		password.value = ''
	} catch ({ response }) {
		result.value = { ok: false, message: response?.data?.message ?? FAILED }
	}
	busy.value = false
}
</script>

<style scoped>
.target { display: flex; flex-direction: column; align-items: flex-start; gap: 12px; max-width: 480px; margin-top: 24px; }
.target h3 { margin: 0; font-weight: bold; }
</style>
