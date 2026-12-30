<template>
	<aside class="preview" aria-label="Vorschau">
		<div class="preview__bar">
			<h2>{{ release ? `Stand vom ${release.name}` : 'Vorschau' }}</h2>
			<NcButton v-if="release" variant="primary" @click="$emit('closeRelease')">
				Zurück zum Entwurf
			</NcButton>
			<NcCheckboxRadioSwitch
				v-model="device"
				type="radio"
				name="device"
				value="desktop">
				Computer
			</NcCheckboxRadioSwitch>
			<NcCheckboxRadioSwitch
				v-model="device"
				type="radio"
				name="device"
				value="phone">
				Handy
			</NcCheckboxRadioSwitch>
			<NcButton
				variant="tertiary"
				aria-label="Vorschau ausblenden"
				title="Vorschau ausblenden"
				@click="$emit('hide')">
				<template #icon>
					<NcIconSvgWrapper :path="mdiArrowCollapseRight" />
				</template>
			</NcButton>
		</div>
		<div ref="stage" class="preview__stage">
			<!-- Ohne allow-same-origin: Inhalte der Seite kommen nicht an die Nextcloud heran -->
			<iframe
				name="easywebseite-vorschau"
				title="Vorschau der Webseite"
				sandbox="allow-scripts"
				:style="frameStyle" />
		</div>
		<form
			ref="form"
			method="post"
			target="easywebseite-vorschau"
			:action="`${url}#${anchor}`">
			<input type="hidden" name="requesttoken" :value="token">
			<input type="hidden" name="stand" :value="release?.id ?? 0">
		</form>
	</aside>
</template>

<script setup>
import { mdiArrowCollapseRight } from '@mdi/js'
import { getRequestToken, onRequestTokenUpdate } from '@nextcloud/auth'
import { generateUrl } from '@nextcloud/router'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'

const props = defineProps({
	revision: { type: Number, required: true },
	anchor: { type: String, required: true },
	/** Ändert sich mit neuen Fotos und Terminen */
	sources: { type: Object, required: true },
	/** Früherer Stand, der statt des Entwurfs gezeigt wird */
	release: { type: Object, default: null },
})
defineEmits(['closeRelease', 'hide'])

const url = generateUrl('/apps/easywebseitegenerator/vorschau')
const token = ref(getRequestToken())
onRequestTokenUpdate((newToken) => {
	token.value = newToken
})

const form = ref(null)
const stage = ref(null)
const device = ref('desktop')
const size = ref({ width: 600, height: 800 })

const frameStyle = computed(() => {
	const width = device.value === 'phone' ? 390 : 1280
	const scale = Math.min(1, size.value.width / width)
	return {
		width: `${width}px`,
		height: `${size.value.height / scale}px`,
		transform: `scale(${scale})`,
		marginInlineStart: `${Math.max(0, (size.value.width - width * scale) / 2)}px`,
	}
})

const observer = new ResizeObserver(([entry]) => {
	size.value = { width: entry.contentRect.width, height: entry.contentRect.height }
})
onMounted(() => {
	observer.observe(stage.value)
	form.value.submit()
})
onBeforeUnmount(() => observer.disconnect())

watch(() => [props.revision, props.anchor, props.release, props.sources], async () => {
	await nextTick()
	form.value.submit()
})
</script>

<style scoped>
.preview { display: flex; flex-direction: column; min-width: 0; height: 100%; border-inline-start: 1px solid var(--color-border); }
.preview__bar { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; padding: 8px 16px; }
.preview__bar h2 { margin: 0; flex: 1; font-size: 18px; }
.preview__stage { position: relative; flex: 1; min-height: 0; overflow: hidden; background: var(--color-background-dark); }
/* Aus dem Fluss genommen, sonst vergrößert der Rahmen die Fläche, nach der er sich richtet */
.preview__stage iframe { position: absolute; inset-block-start: 0; inset-inline-start: 0; border: 0; background: #fff; transform-origin: 0 0; }
</style>
