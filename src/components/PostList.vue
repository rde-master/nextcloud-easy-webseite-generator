<template>
	<NcNoteCard v-if="sources.networks.length === 0" type="warning" text="Es ist noch kein Netzwerk verbunden. Das geht links in den Einstellungen unter „Netzwerke“." />
	<p v-else-if="sources.posts.length === 0">
		Noch keine Beiträge geladen. Unter „Status“ kannst du sie sofort holen.
	</p>
	<ul v-else class="posts">
		<li v-for="post in sources.posts" :key="post.id">
			<PhotoThumb :path="`/beitraege/${post.id}`" />
			<div>
				<strong>{{ post.title }}</strong>
				<p>{{ formatDate(post.time) }}, {{ post.networks.map((network) => NAMES[network]).join(' und ') }}</p>
				<NcCheckboxRadioSwitch
					type="switch"
					:modelValue="!isHidden(post)"
					:aria-label="`Auf der Webseite zeigen: ${post.title}`"
					@update:modelValue="show(post, $event)">
					Auf der Webseite zeigen
				</NcCheckboxRadioSwitch>
				<NcButton
					v-if="!isHidden(post)"
					:pressed="isPinned(post)"
					:aria-label="`Oben anheften: ${post.title}`"
					@click="pinned = isPinned(post) ? '' : post.id">
					{{ isPinned(post) ? 'Angeheftet' : 'Oben anheften' }}
				</NcButton>
			</div>
		</li>
	</ul>
</template>

<script setup>
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import PhotoThumb from './PhotoThumb.vue'
import { sources } from '../sources.js'

const hidden = defineModel('hidden', { type: Array, required: true })
const pinned = defineModel('pinned', { type: String, required: true })
const NAMES = { instagram: 'Instagram', facebook: 'Facebook', youtube: 'YouTube' }
const formatDate = (time) => new Date(time * 1000).toLocaleDateString('de-DE', { dateStyle: 'long' })
// Ein Beitrag aus zwei Netzwerken hat zwei Kennungen
const isHidden = (post) => post.ids.some((id) => hidden.value.includes(id))
const isPinned = (post) => post.ids.includes(pinned.value)

/**
 * @param {object} post Beitrag
 * @param {boolean} visible ob er auf der Webseite stehen soll
 */
function show(post, visible) {
	hidden.value = visible ? hidden.value.filter((id) => !post.ids.includes(id)) : [...hidden.value, post.id]
	if (!visible && isPinned(post)) {
		pinned.value = ''
	}
}
</script>

<style scoped>
.posts { display: flex; flex-direction: column; gap: 16px; }
.posts li { display: grid; grid-template-columns: 120px 1fr; gap: 12px; padding-bottom: 16px; border-bottom: 1px solid var(--color-border); }
.posts strong { overflow-wrap: anywhere; }
.posts p { color: var(--color-text-maxcontrast); }
</style>
