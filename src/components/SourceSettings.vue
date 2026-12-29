<template>
	<form class="settings" @submit.prevent="save(form.user, form.folder, calendar?.id ?? '')">
		<NcNoteCard type="warning">
			Alles, was in diesem Ordner liegt, gilt als freigegeben und kann öffentlich im Internet erscheinen. Lege dort nur Fotos ab, für die alle abgebildeten Personen einverstanden sind, bei Kindern die Eltern.
		</NcNoteCard>
		<template v-if="settings.sources.editable">
			<NcTextField
				v-if="settings.sources.admin"
				v-model="form.user"
				label="Konto"
				helperText="Benutzername des Kontos, dem Ordner und Kalender gehören"
				autocomplete="off" />
			<p v-else>
				Termine und Fotos kommen aus deinem Konto „{{ form.user }}“. Auch Kalender und Ordner, die andere mit dir teilen, kannst du verwenden.
			</p>
			<NcTextField v-model="form.folder" label="Ordner" helperText="Fehlt er, wird er mit Unterordnern angelegt." />
			<NcSelect
				v-model="calendar"
				inputLabel="Kalender"
				placeholder="Kein Kalender"
				:options="calendars" />
			<p v-if="form.user !== settings.sources.user">
				Die Kalender dieses Kontos erscheinen nach dem Speichern.
			</p>
			<NcButton type="submit" variant="primary" :disabled="busy || !form.user">
				Speichern
			</NcButton>
		</template>
		<template v-else>
			<p>Termine und Fotos kommen aus dem Konto „{{ settings.sources.user }}“, Ordner „{{ settings.sources.folder }}“. Ändern können das nur diese Person und Administratoren.</p>
			<p>Du kannst stattdessen dein Konto verwenden. Dann verschwinden die bisherigen Termine und Fotos mit der nächsten Aktualisierung von der Webseite.</p>
			<NcButton :disabled="busy" @click="save(settings.sources.me, 'Webseite', '')">
				Mein Konto verwenden
			</NcButton>
		</template>
		<NcNoteCard v-if="result" :type="result.ok ? 'success' : 'error'" :text="result.message" />
	</form>
</template>

<script setup>
import { computed, ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import { send, settings } from '../settings.js'
import { reload } from '../sources.js'

const form = ref({ ...settings.sources })
const calendar = ref(findCalendar())
const busy = ref(false)
const result = ref(null)
const calendars = computed(() => form.value.user === settings.sources.user ? settings.sources.calendars : [])

/** @return {object|null} der gespeicherte Kalender in der Auswahl */
function findCalendar() {
	return settings.sources.calendars.find(({ id }) => id === settings.sources.calendar) ?? null
}

/**
 * @param {string} user Konto
 * @param {string} folder Ordner
 * @param {string} chosen Kennung des Kalenders oder leer
 */
async function save(user, folder, chosen) {
	busy.value = true
	result.value = null
	const answer = await send('put', 'quellen', { user, folder, calendar: chosen })
	if (answer.ok) {
		form.value = { ...settings.sources }
		calendar.value = findCalendar()
		answer.message = calendar.value
			? 'Gespeichert. Neue Termine und Fotos kommen jede Stunde von selbst. Sofort geht es unter „Status“ mit „Jetzt aktualisieren“.'
			: 'Gespeichert. Wähle jetzt noch den Kalender.'
		await reload().catch(() => {})
	}
	result.value = answer
	busy.value = false
}
</script>

<style scoped>
.settings { display: flex; flex-direction: column; align-items: flex-start; gap: 16px; max-width: 480px; }
.settings > :deep(.input-field), .settings > :deep(.notecard), .settings > :deep(.v-select) { width: 100%; margin: 0; }
</style>
