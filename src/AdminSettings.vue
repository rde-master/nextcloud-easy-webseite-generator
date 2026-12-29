<template>
	<NcSettingsSection name="Easy Webseite Generator" description="Mitglieder dieser Gruppe dürfen die Webseite bearbeiten. Auch Administratoren brauchen dafür die Mitgliedschaft.">
		<NcNoteCard v-if="!exists" type="warning">
			Die Gruppe „{{ settings.group }}“ gibt es noch nicht. Lege sie unter „Konten“ an oder wähle eine andere.
		</NcNoteCard>
		<NcSelect
			v-model="group"
			inputLabel="Gruppe für die Webseite"
			:options="settings.groups"
			:clearable="false"
			@update:modelValue="save" />
		<p role="status">
			{{ message }}
		</p>
	</NcSettingsSection>
</template>

<script setup>
import axios from '@nextcloud/axios'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import { ref } from 'vue'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcSettingsSection from '@nextcloud/vue/components/NcSettingsSection'

const settings = loadState('easywebseitegenerator', 'settings')
const exists = ref(settings.groupExists)
const group = ref(settings.groups.find(({ id }) => id === settings.group) ?? null)
const message = ref('')

/** Speichert die gewählte Gruppe. */
async function save() {
	try {
		await axios.put(generateUrl('/apps/easywebseitegenerator/einstellungen'), { group: group.value.id })
		exists.value = true
		message.value = 'Gespeichert'
	} catch ({ response }) {
		message.value = response?.data?.message ?? 'Die Einstellung konnte nicht gespeichert werden.'
	}
}
</script>
