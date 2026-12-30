<template>
	<img
		v-if="source"
		class="thumb"
		:src="source"
		:alt="alt"
		draggable="false">
	<span v-else ref="placeholder" class="thumb" />
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { sources, thumbnail } from '../sources.js'

const props = defineProps({
	path: { type: String, required: true },
	alt: { type: String, default: '' },
})
const placeholder = ref(null)
const source = ref('')

/** Lädt das Bild. Fehlt es, bleibt die graue Fläche stehen. */
async function load() {
	const { path } = props
	try {
		const loaded = await thumbnail(path)
		if (path === props.path) {
			source.value = loaded
		}
	} catch {
		source.value = ''
	}
}

// Erst laden, wenn das Bild zu sehen ist
const observer = new IntersectionObserver((entries) => {
	if (entries.some((entry) => entry.isIntersecting)) {
		observer.disconnect()
		load()
	}
})
onMounted(() => observer.observe(placeholder.value))
onBeforeUnmount(() => observer.disconnect())
watch([() => props.path, sources], load)
</script>

<style scoped>
.thumb { display: block; width: 100%; aspect-ratio: 4 / 3; object-fit: contain; border-radius: var(--border-radius-large); background: var(--color-background-dark); }
</style>
