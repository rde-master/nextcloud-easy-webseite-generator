<template>
	<div class="richtext">
		<!-- eslint-disable-next-line vuejs-accessibility/label-has-for -- Klick auf die Beschriftung setzt den Cursor in den Text -->
		<span :id="`${id}-label`" class="richtext__label" @click="editor?.commands.focus()">{{ label }}</span>
		<div class="richtext__box" :class="{ 'richtext__box--error': error }">
			<!-- Ohne mousedown bleibt der Cursor beim Klick auf einen Knopf im Text -->
			<div
				class="richtext__tools"
				role="group"
				:aria-label="`${label}: Formatierung`"
				@mousedown.prevent>
				<NcButton
					v-for="tool in tools"
					:key="tool.name"
					variant="tertiary"
					:aria-label="tool.name"
					:title="tool.name"
					:pressed="tool.active === undefined ? undefined : active[tool.name]"
					:disabled="source !== null && tool.name !== CODE"
					@click="tool.run()">
					<template #icon>
						<NcIconSvgWrapper :path="tool.icon" />
					</template>
				</NcButton>
			</div>
			<form v-if="address !== null" class="richtext__link" @submit.prevent="applyLink">
				<NcTextField
					ref="linkInput"
					v-model="address"
					label="Ziel des Links"
					:error="linkError"
					:helperText="linkError ? 'Bitte eine E-Mail-Adresse oder eine Adresse mit https:// eingeben.' : 'Leer lassen, um den Link zu entfernen.'"
					@keydown.esc.stop="closeLink" />
				<NcButton type="submit" variant="primary">
					Übernehmen
				</NcButton>
				<NcButton @click="closeLink">
					Abbrechen
				</NcButton>
			</form>
			<div v-show="source === null" ref="host" class="richtext__text" />
			<textarea
				v-if="source !== null"
				v-model="source"
				class="richtext__source"
				rows="12"
				spellcheck="false"
				:aria-label="`${label}: HTML-Code`"
				@input="applySource" />
		</div>
		<p :id="`${id}-hint`" :class="{ richtext__error: error }">
			{{ error || (source === null ? '' : 'Erlaubt sind Absätze, Überschriften, Listen, Links, fett, kursiv und unterstrichen. Alles andere entfällt.') }}
		</p>
	</div>
</template>

<script setup>
import {
	mdiCodeTags,
	mdiFormatBold,
	mdiFormatClear,
	mdiFormatHeader1,
	mdiFormatHeader2,
	mdiFormatItalic,
	mdiFormatListBulleted,
	mdiFormatListNumbered,
	mdiFormatUnderline,
	mdiLinkVariant,
	mdiRedo,
	mdiUndo,
} from '@mdi/js'
import { Editor } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import { nextTick, onBeforeUnmount, onMounted, ref, shallowRef, useId, watch } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import { alignHeadings, isAllowed, linkTarget } from '../richtext.js'

const value = defineModel({ type: String, required: true })
const props = defineProps({
	label: { type: String, required: true },
	error: { type: String, default: '' },
})
const CODE = 'HTML-Code'
const id = useId()
const host = ref(null)
const linkInput = ref(null)
const editor = shallowRef(null)
const active = ref({})
/** Ziel des Links, solange es eingegeben wird, sonst null */
const address = ref(null)
const linkError = ref(false)
/** HTML-Code, solange er bearbeitet wird, sonst null */
const source = ref(null)
let last = value.value

const run = (command, ...options) => () => editor.value.chain().focus()[command](...options).run()
const tools = [
	{ name: 'Fett', icon: mdiFormatBold, active: ['bold'], run: run('toggleBold') },
	{ name: 'Kursiv', icon: mdiFormatItalic, active: ['italic'], run: run('toggleItalic') },
	{ name: 'Unterstrichen', icon: mdiFormatUnderline, active: ['underline'], run: run('toggleUnderline') },
	{ name: 'Große Überschrift', icon: mdiFormatHeader1, active: ['heading', { level: 3 }], run: run('toggleHeading', { level: 3 }) },
	{ name: 'Kleine Überschrift', icon: mdiFormatHeader2, active: ['heading', { level: 4 }], run: run('toggleHeading', { level: 4 }) },
	{ name: 'Aufzählung', icon: mdiFormatListBulleted, active: ['bulletList'], run: run('toggleBulletList') },
	{ name: 'Nummerierte Liste', icon: mdiFormatListNumbered, active: ['orderedList'], run: run('toggleOrderedList') },
	{ name: 'Link', icon: mdiLinkVariant, active: ['link'], run: openLink },
	{ name: 'Formatierung entfernen', icon: mdiFormatClear, run: () => editor.value.chain().focus().clearNodes().unsetAllMarks().run() },
	{ name: 'Rückgängig', icon: mdiUndo, run: run('undo') },
	{ name: 'Wiederholen', icon: mdiRedo, run: run('redo') },
	{ name: CODE, icon: mdiCodeTags, active: [], run: toggleSource },
]

/** Merkt sich, welche Formate an der Stelle des Cursors gelten. */
function updateActive() {
	active.value = Object.fromEntries(tools.filter(({ active }) => active).map(({ name, active }) => [name, name === CODE ? source.value !== null : editor.value.isActive(...active)]))
}

