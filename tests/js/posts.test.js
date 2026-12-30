import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { arrange, moveTo } from '../../src/posts.js'

const posts = ['5', '4', '3', '2', '1'].map((id) => ({ ids: [id] }))
const flat = (list) => list.flatMap(({ ids }) => ids)

// Dieselben Fälle prüft tests/unit/PostListTest.php
for (const { name, order, pinned, expected } of JSON.parse(readFileSync(new URL('../Fixtures/reihenfolge.json', import.meta.url)))) {
	test(name, () => assert.deepEqual(flat(arrange(posts, order, pinned)), expected))
}

test('Verschieben nimmt den Platz des Ziels ein, in beide Richtungen', () => {
	assert.deepEqual(moveTo(posts, posts[0], posts[2]), ['4', '3', '5', '2', '1'])
	assert.deepEqual(moveTo(posts, posts[4], posts[1]), ['5', '1', '4', '3', '2'])
})

test('Ein Beitrag aus zwei Netzwerken behält seinen Platz, wenn eines wegfällt', () => {
	const both = { ids: ['instagram-1', 'facebook-2'] }
	const order = moveTo([posts[0], both], both, posts[0])
	assert.deepEqual(order, ['instagram-1', 'facebook-2', '5'])
	assert.deepEqual(flat(arrange([posts[0], { ids: ['facebook-2'] }], order, '')), ['facebook-2', '5'])
})
