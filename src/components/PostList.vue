<template>
	<NcNoteCard v-if="sources.networks.length === 0" type="warning" text="Es ist noch kein Netzwerk verbunden. Das geht links in den Einstellungen unter „Netzwerke“." />
	<p v-else-if="sources.posts.length === 0">
		Noch keine Beiträge geladen. Unter „Status“ kannst du sie sofort holen.
	</p>
	<div v-else class="posts">
		<h2>Reihenfolge auf der Webseite</h2>
		<p>Ziehe einen Beitrag an die Stelle, an der er stehen soll. Über das Menü auf dem Bild geht es auch ohne Maus. Neue Beiträge kommen von selbst nach oben.</p>
		<NcButton v-if="order.length > 0" @click="order = []">
			Wieder nach Datum sortieren
		</NcButton>
		<p class="hidden-visually" role="status">
			{{ message }}
		</p>
		<div class="areas" @dragover="hover" @drop.prevent="drop">
			<section v-for="group in groups" :key="group.id" :class="`areas__${group.id}`">
				<div v-if="group.id === 'older'" class="areas__line" :data-post="group.posts[0]?.id">
					<h3>Ältere Beiträge</h3>
					<p>{{ olderNote }}</p>
				</div>
				<ul :class="group.id" :aria-label="group.label">
					<PostTile
						v-for="post in group.posts"
						:key="post.id"
						:data-post="post.id"
						:post="post"
						:networks="namesOf(post)"
						:accent="accent"
						:big="post === visible[0]"
						:pinned="isPinned(post)"
						:over="dragged !== null && dragged !== post && target === post"
						draggable="true"
						@dragstart="start(post, $event)"
						@dragend="dragged = target = null">
						<NcActions :aria-label="`Beitrag bearbeiten: ${post.title}`" variant="tertiary" size="small">
							<NcActionButton closeAfterClick :disabled="post === visible[0]" @click="step(post, -1)">
								<template #icon>
									<NcIconSvgWrapper :path="mdiArrowLeft" />
								</template>
								Eins nach vorne
							</NcActionButton>
							<NcActionButton closeAfterClick :disabled="post === visible.at(-1)" @click="step(post, 1)">
								<template #icon>
									<NcIconSvgWrapper :path="mdiArrowRight" />
								</template>
								Eins nach hinten
							</NcActionButton>
							<NcActionButton v-if="group.id === 'older'" closeAfterClick @click="move(post, visible[0])">
								<template #icon>
									<NcIconSvgWrapper :path="mdiArrowCollapseUp" />
								</template>
								Ganz nach oben
							</NcActionButton>
							<NcActionButton v-else-if="visible.length > WALL" closeAfterClick @click="move(post, visible[WALL])">
								<template #icon>
									<NcIconSvgWrapper :path="mdiArrowCollapseDown" />
								</template>
								Zu den älteren
							</NcActionButton>
							<NcActionButton closeAfterClick @click="pinned = isPinned(post) ? '' : post.id">
								<template #icon>
									<NcIconSvgWrapper :path="isPinned(post) ? mdiPinOff : mdiPin" />
								</template>
								{{ isPinned(post) ? 'Nicht mehr anheften' : 'Oben anheften' }}
							</NcActionButton>
							<NcActionButton closeAfterClick @click="hide(post)">
								<template #icon>
									<NcIconSvgWrapper :path="mdiEyeOffOutline" />
								</template>
								Ausblenden
							</NcActionButton>
						</NcActions>
					</PostTile>
				</ul>
			</section>
		</div>

		<template v-if="hiddenPosts.length > 0">
			<h2>Ausgeblendet</h2>
			<ul class="older older--hidden" aria-label="Ausgeblendete Beiträge">
				<PostTile
					v-for="post in hiddenPosts"
					:key="post.id"
					:post="post"
					:networks="namesOf(post)"
					:accent="accent">
					<NcButton
						variant="tertiary"
						size="small"
						:aria-label="`Wieder zeigen: ${post.title}`"
						title="Wieder zeigen"
						@click="hidden = hidden.filter((id) => !post.ids.includes(id))">
						<template #icon>
							<NcIconSvgWrapper :path="mdiEyeOutline" />
						</template>
					</NcButton>
				</PostTile>
			</ul>
		</template>
	</div>
</template>

<script setup>
import { mdiArrowCollapseDown, mdiArrowCollapseUp, mdiArrowLeft, mdiArrowRight, mdiEyeOffOutline, mdiEyeOutline, mdiPin, mdiPinOff } from '@mdi/js'
import { computed, ref, shallowRef } from 'vue'
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcActions from '@nextcloud/vue/components/NcActions'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import PostTile from './PostTile.vue'
import { arrange, moveTo, WALL } from '../posts.js'
import { sources } from '../sources.js'

