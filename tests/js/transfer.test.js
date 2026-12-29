import assert from 'node:assert/strict'
import test from 'node:test'
import { exportContent, importContent } from '../../src/transfer.js'

const sections = [{ id: 'hero', fields: [{ key: 'photo', type: 'photo' }, { key: 'focusX' }] }, { id: 'welcome', fields: [{ key: 'title' }] }]
const content = {
	hero: { photo: 7, focusX: 20 },
	welcome: { title: 'Hallo „Musterstadt“' },
	photos: { alts: [{ id: 7, text: 'Probe' }, { id: 99, text: 'Foto gibt es nicht mehr' }] },
}
const empty = { hero: { photo: 0, focusX: 50 }, welcome: { title: '' }, photos: { alts: [] } }
const here = [{ id: 7, folder: 'Orchester', name: 'probe.jpg' }]
const file = (values, extra = {}) => JSON.stringify({ format: 'easywebseitegenerator', version: 1, content: values, ...extra })

test('Fotos finden in einer anderen Nextcloud über ihren Namen zusammen', () => {
	const text = exportContent(content, here, sections)
	assert.equal(JSON.parse(text).content.hero.photo, 'Orchester/probe.jpg')
	const other = [{ id: 7, folder: '', name: 'anderes.jpg' }, { id: 31, folder: 'Orchester', name: 'probe.jpg' }]
	assert.deepEqual(importContent(text, empty, other, sections), {
		content: { ...content, hero: { photo: 31, focusX: 20 }, photos: { alts: [{ id: 31, text: 'Probe' }] } },
		missing: [],
	})
})

test('fehlende Fotos werden gemeldet, nicht verwechselt', () => {
	const result = importContent(exportContent(content, here, sections), empty, [], sections)
	assert.equal(result.content.hero.photo, 0)
	assert.deepEqual(result.content.photos.alts, [])
	assert.deepEqual(result.missing, ['Orchester/probe.jpg'])
})

test('was in der Datei fehlt, bleibt unverändert, Unbekanntes entfällt', () => {
	const result = importContent(file({ welcome: { title: 'Neu', fremd: 1 }, fremd: {} }), content, here, sections)
	assert.deepEqual(result.content, { ...content, welcome: { title: 'Neu' } })
})

test('Fotos in Listen und ältere Dateien mit nur einer Veranstaltung', () => {
	const events = [{ id: 'highlight', fields: [{ key: 'items', type: 'rows', fields: [{ key: 'title' }, { key: 'photo', type: 'photo' }] }] }]
	const draft = (items) => ({ highlight: { items }, photos: { alts: [] } })
	const text = exportContent(draft([{ title: 'A', photo: 7 }, { title: 'B', photo: 0 }]), here, events)
	assert.deepEqual(JSON.parse(text).content.highlight.items, [{ title: 'A', photo: 'Orchester/probe.jpg' }, { title: 'B', photo: '' }])
	assert.deepEqual(importContent(text, draft([]), here, events).content.highlight.items, [{ title: 'A', photo: 7 }, { title: 'B', photo: 0 }])
	const old = file({ highlight: { title: 'Alt', photo: 'Orchester/probe.jpg' } })
	assert.deepEqual(importContent(old, draft([]), here, events).content.highlight.items, [{ title: 'Alt', photo: 7 }])
	assert.deepEqual(importContent(file({ highlight: { title: '', photo: '' } }), draft([]), here, events).content.highlight.items, [])
})

test('fremde Dateien werden abgelehnt', () => {
	assert.throws(() => importContent('kein json', empty, [], sections), /kein gültiges JSON/)
	for (const text of ['null', '[]', '{}', file([]), file({}, { format: 'andere' })]) {
		assert.throws(() => importContent(text, empty, [], sections), /stammt nicht aus dem Export/)
	}
	assert.throws(() => importContent(file({}, { version: 2 }), empty, [], sections), /anderen Version/)
})