/** Gibt den Text weiter. Ein leerer Editor gilt als leeres Feld. */
function publish() {
	last = editor.value.isEmpty ? '' : editor.value.getHTML()
	value.value = last
}

/** Öffnet das Feld für das Ziel, bei einem vorhandenen Link mit dessen Adresse. */
async function openLink() {
	address.value = editor.value.getAttributes('link').href ?? ''
	linkError.value = false
	await nextTick()
	linkInput.value.focus()
}

/** Schließt das Feld für das Ziel. */
function closeLink() {
	address.value = null
	editor.value.commands.focus()
}

/** Setzt oder entfernt den Link. Ohne markierten Text wird die Adresse eingefügt. */
function applyLink() {
	const chain = editor.value.chain().focus().extendMarkRange('link')
	if (address.value.trim() === '') {
		chain.unsetLink().run()
		address.value = null
		return
	}
	const href = linkTarget(address.value)
	linkError.value = href === null
	if (href === null) {
		return
	}
	if (editor.value.state.selection.empty && !editor.value.isActive('link')) {
		chain.insertContent({ type: 'text', text: address.value.trim(), marks: [{ type: 'link', attrs: { href } }] }).run()
	} else {
		chain.setLink({ href }).run()
	}
	address.value = null
}

/** Wechselt zwischen Text und HTML-Code. */
function toggleSource() {
	address.value = null
	source.value = source.value === null ? (editor.value.isEmpty ? '' : editor.value.getHTML().replace(/(<\/(?:p|h3|h4|ul|ol|li)>|<(?:ul|ol)>)(?=<)/g, '$1\n')) : null
	updateActive()
}

/** Der Editor liest den Code und behält nur, was er kennt. */
function applySource() {
	editor.value.commands.setContent(alignHeadings(source.value), { emitUpdate: false })
	publish()
}

onMounted(() => {
	editor.value = new Editor({
		element: host.value,
		content: value.value,
		injectCSS: false,
		extensions: [StarterKit.configure({
			blockquote: false,
			code: false,
			codeBlock: false,
			horizontalRule: false,
			strike: false,
			heading: { levels: [3, 4] },
			link: { openOnClick: false, defaultProtocol: 'https', isAllowedUri: isAllowed, HTMLAttributes: { target: null, rel: null } },
		})],
		editorProps: {
			attributes: {
				role: 'textbox',
				'aria-multiline': 'true',
				'aria-labelledby': `${id}-label`,
				'aria-describedby': `${id}-hint`,
			},
			transformPastedHTML: alignHeadings,
		},
		onUpdate: publish,
		onTransaction: () => editor.value && updateActive(),
	})
	updateActive()
})
onBeforeUnmount(() => editor.value?.destroy())

// Von außen geändert, zum Beispiel durch einen Import oder eine andere Person
watch(value, (html) => {
	if (html !== last) {
		last = html
		source.value = null
		editor.value?.commands.setContent(html, { emitUpdate: false })
		updateActive()
	}
})
watch(() => props.error, (error) => editor.value?.view.dom.setAttribute('aria-invalid', String(error !== '')))
</script>

<style scoped>
.richtext { display: flex; flex-direction: column; gap: 4px; }
.richtext__label { font-weight: bold; }
.richtext p { color: var(--color-text-maxcontrast); }
.richtext p.richtext__error { color: var(--color-text-error, var(--color-error-text)); }
.richtext__box { border: 2px solid var(--color-border-maxcontrast); border-radius: var(--border-radius-element, var(--border-radius-large)); background: var(--color-main-background); overflow: clip; }
.richtext__box:focus-within { border-color: var(--color-main-text); }
.richtext__box--error { border-color: var(--color-border-error, var(--color-error)); }
.richtext__tools { display: flex; flex-wrap: wrap; gap: 2px; padding: 4px; border-bottom: 1px solid var(--color-border); }
.richtext__link { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 8px; padding: 12px 8px; border-bottom: 1px solid var(--color-border); }
.richtext__link > :first-child { flex: 1 1 220px; }
.richtext__source { display: block; width: 100%; margin: 0; padding: 12px; border: 0; border-radius: 0; font-family: monospace; resize: vertical; }
.richtext__text { max-height: 60vh; overflow-y: auto; }
/* Nextcloud gibt bearbeitbaren Flächen sonst einen eigenen Rahmen und 130 Pixel Breite */
.richtext__text :deep(.ProseMirror) { width: 100% !important; min-height: 140px; margin: 0 !important; padding: 12px; border: 0 !important; box-shadow: none !important; outline: none !important; white-space: pre-wrap; overflow-wrap: break-word; }
.richtext__text :deep(.ProseMirror > * + *) { margin-top: 12px; }
.richtext__text :deep(p) { color: var(--color-main-text); }
.richtext__text :deep(h3) { margin-bottom: 0; font-size: 20px; font-weight: bold; }
.richtext__text :deep(h4) { margin-bottom: 0; font-size: 17px; font-weight: bold; }
.richtext__text :deep(strong) { font-weight: bold; }
.richtext__text :deep(em) { font-style: italic; }
.richtext__text :deep(ul), .richtext__text :deep(ol) { padding-inline-start: 24px; }
.richtext__text :deep(ul) { list-style: disc; }
.richtext__text :deep(ol) { list-style: decimal; }
.richtext__text :deep(a) { color: var(--color-primary-element); text-decoration: underline; cursor: text; }
</style>
