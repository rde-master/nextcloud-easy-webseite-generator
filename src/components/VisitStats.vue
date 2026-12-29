<template>
	<div class="stats">
		<NcNoteCard v-if="enabled !== publishedEnabled" type="info" :text="enabled ? 'Gezählt wird, sobald du veröffentlichst.' : 'Die Zählung endet, sobald du veröffentlichst. Bisherige Zahlen bleiben erhalten.'" />
		<details v-if="enabled" class="stats__details">
			<summary>Textvorschlag für die Datenschutzerklärung</summary>
			<p>Füge ihn unter „Rechtliches“ ein. Er ist ein Entwurf und keine Rechtsberatung, lass ihn am besten prüfen.</p>
			<blockquote>{{ PRIVACY }}</blockquote>
		</details>
		<NcNoteCard v-if="failed || data?.error" type="error" :text="failed || data.error" />

		<template v-if="data">
			<p v-if="data.days.length === 0">
				Noch keine Zahlen. Sie kommen jede Stunde vom Webspace. Sofort geht es unter „Status“ mit „Jetzt aktualisieren“.
			</p>
			<template v-else>
				<fieldset class="stats__range">
					<legend class="hidden-visually">
						Zeitraum
					</legend>
					<NcCheckboxRadioSwitch
						v-for="option in RANGES"
						:key="option.value"
						v-model="range"
						type="radio"
						name="stats-range"
						:value="option.value">
						{{ option.label }}
					</NcCheckboxRadioSwitch>
				</fieldset>
				<dl class="stats__tiles">
					<div v-for="tile in tiles" :key="tile.label">
						<dt>{{ tile.label }}</dt>
						<dd>{{ tile.value }}</dd>
					</div>
				</dl>

				<h2>Besucher pro {{ range === 'months' ? 'Monat' : 'Tag' }}</h2>
				<p class="stats__readout" aria-live="polite">
					<strong>{{ number(active.visitors) }} Besucher</strong>, {{ number(active.views) }} Aufrufe · {{ active.label }}
				</p>
				<div
					class="stats__chart"
					tabindex="0"
					role="group"
					aria-label="Säulendiagramm. Mit den Pfeiltasten nach links und rechts wählst du einen Zeitraum."
					@keydown.left.prevent="move(-1)"
					@keydown.right.prevent="move(1)"
					@pointerleave="selected = bars.length - 1">
					<span
						v-for="tick in [max, max / 2, 0]"
						:key="tick"
						class="stats__tick"
						:style="{ insetBlockEnd: `${tick / max * 100}%` }">{{ number(tick) }}</span>
					<div class="stats__bars" aria-hidden="true">
						<div
							v-for="(bar, index) in bars"
							:key="bar.key"
							class="stats__slot"
							:class="{ 'stats__slot--active': index === selected }"
							@pointerenter="selected = index"
							@pointerdown="selected = index">
							<span :style="{ height: `${bar.visitors / max * 100}%` }" />
						</div>
					</div>
				</div>
				<div class="stats__axis" aria-hidden="true">
					<span>{{ bars[0].short }}</span><span>{{ bars[Math.floor(bars.length / 2)].short }}</span><span>{{ bars.at(-1).short }}</span>
				</div>
				<p class="stats__hint">
					Wer an mehreren Tagen kommt, zählt an jedem Tag neu.
				</p>

				<template v-if="referrers.length > 0">
					<h2>Von diesen Webseiten kamen Besucher</h2>
					<table>
						<thead>
							<tr><th>Webseite</th><th>Aufrufe</th></tr>
						</thead>
						<tbody>
							<tr v-for="entry in referrers" :key="entry.host">
								<td>{{ entry.host }}</td><td>{{ number(entry.views) }}</td>
							</tr>
						</tbody>
					</table>
				</template>

				<details class="stats__details">
					<summary>Alle Zahlen als Tabelle</summary>
					<table>
						<thead>
							<tr><th>Zeitraum</th><th>Besucher</th><th>Aufrufe</th></tr>
						</thead>
						<tbody>
							<tr v-for="bar in [...bars].reverse()" :key="bar.key">
								<td>{{ bar.label }}</td><td>{{ number(bar.visitors) }}</td><td>{{ number(bar.views) }}</td>
							</tr>
						</tbody>
					</table>
				</details>
			</template>
			<p v-if="data.updatedAt" class="stats__hint">
				Zuletzt abgeholt: {{ new Date(data.updatedAt * 1000).toLocaleString('de-DE', { dateStyle: 'long', timeStyle: 'short' }) }}
			</p>
		</template>
	</div>
</template>

<script setup>
import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import { computed, onMounted, ref, shallowRef, watch } from 'vue'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import { axisMax, columns, sum, topReferrers } from '../statistics.js'

