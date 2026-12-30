<template>
	<div v-if="field.type === 'toggle'" class="field">
		<NcCheckboxRadioSwitch v-model="value" type="switch" :aria-describedby="field.hint && `${id}-hint`">
			{{ field.label }}
		</NcCheckboxRadioSwitch>
		<p v-if="field.hint" :id="`${id}-hint`">
			{{ field.hint }}
		</p>
	</div>

	<PhotoField
		v-else-if="field.type === 'photo'"
		v-model="value"
		:label="field.label"
		:hint="field.hint"
		:decorative="field.decorative" />

	<RichTextField
		v-else-if="field.type === 'html'"
		v-model="value"
		:label="field.label"
		:error="error" />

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
		<div v-for="(row, index) in value" :key="field.title ? keyOf(row) : index" class="rows__row">
			<div class="rows__fields">
				<NcButton
					v-if="field.title"
					variant="tertiary"
					alignment="start"
					wide
					:aria-expanded="String(isOpen(row))"
					@click="opened = isOpen(row) ? 0 : keyOf(row)">
					<template #icon>
						<NcIconSvgWrapper :path="hasErrors(index) ? mdiAlertCircleOutline : isOpen(row) ? mdiChevronDown : mdiChevronRight" />
					</template>
					{{ field.title(row) }}
				</NcButton>
				<template v-if="field.type === 'rows' && isOpen(row)">
					<p v-if="field.note?.(row)">
						{{ field.note(row) }}
					</p>
					<FormField
						v-for="child in field.fields"
						:key="child.key"
						v-model="row[child.key]"
						:field="child"
						:path="`${path}.${index}.${child.key}`"
						:errors="errors" />
				</template>
				<FormField
					v-else-if="field.type === 'list'"
					v-model="value[index]"
					:field="{ label: `${field.item} ${index + 1}` }"
					:path="`${path}.${index}`"
					:errors="errors" />
			</div>
			<NcButton
				variant="tertiary"
				:disabled="index === 0"
				:aria-label="`${field.label}: Eintrag ${index + 1} nach oben`"
				@click="move(index, index - 1, $event)">
				<template #icon>
					<NcIconSvgWrapper :path="mdiArrowUp" />
				</template>
			</NcButton>
			<NcButton
				v-if="field.title"
				variant="tertiary"
				:disabled="index === value.length - 1"
				:aria-label="`${field.label}: Eintrag ${index + 1} nach unten`"
				@click="move(index, index + 1, $event)">
				<template #icon>
					<NcIconSvgWrapper :path="mdiArrowDown" />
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
		<NcButton v-if="value.length < field.max" @click="add">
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
import { mdiAlertCircleOutline, mdiArrowDown, mdiArrowUp, mdiChevronDown, mdiChevronRight, mdiDeleteOutline } from '@mdi/js'
import { computed, nextTick, ref, toRaw, useId } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import NcInputField from '@nextcloud/vue/components/NcInputField'
import NcTextArea from '@nextcloud/vue/components/NcTextArea'
import PhotoField from './PhotoField.vue'
import RichTextField from './RichTextField.vue'

const value = defineModel({ type: [String, Number, Boolean, Array], required: true })
const props = defineProps({
	field: { type: Object, required: true },
	path: { type: String, required: true },
	errors: { type: Object, required: true },
})
const id = useId()
const error = computed(() => props.errors[props.path])

// Zuklappbare Einträge: Es ist immer nur einer offen, ein einzelner von Anfang an
const keys = new WeakMap()
let lastKey = 0
/**
 * @param {object} row Eintrag
 * @return {number} bleibende Kennung, auch wenn andere Einträge wegfallen
 */
function keyOf(row) {
	const raw = toRaw(row)
	if (!keys.has(raw)) {
		keys.set(raw, ++lastKey)
	}
	return keys.get(raw)
}
const opened = ref(props.field.title && value.value.length === 1 ? keyOf(value.value[0]) : 0)
const isOpen = (row) => !props.field.title || opened.value === keyOf(row)
const hasErrors = (index) => Object.keys(props.errors).some((path) => path.startsWith(`${props.path}.${index}.`))

/** Hängt einen leeren Eintrag an und klappt ihn auf. */
function add() {
	value.value.push(props.field.type === 'rows' ? { ...props.field.empty } : '')
	if (props.field.title) {
		opened.value = keyOf(value.value.at(-1))
	}
}

/**
 * Verschiebt einen Eintrag. Der Knopf behält den Fokus, damit man mehrmals drücken kann.
 *
 * @param {number} from bisherige Position
 * @param {number} to neue Position
 * @param {MouseEvent} event Klick auf den Knopf
 */
async function move(from, to, { currentTarget }) {
	const [row] = value.value.splice(from, 1)
	value.value.splice(to, 0, row)
	await nextTick()
	currentTarget.focus()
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
