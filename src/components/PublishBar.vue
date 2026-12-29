<template>
	<div class="bar">
		<NcButton variant="primary" :disabled="!canPublish || busy" @click="confirming = true">
			Veröffentlichen
		</NcButton>
		<NcButton @click="openHistory">
			Frühere Stände
		</NcButton>
		<p class="bar__status" role="status">
			{{ status }}
			<a
				v-if="address && published"
				:href="address"
				target="_blank"
				rel="noreferrer noopener">Webseite öffnen</a>
		</p>
		<NcNoteCard v-if="error" type="error" :text="error" />

		<NcDialog v-model:open="confirming" name="Webseite veröffentlichen?" :buttons="confirmButtons">
			<p>Danach sehen alle Besucher den Stand aus der Vorschau.</p>
			<NcNoteCard v-if="missing.length > 0" type="warning">
				Noch leer: {{ missing.join(' und ') }}. Beides gehört auf jede öffentliche Webseite.
			</NcNoteCard>
		</NcDialog>

		<NcDialog v-model:open="historyOpen" name="Frühere Stände" size="normal">
			<p v-if="history.length === 0">
				Bisher wurde noch nichts veröffentlicht.
			</p>
			<ul v-else class="history">
				<li v-for="entry in history" :key="entry.id">
					<template v-if="entry.action === 'publish'">
						<span class="history__text"><strong>{{ formatTime(entry.time) }}</strong><br>veröffentlicht von {{ entry.user }}</span>
						<NcButton :aria-label="`Stand vom ${formatTime(entry.time)} ansehen`" @click="view(entry)">
							Ansehen
						</NcButton>
						<NcButton :aria-label="`Stand vom ${formatTime(entry.time)} wiederherstellen`" @click="restoring = entry">
							Wiederherstellen
						</NcButton>
					</template>
					<span v-else class="history__text history__note">{{ formatTime(entry.time) }}: {{ entry.user }} hat {{ describe(entry.releaseId) }} als Entwurf wiederhergestellt</span>
				</li>
			</ul>
		</NcDialog>

		<NcDialog
			v-if="restoring"
			open
			name="Stand wiederherstellen?"
			:message="`Der jetzige Entwurf wird durch den Stand vom ${formatTime(restoring.time)} ersetzt. Die Webseite ändert sich erst, wenn du danach veröffentlichst.`"
			:buttons="restoreButtons"
			@update:open="restoring = null" />
	</div>
</template>

<script setup>
import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import { computed, ref, shallowRef } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'

const published = defineModel('published', { type: Object, default: null })
const props = defineProps({
	/** Entwurf, wie er auf dem Server liegt */
	draft: { type: Object, required: true },
	revision: { type: Number, required: true },
	/** Ob alle Eingaben gespeichert sind */
	saved: { type: Boolean, required: true },
	ready: { type: Boolean, required: true },
	address: { type: String, required: true },
})
const emit = defineEmits(['view', 'restored'])
const busy = ref(false)
const progress = ref('')
const error = ref('')
const confirming = ref(false)
const historyOpen = ref(false)
const history = shallowRef([])
const restoring = shallowRef(null)

const changed = computed(() => JSON.stringify(props.draft) !== JSON.stringify(published.value))
const canPublish = computed(() => props.ready && props.saved && props.revision > 0)
const missing = computed(() => [
	props.draft.legal.imprint === '' && 'Impressum',
	props.draft.legal.privacy === '' && 'Datenschutz',
].filter(Boolean))

const status = computed(() => {
	if (busy.value) {
		return progress.value
	}
	if (!props.ready) {
		return 'Zum Veröffentlichen fehlt noch der Webspace. Richte ihn links in den Einstellungen ein.'
	}
	if (!published.value) {
		return 'Noch nicht veröffentlicht'
	}
	return changed.value ? 'Es gibt unveröffentlichte Änderungen' : 'Die Webseite ist auf dem neuesten Stand'
})

const confirmButtons = [
	{ label: 'Abbrechen' },
	{ label: 'Jetzt veröffentlichen', variant: 'primary', callback: () => { publish() } },
]
const restoreButtons = [
	{ label: 'Abbrechen' },
	{ label: 'Entwurf ersetzen', variant: 'primary', callback: () => { restore() } },
]

const url = (path) => generateUrl(`/apps/easywebseitegenerator${path}`)
const formatTime = (time) => new Date(time * 1000).toLocaleString('de-DE', { dateStyle: 'long', timeStyle: 'short' })

/**
 * @param {number} id Kennung eines Stands
 * @return {string} lesbare Bezeichnung
 */
function describe(id) {
	const release = history.value.find((entry) => entry.id === id)
	return release ? `den Stand vom ${formatTime(release.time)}` : 'einen älteren Stand'
}

/**
 * @param {Error} exception Fehler der Anfrage
 */
function fail(exception) {
	error.value = exception.response?.data?.message ?? 'Das hat nicht geklappt. Die Webseite ist unverändert. Bitte versuche es noch einmal.'
}

/** Überträgt den Entwurf in mehreren Schritten, bis nichts mehr fehlt. */
async function publish() {
	busy.value = true
	error.value = ''
	progress.value = 'Wird veröffentlicht …'
	try {
		const { data } = await axios.post(url('/veroeffentlichen'), { revision: props.revision })
		let left = -1
		while (left !== 0) {
			left = (await axios.post(url(`/veroeffentlichen/${data.id}`))).data.left
			progress.value = `Wird veröffentlicht … noch ${left} Dateien`
		}
		published.value = data.content
	} catch (exception) {
		fail(exception)
	}
	busy.value = false
}

/** Lädt und zeigt die früheren Stände. */
async function openHistory() {
	error.value = ''
	try {
		history.value = (await axios.get(url('/staende'))).data
		historyOpen.value = true
	} catch (exception) {
		fail(exception)
	}
}

/**
 * @param {object} entry Stand, den die Vorschau zeigen soll
 */
function view(entry) {
	historyOpen.value = false
	emit('view', { id: entry.id, name: formatTime(entry.time) })
}

/** Macht den gewählten Stand zum Entwurf. */
async function restore() {
	const { id } = restoring.value
	error.value = ''
	try {
		const { data } = await axios.post(url(`/staende/${id}/wiederherstellen`), { revision: props.revision })
		historyOpen.value = false
		emit('restored', data)
	} catch (exception) {
		fail(exception)
	}
}
</script>

<style scoped>
.bar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; }
.bar__status { flex: 1 1 100%; color: var(--color-text-maxcontrast); }
.bar__status a { text-decoration: underline; }
.history li { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 12px 0; border-bottom: 1px solid var(--color-border); }
.history__text { flex: 1; min-width: 200px; }
.history__note { color: var(--color-text-maxcontrast); }
</style>