const hidden = defineModel('hidden', { type: Array, required: true })
const pinned = defineModel('pinned', { type: String, required: true })
const order = defineModel('order', { type: Array, required: true })
const props = defineProps({
	/** Welche Netzwerke die Webseite zeigt, zum Beispiel { instagram: true } */
	shown: { type: Object, required: true },
	accent: { type: String, required: true },
})
const NAMES = { instagram: 'Instagram', facebook: 'Facebook', youtube: 'YouTube' }

// Ein Beitrag aus zwei Netzwerken hat zwei Kennungen
const isHidden = (post) => post.ids.some((id) => hidden.value.includes(id))
const isPinned = (post) => post.ids.includes(pinned.value)
const networksOf = (post) => post.networks.filter((network) => props.shown[network])
const namesOf = (post) => networksOf(post).map((network) => NAMES[network])

const all = computed(() => arrange(sources.value.posts, order.value, pinned.value))
const active = computed(() => all.value.filter((post) => networksOf(post).length > 0))
const visible = computed(() => active.value.filter((post) => !isHidden(post)))
const hiddenPosts = computed(() => active.value.filter(isHidden))
const groups = computed(() => [
	{ id: 'wall', label: 'Beiträge auf der Webseite', posts: visible.value.slice(0, WALL) },
	{ id: 'older', label: 'Ältere Beiträge', posts: visible.value.slice(WALL) },
])
const olderNote = computed(() => {
	if (visible.value.length <= WALL) {
		return `Hier stehen Beiträge, sobald es mehr als ${WALL} sind.`
	}
	return new Set(visible.value.flatMap(networksOf)).size > 1
		? 'Auf der Webseite sind sie erst zu sehen, wenn jemand dort ein Netzwerk auswählt.'
		: 'Auf der Webseite sind sie nicht zu sehen.'
})

const message = ref('')
const dragged = shallowRef(null)
const target = shallowRef(null)

/**
 * @param {object} post Beitrag
 * @param {object} place Beitrag, dessen Platz er einnimmt
 */
function move(post, place) {
	const next = moveTo(all.value, post, place)
	if (isPinned(post)) {
		pinned.value = '' // sonst bliebe er trotzdem oben
	}
	order.value = next
	message.value = `${post.title}: jetzt an Stelle ${visible.value.indexOf(post) + 1} von ${visible.value.length}`
}

/**
 * @param {object} post Beitrag
 * @param {number} by -1 nach vorne, 1 nach hinten
 */
function step(post, by) {
	move(post, visible.value[visible.value.indexOf(post) + by])
}

/** @param {object} post Beitrag */
function hide(post) {
	hidden.value = [...hidden.value, post.id]
	if (isPinned(post)) {
		pinned.value = ''
	}
	message.value = `${post.title}: ausgeblendet`
}

/**
 * @param {object} post Beitrag
 * @param {DragEvent} event Beginn des Ziehens
 */
function start(post, event) {
	event.dataTransfer.effectAllowed = 'move'
	event.dataTransfer.setData('text/plain', post.title) // ohne Daten zieht Firefox nicht
	dragged.value = post
}

/**
 * Merkt sich das Ziel. In den Lücken dazwischen gilt das letzte weiter.
 *
 * @param {DragEvent} event Bewegung beim Ziehen
 */
function hover(event) {
	if (!dragged.value) {
		return // Fremdes, zum Beispiel eine Datei
	}
	event.preventDefault()
	const id = event.target.closest?.('[data-post]')?.dataset.post
	target.value = visible.value.find((post) => post.id === id) ?? target.value
}

/** Legt den gezogenen Beitrag ab. */
function drop() {
	if (dragged.value && target.value && dragged.value !== target.value) {
		move(dragged.value, target.value)
	}
	dragged.value = target.value = null
}
</script>

<style scoped>
.posts { display: flex; flex-direction: column; align-items: stretch; gap: 16px; }
.posts > :deep(button) { align-self: flex-start; }
.posts h2, .posts h3 { margin: 0; font-size: 18px; font-weight: bold; }
.posts p { color: var(--color-text-maxcontrast); }
/* Bei genug Platz stehen die älteren daneben, dann ist beim Ziehen alles zu sehen */
.posts { container-type: inline-size; }
.areas { display: grid; gap: 16px; }
.areas__older { padding-top: 12px; border-top: 3px solid var(--color-border-dark); }
.areas__line { margin-bottom: 12px; }
@container (min-width: 760px) {
	.areas { grid-template-columns: 440px minmax(0, 1fr); gap: 20px; }
	.areas__older { padding: 0; padding-inline-start: 20px; border-top: 0; border-inline-start: 3px solid var(--color-border-dark); }
}
/* Vier Spalten wie .wand in site/style.css am Computer, nur kleiner */
.wall, .older { display: grid; grid-auto-flow: dense; gap: 8px; }
.wall { grid-template-columns: repeat(4, minmax(0, 1fr)); max-width: 440px; }
.older { grid-template-columns: repeat(auto-fill, minmax(90px, 104px)); }
.older--hidden :deep(.tile__image) { opacity: .5; }
</style>