defineProps({
	/** Schalter im Entwurf */
	enabled: { type: Boolean, required: true },
	/** Schalter auf der veröffentlichten Webseite */
	publishedEnabled: { type: Boolean, required: true },
})
const RANGES = [{ value: 'days', label: '30 Tage' }, { value: 'months', label: '12 Monate' }]
const PRIVACY = 'Wir zählen, wie oft diese Webseite aufgerufen wird. Dabei setzen wir keine Cookies und speichern keine IP-Adressen. Damit ein Besucher an einem Tag nur einmal zählt, bildet unser Webserver aus IP-Adresse und Browserkennung ein Kürzel mit einem Zufallswert, der jeden Tag wechselt. Kürzel und Zufallswert werden am folgenden Tag gelöscht. Dauerhaft speichern wir nur Summen pro Tag: Aufrufe, Besucher, Aufrufe vom Handy und die Webseiten, über die Besucher zu uns kamen.'

const number = (value) => value.toLocaleString('de-DE')
const data = shallowRef(null)
const failed = ref('')
const range = ref('days')
const selected = ref(29)

const bars = computed(() => columns(data.value.days, data.value.today, range.value))
const active = computed(() => bars.value[selected.value] ?? bars.value.at(-1))
const max = computed(() => axisMax(Math.max(...bars.value.map(({ visitors }) => visitors))))
const shown = computed(() => data.value.days.filter(({ day }) => day >= bars.value[0].key))
const referrers = computed(() => topReferrers(shown.value))
const tiles = computed(() => {
	const total = sum(shown.value)
	// Der Schnitt beginnt mit dem ersten gezählten Tag, sonst wäre er am Anfang zu niedrig
	const counted = shown.value.length === 0 ? 1 : (Date.parse(data.value.today) - Date.parse(shown.value[0].day)) / 86_400_000 + 1
	return [
		{ label: 'Besucher pro Tag', value: (total.visitors / counted).toLocaleString('de-DE', { maximumFractionDigits: 1 }) },
		{ label: 'Seitenaufrufe', value: number(total.views) },
		{ label: 'Handy und Tablet', value: total.views === 0 ? '–' : `${Math.round(total.mobile / total.views * 100)} %` },
	]
})
watch(range, () => {
	selected.value = bars.value.length - 1
})

/**
 * @param {number} step Richtung der Pfeiltaste
 */
function move(step) {
	selected.value = Math.min(Math.max(selected.value + step, 0), bars.value.length - 1)
}

onMounted(async () => {
	try {
		data.value = (await axios.get(generateUrl('/apps/easywebseitegenerator/statistik'))).data
	} catch {
		failed.value = 'Die Zahlen konnten nicht geladen werden. Bitte lade die Seite neu.'
	}
})
</script>

<style scoped>
.stats { display: flex; flex-direction: column; gap: 16px; max-width: 560px; }
.stats h2 { margin: 8px 0 0; font-size: 18px; font-weight: bold; }
.stats__range { display: flex; gap: 16px; }
.stats__tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 8px; }
.stats__tiles > div { display: flex; flex-direction: column; justify-content: space-between; padding: 12px; border-radius: var(--border-radius-large); background: var(--color-background-dark); }
.stats__tiles :is(dt, dd) { width: auto; margin: 0; padding: 0; text-align: start; }
.stats__tiles dt { color: var(--color-text-maxcontrast); }
.stats__tiles dd { font-size: 24px; font-weight: bold; }
.stats__chart { position: relative; height: 160px; margin-block: 8px 0; }
.stats__tick { position: absolute; inset-inline: 0; height: 0; border-top: 1px solid var(--color-border); color: var(--color-text-maxcontrast); font-size: 12px; line-height: 1; font-variant-numeric: tabular-nums; }
.stats__bars { position: absolute; inset-block: 0; inset-inline: 40px 0; display: flex; }
.stats__slot { flex: 1; display: flex; align-items: flex-end; justify-content: center; padding-inline: 1px; }
.stats__slot span { width: 100%; max-width: 24px; border-radius: 4px 4px 0 0; background: var(--color-primary-element); }
.stats__slot--active { background: var(--color-background-hover); }
.stats__axis { display: flex; justify-content: space-between; margin-top: -12px; padding-inline-start: 40px; color: var(--color-text-maxcontrast); font-size: 12px; }
.stats__hint { color: var(--color-text-maxcontrast); }
.stats__details { padding: 12px 16px; border: 1px solid var(--color-border); border-radius: var(--border-radius-large); }
.stats__details summary { font-weight: bold; cursor: pointer; }
.stats__details p, .stats__details blockquote, .stats__details table { margin-top: 12px; }
.stats__details blockquote { padding-inline-start: 12px; border-inline-start: 3px solid var(--color-border-dark); user-select: all; }
.stats table { width: 100%; }
.stats th { color: var(--color-text-maxcontrast); }
.stats th, .stats td { padding: 6px 0; border-bottom: 1px solid var(--color-border); text-align: start; overflow-wrap: anywhere; }
.stats :is(th, td):not(:first-child) { text-align: end; font-variant-numeric: tabular-nums; }
</style>
