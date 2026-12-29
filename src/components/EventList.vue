<template>
	<NcNoteCard v-if="!sources.configured.calendar" type="warning" text="Es ist noch kein Kalender ausgewählt. Das geht links in den Einstellungen unter „Kalender und Fotos“." />
	<p v-else-if="sources.events.length === 0">
		Im Kalender stehen keine künftigen Termine. Der Bereich entfällt so lange auf der Webseite.
	</p>
	<ul v-else class="events">
		<li v-for="(event, index) in sources.events" :key="index">
			<strong>{{ event.date }}: {{ event.title }}</strong><br>
			{{ event.details }}
		</li>
	</ul>
</template>

<script setup>
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import { sources } from '../sources.js'
</script>

<style scoped>
.events li { padding: 12px 0; border-bottom: 1px solid var(--color-border); }
</style>
