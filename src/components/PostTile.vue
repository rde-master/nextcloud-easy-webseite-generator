<template>
	<li
		class="tile"
		:class="{ 'tile--video': post.isVideo, 'tile--big': big && !post.isVideo, 'tile--over': over }"
		:title="post.title">
		<div class="tile__image">
			<PhotoThumb class="tile__photo" :path="`/beitraege/${post.id}`" />
			<svg
				v-if="post.isVideo"
				class="tile__play"
				viewBox="0 0 68 48"
				aria-hidden="true">
				<rect
					width="68"
					height="48"
					rx="12"
					:fill="accent" />
				<path d="M27 14 47 24 27 34z" fill="#FFF" />
			</svg>
		</div>
		<div class="tile__text">
			<span class="tile__networks">
				<NcIconSvgWrapper
					v-for="network in networks"
					:key="network"
					inline
					:size="16"
					:path="NETWORKS[network].icon"
					:name="NETWORKS[network].name"
					:style="{ color: accent }" />
			</span>
			<strong>{{ post.title }}</strong>
		</div>
		<span v-if="pinned" class="tile__pin"><NcIconSvgWrapper :path="mdiPin" :size="16" name="Angeheftet" /></span>
		<div class="tile__menu">
			<slot />
		</div>
	</li>
</template>

<script setup>
import { mdiFacebook, mdiInstagram, mdiPin, mdiYoutube } from '@mdi/js'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import PhotoThumb from './PhotoThumb.vue'

defineProps({
	post: { type: Object, required: true },
	/** Netzwerke, in denen der Beitrag gezeigt wird */
	networks: { type: Array, required: true },
	accent: { type: String, required: true },
	/** Der erste Beitrag ist auf der Webseite groß */
	big: { type: Boolean, default: false },
	pinned: { type: Boolean, default: false },
	/** Ein gezogener Beitrag würde hier landen */
	over: { type: Boolean, default: false },
})

const NETWORKS = {
	instagram: { name: 'Instagram', icon: mdiInstagram },
	facebook: { name: 'Facebook', icon: mdiFacebook },
	youtube: { name: 'YouTube', icon: mdiYoutube },
}

</script>

<style scoped>
/* Aufbau wie .beitrag in site/style.css */
.tile { position: relative; display: flex; flex-direction: column; min-width: 0; border: 1px solid var(--color-border-dark); border-radius: 8px; background: var(--color-main-background); }
.tile[draggable=true], .tile[draggable=true] * { cursor: grab; }
.tile__image { position: relative; flex: none; aspect-ratio: 1; overflow: hidden; border-radius: 7px 7px 0 0; background: var(--color-background-dark); }
.tile__photo { position: absolute; inset: 0; height: 100%; aspect-ratio: auto; border-radius: 0; object-fit: cover; }
.tile--video { grid-column: span 2; }
.tile--video .tile__image { aspect-ratio: 16 / 9; }
.tile--big { grid-column: span 2; grid-row: span 2; }
.tile--big .tile__image { flex: 1 0 auto; }
.tile--over { outline: 4px solid var(--color-primary-element); outline-offset: 2px; }
.tile__play { position: absolute; inset-inline-start: 50%; top: 50%; width: 36px; transform: translate(-50%, -50%); }
.tile__text { padding: 4px 6px 6px; font-size: 12px; line-height: 1.3; }
.tile__text strong { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow-wrap: anywhere; hyphens: auto; }
.tile__networks { display: flex; gap: 3px; }
.tile__pin :deep(.icon-vue) { min-width: 24px; min-height: 24px; }
.tile__pin { position: absolute; inset-inline-start: 4px; top: 4px; border-radius: var(--border-radius-element, 8px); background: var(--color-main-background); }
.tile__menu { position: absolute; inset-inline-end: 4px; top: 4px; border-radius: var(--border-radius-element, 8px); background: var(--color-main-background); }
.tile__menu :deep(*) { cursor: pointer; }
</style>
