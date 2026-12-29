<template>
	<div class="photos">
		<NcNoteCard v-if="sources.photos.length === 0" type="info" text="Hier erscheinen die Fotos, sobald welche im Ordner der Webseite liegen." />
		<template v-else>
			<p>Beschreibe kurz, was zu sehen ist. Das wird blinden Menschen vorgelesen und hilft bei der Suche.</p>
			<NcNoteCard v-if="missing > 0" type="warning" :text="missing === 1 ? 'Bei 1 Foto fehlt die Beschreibung.' : `Bei ${missing} Fotos fehlt die Beschreibung.`" />
			<NcNoteCard v-else type="success" text="Alle Fotos haben eine Beschreibung." />
			<ul>
				<li v-for="photo in sources.photos" :key="photo.id">
					<PhotoThumb :path="`/fotos/${photo.id}`" />
					<NcTextField
						:modelValue="descriptions.get(photo.id)"
						:label="photo.folder ? `${photo.folder}: ${photo.name}` : photo.name"
						@update:modelValue="descriptions.set(photo.id, $event)" />
				</li>
			</ul>
		</template>
	</div>
</template>

<script setup>
import { computed, inject } from 'vue'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import PhotoThumb from './PhotoThumb.vue'
import { sources } from '../sources.js'

const descriptions = inject('descriptions')
const missing = computed(() => sources.value.photos.filter(({ id }) => descriptions.get(id).trim() === '').length)
</script>

<style scoped>
.photos ul { display: flex; flex-direction: column; gap: 16px; margin-top: 16px; }
.photos li { display: grid; grid-template-columns: 120px 1fr; align-items: center; gap: 12px; }
</style>
