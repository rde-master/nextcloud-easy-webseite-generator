<template>
	<NcCheckboxRadioSwitch v-if="field.type === 'toggle'" v-model="value" type="switch">
		{{ field.label }}
	</NcCheckboxRadioSwitch>

	<PhotoField
		v-else-if="field.type === 'photo'"
		v-model="value"
		:label="field.label"
		:hint="field.hint"
		:decorative="field.decorative" />

	<NcTextArea
		v-else-if="field.type === 'textarea'"
		v-model="value"
		resize="vertical"
		:label="field.label"
		:error="!!error"
		:helperText="error || field.hint" />

	<div v-else-if="field.type === 'range'" class="field">
		<label :for="id">{{ field.label }}</label>
		<input
			:id="id"
			v-model.lazy.number="value"
			type="range"
			min="0"
			max="100"
			step="5"
			:aria-describedby="`${id}-hint`">
		<p v-if="error || field.hint" :id="`${id}-hint`" :class="{ field__error: error }">
			{{ error || field.hint }}
		</p>
	</div>

	<div v-else-if="field.type === 'color' || field.type === 'choice'" class="field">
		<label :for="id">{{ field.label }}</label>
		<input
			v-if="field.type === 'color'"
			:id="id"
			v-model.lazy="value"
			type="color"
			:aria-describedby="`${id}-hint`">
		<select
			v-else
			:id="id"
			v-model="value"
			:aria-describedby="`${id}-hint`">
			<option v-for="option in field.options" :key="option.value" :value="option.value">
				{{ option.label }}
			</option>
		</select>
		<p v-if="error || field.hint" :id="`${id}-hint`" :class="{ field__error: error }">
			{{ error || field.hint }}
		</p>
	</div>

	<fieldset v-else-if="field.type === 'rows' || field.type === 'list'" class="rows">
		<legend>{{ field.label }}</legend>
		<p v-if="error || field.hint" :class="{ field__error: error }">
			{{ error || field.hint }}
		</p>
		<div v-for="(row, index) in value" :key="index" class="rows__row">
			<div class="rows__fields">
				<template v-if="field.type === 'rows'">
					<FormField
						v-for="child in field.fields"
						:key="child.key"
						v-model="row[child.key]"
						:field="child"
						:path="`${path}.${index}.${child.key}`"
						:errors="errors" />
				</template>
				<FormField
					v-else
					v-model="value[index]"
					:field="{ label: `${field.item} ${index + 1}` }"
					:path="`${path}.${index}`"
					:errors="errors" />
			</div>
			<NcButton
				variant="tertiary"
				:disabled="index === 0"
				:aria-label="`${field.label}: Eintrag ${index + 1} nach oben`"
				@click="move(index)">
				<template #icon>
					<NcIconSvgWrapper :path="mdiArrowUp" />
				</template>
			</NcButton>
			<NcButton
				variant="tertiary"
				:aria-label="`${field.label}: Eintrag ${index + 1} entfernen`"
				@click="value.splice(index, 1)">
				<template #icon>
					<NcIconSvgWrapper :path="mdiDeleteOutline" />
				</template>
			</NcButton>
		</div>
		<NcButton v-if="value.length < field.max" @click="value.push(field.type === 'rows' ? { ...field.empty } : '')">
			{{ field.add }}
		</NcButton>
	</fieldset>

	<NcInputField
		v-else
		v-model="value"
		:type="field.type || 'text'"
		:min="field.min"
		:max="field.max"
		:label="field.label"
		:error="!!error"
		:helperText="error || field.hint" />
</template>

<script setup>
import { mdiArrowUp, mdiDeleteOutline } from '@mdi/js'
import { computed, useId } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import NcInputField from '@nextcloud/vue/components/NcInputField'
import NcTextArea from '@nextcloud/vue/components/NcTextArea'
import PhotoField from './PhotoField.vue'

const value = defineModel({ type: [String, Number, Boolean, Array], required: true })
const props = defineProps({
	field: { type: Object, required: true },
	path: { type: String, required: true },
	errors: { type: Object, required: true },
})
const id = useId()
const error = computed(() => props.errors[props.path])

/**
 * Tauscht einen Eintrag mit dem davor.
 *
 * @param {number} index Position des Eintrags
 */
function move(index) {
	const [row] = value.value.splice(index, 1)
	value.value.splice(index - 1, 0, row)
}
</script>

<style scoped>
.field, .rows { display: flex; flex-direction: column; gap: 4px; }
.field label, .rows legend { font-weight: bold; }
.field p, .rows p { color: var(--color-text-maxcontrast); }
.field p.field__error, .rows p.field__error { color: var(--color-text-error, var(--color-error-text)); }
.field input[type=color] { width: 88px; height: 44px; padding: 4px; }
.field select { width: 100%; }
.rows { gap: 12px; margin: 0; padding: 0; border: 0; }
.rows__row { display: flex; align-items: flex-start; gap: 4px; padding: 12px; border: 1px solid var(--color-border); border-radius: var(--border-radius-large); }
.rows__fields { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 12px; }
</style>
