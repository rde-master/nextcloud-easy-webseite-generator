<template>
	<NcContent appName="easywebseitegenerator">
		<NcAppNavigation aria-label="Bereiche der Webseite">
			<template #list>
				<NcAppNavigationCaption name="Inhalte" />
				<NcAppNavigationItem
					v-for="item in sections"
					:key="item.id"
					:name="item.name"
					:active="item.id === section.id"
					@click.prevent="section = item">
					<template #icon>
						<NcIconSvgWrapper :path="hasErrors(item.id) ? mdiAlertCircleOutline : item.icon" />
					</template>
				</NcAppNavigationItem>
				<NcAppNavigationCaption name="Einstellungen" />
				<NcAppNavigationItem
					v-for="item in settingsSections"
					:key="item.id"
					:name="item.name"
					:active="item.id === section.id"
					@click.prevent="section = item">
					<template #icon>
						<NcIconSvgWrapper :path="item.icon" />
					</template>
				</NcAppNavigationItem>
			</template>
		</NcAppNavigation>

		<NcAppContent>
			<div class="editor" :class="{ 'editor--wide': !previewShown }">
				<div class="editor__form">
					<PublishBar
						v-model:published="published"
						class="editor__publish"
						:draft="serverBase"
						:revision="revision"
						:saved="saved"
						:ready="settings.target.type !== ''"
						:address="settings.target.address"
						@view="viewed = $event"
						@restored="restored" />
					<h1>{{ section.name }}</h1>
					<p v-if="!settingsSections.includes(section)" class="editor__status" role="status">
						{{ status }}
					</p>

					<NcNoteCard v-if="conflict" type="warning" :heading="`${conflict.user} hat gleichzeitig etwas geändert`">
						<p>Betroffen: {{ conflict.names }}. Welche Fassung soll gelten?</p>
						<div class="editor__choice">
							<NcButton variant="primary" @click="resolve(false)">
								Fassung von {{ conflict.user }} übernehmen
							</NcButton>
							<NcButton @click="resolve(true)">
								Meine Fassung behalten
							</NcButton>
						</div>
					</NcNoteCard>
					<NcNoteCard v-if="failed" type="error">
						<p>{{ failed }}</p>
						<NcButton @click="save">
							Erneut versuchen
						</NcButton>
					</NcNoteCard>
					<NcNoteCard v-if="section.note" type="info" :text="section.note" />

					<FormField
						v-for="field in section.fields"
						:key="`${section.id}.${field.key}`"
						v-model="content[section.id][field.key]"
						:field="field"
						:path="`${section.id}.${field.key}`"
						:errors="errors" />
					<EventList v-if="section.id === 'events'" />
					<PostList
						v-if="section.id === 'news'"
						v-model:hidden="content.news.hidden"
						v-model:pinned="content.news.pinned"
						v-model:order="content.news.order"
						:shown="content.news"
						:accent="content.general.accentColor" />
					<PhotoList v-if="section.id === 'photos'" />
					<VisitStats
						v-if="section.id === 'statistics'"
						:enabled="content.statistics.enabled"
						:publishedEnabled="published?.statistics.enabled ?? false" />
					<SourceStatus v-if="section.id === 'status'" />
					<SourceSettings v-if="section.id === 'sources'" />
					<TargetSettings v-if="section.id === 'target'" />
					<NetworkSettings v-if="section.id === 'networks'" />
					<AlertSettings v-if="section.id === 'alerts'" />
					<ContentTransfer
						v-if="section.id === 'transfer'"
						:content="content"
						:revision="revision"
						:saved="saved"
						@imported="restored" />
				</div>
				<SitePreview
					v-if="previewShown"
					class="editor__preview"
					:revision="revision"
					:anchor="section.anchor"
					:release="viewed"
					:sources="sources"
					@closeRelease="viewed = null"
					@hide="previewShown = false" />
				<div v-else class="editor__show">
					<NcButton
						variant="tertiary"
						aria-label="Vorschau einblenden"
						title="Vorschau einblenden"
						@click="previewShown = true">
						<template #icon>
							<NcIconSvgWrapper :path="mdiArrowCollapseLeft" />
						</template>
					</NcButton>
				</div>
			</div>
		</NcAppContent>
	</NcContent>
