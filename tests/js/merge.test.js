import assert from 'node:assert/strict'
import test from 'node:test'
import { merge } from '../../src/merge.js'

const base = { a: { text: 'a' }, b: { text: 'b' } }

test('Änderungen in verschiedenen Bereichen bleiben beide erhalten', () => {
	const result = merge({ ...base, a: { text: 'ich' } }, base, { ...base, b: { text: 'andere' } }, base)
	assert.deepEqual(result, { content: { a: { text: 'ich' }, b: { text: 'andere' } }, conflicts: [] })
})

test('Änderungen im selben Bereich werden gemeldet', () => {
	const result = merge({ ...base, a: { text: 'ich' } }, base, { ...base, a: { text: 'andere' } }, base)
	assert.deepEqual(result, { content: { ...base, a: { text: 'ich' } }, conflicts: ['a'] })
})

test('gleiche Änderungen sind kein Konflikt', () => {
	const both = { ...base, a: { text: 'neu' } }
	assert.deepEqual(merge(both, base, both, base), { content: both, conflicts: [] })
})
