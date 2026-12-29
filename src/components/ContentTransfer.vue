<template>
	<div class="transfer">
		<h2>Exportieren</h2>
		<p>Speichert alle Texte und Angaben aus dem Entwurf als JSON-Datei auf deinem Gerät. Fotos stehen nur mit ihrem Dateinamen darin. Termine, Beiträge, Einstellungen und Zugangsdaten sind nicht enthalten.</p>
		<NcButton variant="primary" @click="download">
			Inhalte exportieren
		</NcButton>

		<h2>Importieren</h2>
		<p>Ersetzt den Entwurf durch eine exportierte Datei. Die Webseite ändert sich erst, wenn du danach veröffentlichst. Lege die Fotos vorher in den Fotoordner und klicke unter „Status“ auf „Jetzt aktualisieren“.</p>
		<NcButton :disabled="!saved || busy" @click="input.click()">
			Datei auswählen
		</NcButton>
		<input
			ref="input"
			type="file"
			accept=".json,application/json"
			aria-label="Datei zum Importieren"
			hidden
			@change="read">
		<NcNoteCard v-if="result" :type="result.type">
			<p>{{ result.message }}</p>
			<ul v-if="result.items?.length > 0" class="transfer__list">
				<li v-for="item in result.items" :key="item">
					{{ item }}
				</li>
			</ul>
		</NcNoteCard>

		<NcDialog
			v-if="pending"
			open
			name="Entwurf ersetzen?"
			:message="`Die Inhalte aus „${pending.name}“ ersetzen den jetzigen Entwurf. Willst du ihn behalten, brich ab und exportiere ihn zuerst.`"
			:buttons="buttons"
			@update:open="pending = null" />
	</div>
</template>

<script setup>
import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import { ref, shallowRef } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import { sections } from '../sections.js'
import { sources } from '../sources.js'
import { exportContent, importContent } from '../transfer.js'

const props = defineProps({
	content: { type: Object, required: true },
	revision: { type: Number, required: true },
	/** Ob alle Eingaben gespeichert sind */
	saved: { type: Boolean, required: true },
})
const emit = defineEmits(['imported'])
const MAX_SIZE = 2_000_000
const input = ref(null)
const busy = ref(false)
const pending = shallowRef(null)
const result = shallowRef(null)

const buttons = [
	{ label: 'Abbrechen' },
	{ label: 'Entwurf ersetzen', variant: 'primary', callback: () => { save() } },
]

/** Bietet den Entwurf als Datei an. */
function download() {
	const url = URL.createObjectURL(new Blob([exportContent(props.content, sources.value.photos, sections)], { type: 'application/json' }))
	const link = document.createElement('a')
	link.href = url
	link.download = `webseite-inhalte-${new Date().toLocaleDateString('sv-SE')}.json`
	link.click()
	setTimeout(() => URL.revokeObjectURL(url), 10_000)
}

/**
 * Liest die gewählte Datei und fragt dann nach.
 *
 * @param {Event} event Auswahl der Datei
 */
async function read({ target }) {
	const [file] = target.files
	result.value = null
	if (!file) {
		return
	}
	try {
		if (file.size > MAX_SIZE) {
			throw new Error('Die Datei ist zu groß. Möglich sind 2 MB.')
		}
		pending.value = { name: file.name, ...importContent(await file.text(), props.content, sources.value.photos, sections) }
	} catch ({ message }) {
		result.value = { type: 'error', message }
	}
	target.value = '' // damit sich dieselbe Datei noch einmal wählen lässt
}

/** Speichert die Inhalte als Entwurf. Der Server prüft dabei jedes Feld. */
async function save() {
	const { content, missing } = pending.value
	pending.value = null // sofort, weil NcDialog sein Schließen verspätet meldet und sonst den nächsten Dialog trifft
	busy.value = true
	try {
		const { data } = await axios.put(generateUrl('/apps/easywebseitegenerator/entwurf'), { revision: props.revision, content })
		emit('imported', data)
		result.value = missing.length > 0
			? { type: 'warning', message: 'Importiert. Diese Fotos liegen nicht im Fotoordner und fehlen deshalb:', items: missing }
			: { type: 'success', message: 'Importiert. Sieh dir die Vorschau an und veröffentliche, wenn alles passt.' }
	} catch ({ response }) {
		result.value = { type: 'error', ...explain(response) }
	}
	busy.value = false
}

/**
 * @param {object} [response] Antwort des Servers
 * @return {{message: string, items?: string[]}} verständlicher Fehler
 */
function explain(response) {
	if (response?.status === 409) {
		return { message: 'Der Entwurf wurde inzwischen geändert. Bitte lade die Seite neu und importiere dann noch einmal.' }
	}
	if (response?.status === 422 && response.data?.errors) {
		return {
			message: 'Nicht importiert, der Entwurf ist unverändert. Bitte berichtige in der Datei:',
			items: Object.entries(response.data.errors).map(([path, message]) => {
				const [id, key] = path.split('.')
				const section = sections.find((entry) => entry.id === id)
				const label = section?.fields.find((field) => field.key === key)?.label ?? key
				return `${section?.name ?? id}, ${label} (${path}): ${message}`
			}),
		}
	}
	return { message: 'Das hat nicht geklappt. Der Entwurf ist unverändert. Bitte versuche es noch einmal.' }
}
</script>

<style scoped>
.transfer { display: flex; flex-direction: column; align-items: flex-start; gap: 16px; max-width: 480px; }
.transfer h2 { margin: 0; font-size: 18px; font-weight: bold; }
.transfer h2:not(:first-child) { margin-top: 16px; }
.transfer__list { padding-inline-start: 20px; list-style: disc; overflow-wrap: anywhere; }
</style>
