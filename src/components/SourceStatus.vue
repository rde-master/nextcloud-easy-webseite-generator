<template>
	<div class="status">
		<p>Termine, Fotos und Dokumente werden jede Stunde von selbst geholt und veröffentlicht, Beiträge aus den Netzwerken alle vier Stunden. Texte gehen nur über „Veröffentlichen“ online.</p>
		<NcButton variant="primary" :disabled="busy" @click="refresh">
			Jetzt aktualisieren
		</NcButton>
		<p role="status">
			{{ message }}
		</p>
		<NcNoteCard
			v-for="entry in sources.status"
			:key="entry.name"
			:type="entry.error ? 'error' : (entry.succeededAt ? 'success' : 'info')"
			:heading="NAMES[entry.name]">
			<p v-if="entry.error">
				{{ entry.error }}
			</p>
			<p>{{ entry.succeededAt ? `Zuletzt erfolgreich: ${formatTime(entry.succeededAt)}` : 'Bisher noch nicht gelaufen' }}</p>
		</NcNoteCard>
		<NcNoteCard v-if="sources.problems.length > 0" type="warning" heading="Diese Dateien fehlen auf der Webseite">
			<ul>
				<li v-for="problem in sources.problems" :key="problem.id">
					{{ problem.folder ? `${problem.folder}/` : '' }}{{ problem.name }}: {{ problem.message }}
				</li>
			</ul>
		</NcNoteCard>
	</div>
</template>

<script setup>
import { ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import { sources, update } from '../sources.js'

const NAMES = { folder: 'Fotos und Dokumente', calendar: 'Kalender', instagram: 'Instagram', facebook: 'Facebook', youtube: 'YouTube', website: 'Webseite', visits: 'Besucherzähler' }
const busy = ref(false)
const message = ref('')
const formatTime = (time) => new Date(time * 1000).toLocaleString('de-DE', { dateStyle: 'long', timeStyle: 'short' })

/** Holt alles sofort, in mehreren Schritten. */
async function refresh() {
	busy.value = true
	message.value = 'Wird aktualisiert …'
	try {
		await update((left) => {
			message.value = left > 0 ? `Wird aktualisiert … noch ${left} Dateien` : 'Wird aktualisiert …'
		})
		message.value = sources.value.status.some(({ error }) => error) ? 'Es gab ein Problem, siehe unten.' : 'Alles ist auf dem neuesten Stand.'
	} catch ({ response }) {
		message.value = response?.data?.message ?? 'Das hat nicht geklappt. Bitte versuche es noch einmal.'
	}
	busy.value = false
}
</script>

<style scoped>
.status { display: flex; flex-direction: column; align-items: flex-start; gap: 12px; }
</style>
