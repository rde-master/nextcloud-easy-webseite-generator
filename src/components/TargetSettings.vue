<template>
	<form class="settings" @submit.prevent="save">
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
</template>

<script setup>
import { ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcInputField from '@nextcloud/vue/components/NcInputField'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcPasswordField from '@nextcloud/vue/components/NcPasswordField'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import { send, settings } from '../settings.js'

const target = ref({ ...settings.target })
const password = ref('')
const busy = ref(false)
const result = ref(null)

/** Speichert das Ablageziel und zeigt, ob es funktioniert. */
async function save() {
	busy.value = true
	result.value = null
	const { type, path, host, port, user, folder, address } = target.value
	result.value = await send('put', 'ablage', { type, path, host, port: Number(port), user, password: password.value, folder, address })
	if (!result.value.failed) {
		target.value = { ...settings.target }
		password.value = ''
	}
	busy.value = false
}
</script>

<style scoped>
.settings { display: flex; flex-direction: column; align-items: flex-start; gap: 16px; max-width: 480px; }
.settings > :deep(.input-field), .settings > :deep(.notecard), .settings > :deep(.v-select) { width: 100%; margin: 0; }
</style>
