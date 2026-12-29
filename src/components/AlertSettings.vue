<template>
	<form class="settings" @submit.prevent="save">
		<p>Klappt etwas dreimal hintereinander nicht, kommt eine E-Mail, und noch eine, sobald es wieder läuft.</p>
		<NcTextField
			v-model="email"
			type="email"
			label="E-Mail-Adresse"
			helperText="Leer lassen für keine E-Mails" />
		<NcButton type="submit" variant="primary" :disabled="busy">
			E-Mail-Adresse speichern
		</NcButton>
		<NcNoteCard v-if="result" :type="result.ok ? 'success' : 'warning'" :text="result.message" />
	</form>
</template>

<script setup>
import { ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import { send, settings } from '../settings.js'

const email = ref(settings.social.alertEmail)
const busy = ref(false)
const result = ref(null)

/** Speichert die Adresse. Der Server schickt gleich eine Testnachricht. */
async function save() {
	busy.value = true
	result.value = null
	result.value = await send('put', 'stoerung', { email: email.value })
	busy.value = false
}
</script>

<style scoped>
.settings { display: flex; flex-direction: column; align-items: flex-start; gap: 16px; max-width: 480px; }
.settings > :deep(.input-field), .settings > :deep(.notecard), .settings > :deep(.v-select) { width: 100%; margin: 0; }
</style>
