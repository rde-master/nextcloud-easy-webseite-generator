<template>
	<img
		v-if="source"
		class="thumb"
		:src="source"
		alt="">
	<span v-else ref="placeholder" class="thumb" />
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { sources, thumbnail } from '../sources.js'

const props = defineProps({ id: { type: Number, required: true } })
const placeholder = ref(null)
const source = ref('')

/** Lädt das Bild. Fehlt es, bleibt die graue Fläche stehen. */
async function load() {
	const { id } = props
	try {
		const loaded = await thumbnail(id)
		if (id === props.id) {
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
watch([() => props.id, sources], load)
</script>

<style scoped>
.thumb { display: block; width: 100%; aspect-ratio: 4 / 3; object-fit: contain; border-radius: var(--border-radius-large); background: var(--color-background-dark); }
</style>
