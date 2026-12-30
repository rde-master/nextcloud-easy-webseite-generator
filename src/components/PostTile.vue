<template>
	<li
		class="tile"
		:class="{ 'tile--video': post.isVideo, 'tile--big': big && !post.isVideo, 'tile--over': over }"
		:title="post.title">
		<PhotoThumb class="tile__image" :path="`/beitraege/${post.id}`" :alt="post.title" />
		<svg
			v-if="post.isVideo"
			class="tile__play"
			viewBox="0 0 68 48"
			aria-hidden="true"><rect
				width="68"
				height="48"
				rx="12"
				:fill="accent" /><path d="M27 14 47 24 27 34z" fill="#FFF" /></svg>
		<span class="tile__network">{{ networks.join(' und ') }}</span>
		<span v-if="pinned" class="tile__pin"><NcIconSvgWrapper :path="mdiPin" name="Angeheftet" /></span>
		<div class="tile__menu">
			<slot />
		</div>
	</li>
</template>

<script setup>
import { mdiPin } from '@mdi/js'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import PhotoThumb from './PhotoThumb.vue'

defineProps({
	post: { type: Object, required: true },
	/** Namen der Netzwerke, in denen der Beitrag gezeigt wird */
	networks: { type: Array, required: true },
	accent: { type: String, required: true },
	/** Der erste Beitrag ist auf der Webseite groß */
	big: { type: Boolean, default: false },
	pinned: { type: Boolean, default: false },
	/** Ein gezogener Beitrag würde hier landen */
	over: { type: Boolean, default: false },
})
</script>

<style scoped>
/* Maße wie .beitrag in site/style.css */
.tile { position: relative; aspect-ratio: 4 / 5; width: 100%; height: 100%; min-width: 0; border-radius: 14px; background: var(--color-background-dark); }
.tile[draggable=true] { cursor: grab; }
.tile--video { grid-column: span 2; aspect-ratio: 16 / 9; }
.tile--big { grid-column: span 2; grid-row: span 2; }
.tile--over { outline: 4px solid var(--color-primary-element); outline-offset: 2px; }
.tile__image { position: absolute; inset: 0; height: 100%; aspect-ratio: auto; border-radius: 14px; object-fit: cover; }
.tile__play { position: absolute; inset-inline-start: 50%; top: 50%; width: 74px; max-width: 40%; transform: translate(-50%, -50%); pointer-events: none; }
.tile__network { position: absolute; inset-inline: 8px auto; bottom: 8px; max-width: calc(100% - 16px); padding: 2px 8px; border-radius: 6px; background: #fff; color: #222524; font-size: 13px; font-weight: bold; }
.tile__pin { position: absolute; inset-inline-start: 6px; top: 6px; border-radius: var(--border-radius-element, 8px); background: var(--color-main-background); }
.tile__menu { position: absolute; inset-inline-end: 6px; top: 6px; border-radius: var(--border-radius-element, 8px); background: var(--color-main-background); }
</style>
