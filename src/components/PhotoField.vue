<template>
	<fieldset class="photo">
		<legend>{{ label }}</legend>
		<p v-if="hint">
			{{ hint }}
		</p>
		<template v-if="photo">
			<PhotoThumb :path="`/fotos/${photo.id}`" class="photo__image" />
			<NcTextField
				v-if="!decorative"
				:modelValue="descriptions.get(photo.id)"
				:label="`Bildbeschreibung für ${photo.name}`"
				helperText="Kurz sagen, was zu sehen ist. Das wird blinden Menschen vorgelesen."
				@update:modelValue="descriptions.set(photo.id, $event)" />
		</template>
		<NcNoteCard v-else-if="value" type="warning" text="Das gewählte Foto liegt nicht mehr im Ordner. Bitte wähle ein anderes." />
		<div class="photo__buttons">
			<NcButton :aria-label="`${label}: Foto wählen`" @click="choosing = true">
				Foto wählen
			</NcButton>
			<NcButton v-if="value" :aria-label="`${label}: Foto entfernen`" @click="value = 0">
				Entfernen
			</NcButton>
		</div>

		<NcDialog v-model:open="choosing" :name="`${label} wählen`" size="large">
			<p v-if="sources.photos.length === 0">
				{{ sources.configured.folder
					? `Im Ordner „${sources.folder}“ liegen noch keine Fotos. Lege welche hinein und klicke unter „Status“ auf „Jetzt aktualisieren“.`
					: 'Es ist noch kein Fotoordner eingerichtet. Das geht links in den Einstellungen unter „Kalender und Fotos“.' }}
			</p>
			<ul v-else class="photo__grid">
				<li v-for="entry in sources.photos" :key="entry.id">
					<button type="button" :aria-pressed="entry.id === value" @click="choose(entry.id)">
						<PhotoThumb :path="`/fotos/${entry.id}`" />
						{{ entry.folder ? `${entry.folder}: ` : '' }}{{ entry.name }}
					</button>
				</li>
			</ul>
		</NcDialog>
	</fieldset>
</template>

<script setup>
import { computed, inject, ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import PhotoThumb from './PhotoThumb.vue'
import { sources } from '../sources.js'

const value = defineModel({ type: Number, required: true })
defineProps({
	label: { type: String, required: true },
	hint: { type: String, default: '' },
	/** Ohne Bildbeschreibung, weil das Bild nicht auf der Seite steht */
	decorative: { type: Boolean, default: false },
})
const descriptions = inject('descriptions')
const choosing = ref(false)
const photo = computed(() => sources.value.photos.find(({ id }) => id === value.value))

/**
 * @param {number} id Kennung des gewählten Fotos
 */
function choose(id) {
	value.value = id
	choosing.value = false
}
</script>

<style scoped>
.photo { display: flex; flex-direction: column; gap: 8px; margin: 0; padding: 0; border: 0; }
.photo legend { font-weight: bold; }
.photo p { color: var(--color-text-maxcontrast); }
.photo__image { max-width: 280px; }
.photo__buttons { display: flex; gap: 8px; }
.photo__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 12px; padding: 4px; }
.photo__grid button { width: 100%; height: 100%; margin: 0; padding: 8px; font-weight: normal; overflow-wrap: anywhere; white-space: normal; }
.photo__grid button[aria-pressed=true] { outline: 2px solid var(--color-primary-element); }
</style>