</template>

<script setup>
import { mdiAlertCircleOutline, mdiArrowCollapseLeft } from '@mdi/js'
import axios from '@nextcloud/axios'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import { computed, onBeforeUnmount, onMounted, provide, ref, shallowRef, watch } from 'vue'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcAppNavigation from '@nextcloud/vue/components/NcAppNavigation'
import NcAppNavigationCaption from '@nextcloud/vue/components/NcAppNavigationCaption'
import NcAppNavigationItem from '@nextcloud/vue/components/NcAppNavigationItem'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcContent from '@nextcloud/vue/components/NcContent'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import AlertSettings from './components/AlertSettings.vue'
import ContentTransfer from './components/ContentTransfer.vue'
import EventList from './components/EventList.vue'
import FormField from './components/FormField.vue'
import NetworkSettings from './components/NetworkSettings.vue'
import PhotoList from './components/PhotoList.vue'
import PostList from './components/PostList.vue'
import PublishBar from './components/PublishBar.vue'
import SitePreview from './components/SitePreview.vue'
import SourceSettings from './components/SourceSettings.vue'
import SourceStatus from './components/SourceStatus.vue'
import TargetSettings from './components/TargetSettings.vue'
import VisitStats from './components/VisitStats.vue'
import { merge } from './merge.js'
import { sections, settingsSections } from './sections.js'
import { settings } from './settings.js'
import { sources } from './sources.js'

const SAVE_DELAY = 800
const copy = (value) => JSON.parse(JSON.stringify(value))

const draft = loadState('easywebseitegenerator', 'draft')
const publishing = loadState('easywebseitegenerator', 'publishing')
const published = shallowRef(publishing.published)
const viewed = shallowRef(null)
const section = shallowRef(sections[0])

// Gilt nur für diesen Browser
const PREVIEW_KEY = 'easywebseitegenerator-vorschau'
const previewShown = ref(localStorage.getItem(PREVIEW_KEY) !== 'aus')
watch(previewShown, (isShown) => localStorage.setItem(PREVIEW_KEY, isShown ? 'an' : 'aus'))
// Ein früherer Stand ist nur in der Vorschau zu sehen
watch(viewed, (release) => {
	previewShown.value ||= release !== null
})

const content = ref(copy(draft.content))
const revision = ref(draft.revision)
const errors = ref({})
const conflict = shallowRef(null)
const failed = ref('')
const saving = ref(false)
const dirty = ref(false)

// Bildbeschreibungen gehören zum Foto, nicht zur Stelle auf der Webseite
provide('descriptions', {
	get: (id) => content.value.photos.alts.find((row) => row.id === id)?.text ?? '',
	set: (id, text) => {
		const { alts } = content.value.photos
		const row = alts.find((entry) => entry.id === id)
		if (row) {
			row.text = text
		} else {
			alts.push({ id, text })
		}
	},
})

// Stand beim letzten Speichern, einmal wie eingegeben und einmal wie vom Server bereinigt
let mineBase = copy(draft.content)
const serverBase = shallowRef(draft.content)
let timer

const saved = computed(() => !dirty.value && !saving.value && !conflict.value && !failed.value && Object.keys(errors.value).length === 0)

const status = computed(() => {
	if (saving.value) {
		return 'Wird gespeichert …'
	}
	if (Object.keys(errors.value).length > 0) {
		const names = sections.filter(({ id }) => hasErrors(id)).map(({ name }) => name)
		return `Noch nicht gespeichert. Bitte prüfen: ${names.join(', ')}`
	}
	if (conflict.value || failed.value) {
		return 'Noch nicht gespeichert'
	}
	return dirty.value ? 'Änderungen werden gleich gespeichert' : 'Entwurf gespeichert'
})

watch(content, () => {
	dirty.value = JSON.stringify(content.value) !== JSON.stringify(mineBase)
	clearTimeout(timer)
	if (dirty.value && !conflict.value) {
		timer = setTimeout(save, SAVE_DELAY)
	}
}, { deep: true })

/**
 * @param {string} id Bereich
 * @return {boolean} ob der Bereich ungültige Eingaben enthält
 */
function hasErrors(id) {
	return Object.keys(errors.value).some((path) => path.startsWith(`${id}.`))
}

/** Speichert den Entwurf. Läuft schon ein Speichern, folgt das nächste danach. */
async function save() {
	if (saving.value) {
		return
	}
	saving.value = true
	failed.value = ''
	const sent = copy(content.value)
	let again = true
	try {
		const { data } = await axios.put(generateUrl('/apps/easywebseitegenerator/entwurf'), { revision: revision.value, content: sent })
		mineBase = sent
		serverBase.value = data.content
		revision.value = data.revision
		errors.value = {}
	} catch ({ response }) {
		if (response?.status === 409) {
			applyConflict(response.data)
		} else if (response?.status === 422) {
			errors.value = response.data.errors
			again = JSON.stringify(content.value) !== JSON.stringify(sent)
		} else {
			failed.value = 'Der Entwurf konnte nicht gespeichert werden. Deine Eingaben sind noch da, bitte lass die Seite offen.'
			again = false
		}
	}
	saving.value = false
	dirty.value = JSON.stringify(content.value) !== JSON.stringify(mineBase)
	if (dirty.value && again && !conflict.value) {
		clearTimeout(timer)
		timer = setTimeout(save, SAVE_DELAY)
	}
}

/**
 * Übernimmt fremde Änderungen. Nur bei Änderungen im selben Bereich muss die Person entscheiden.
 *
 * @param {{content: object, revision: number, user: string}} theirs neuer Stand auf dem Server
 */
function applyConflict(theirs) {
	const { content: merged, conflicts } = merge(content.value, mineBase, theirs.content, serverBase.value)
	mineBase = copy(theirs.content)
	serverBase.value = theirs.content
	revision.value = theirs.revision
	if (conflicts.length > 0) {
		conflict.value = {
			user: theirs.user,
			ids: conflicts,
			names: sections.filter(({ id }) => conflicts.includes(id)).map(({ name }) => name).join(', '),
		}
	}
	content.value = copy(merged)
}

/**
 * @param {boolean} keepMine ob die eigene Fassung gelten soll
 */
function resolve(keepMine) {
	const { ids } = conflict.value
	conflict.value = null
	if (!keepMine) {
		const next = copy(content.value)
		ids.forEach((id) => {
			next[id] = copy(serverBase.value[id])
		})
		content.value = next
	}
	save()
}

/**
 * Zeigt den wiederhergestellten Stand als neuen Entwurf.
 *
 * @param {{content: object, revision: number}} data Antwort des Servers
 */
function restored(data) {
	mineBase = copy(data.content)
	serverBase.value = data.content
	revision.value = data.revision
	content.value = copy(data.content)
	viewed.value = null
}

/**
 * Warnt vor dem Schließen, solange etwas ungespeichert ist.
 *
 * @param {Event} event Ereignis des Browsers
 */
function warn(event) {
	if (dirty.value || saving.value) {
		event.preventDefault()
	}
}
onMounted(() => window.addEventListener('beforeunload', warn))
onBeforeUnmount(() => window.removeEventListener('beforeunload', warn))
</script>

<style scoped>
.editor { display: grid; grid-template-columns: minmax(320px, 2fr) 3fr; grid-template-rows: minmax(0, 1fr); height: 100%; }
.editor--wide { grid-template-columns: minmax(0, 1fr) auto; }
.editor__show { padding: 8px; border-inline-start: 1px solid var(--color-border); }
.editor__form { display: flex; flex-direction: column; gap: 20px; padding: 16px 24px 64px; overflow-y: auto; }
.editor__publish { padding-inline-start: 32px; }
.editor__form h1 { margin: 0; font-size: 24px; font-weight: bold; }
.editor__status { color: var(--color-text-maxcontrast); }
.editor__choice { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
@media (max-width: 1100px) {
	.editor, .editor--wide { grid-template-columns: 1fr; grid-template-rows: none; height: auto; }
	.editor__form { overflow-y: visible; }
	.editor__preview { height: 80vh; border-top: 1px solid var(--color-border); }
}
</style>
