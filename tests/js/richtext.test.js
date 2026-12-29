import assert from 'node:assert/strict'
import test from 'node:test'
import { alignHeadings, linkTarget } from '../../src/richtext.js'

test('Linkziele werden ergänzt oder abgelehnt', () => {
	for (const [input, expected] of [
		[' https://example.org/a?b=1 ', 'https://example.org/a?b=1'],
		['www.example.org', 'https://www.example.org'],
		['example.org/karten', 'https://example.org/karten'],
		['info@example.org', 'mailto:info@example.org'],
		['tel:+49123', 'tel:+49123'],
		['http://example.org', null],
		['javascript:alert(1)', null],
		['data:text/html,x', null],
		['/intern', null],
		['zwei Worte', null],
	]) {
		assert.equal(linkTarget(input), expected, input)
	}
})

test('fremde Überschriften passen in den Text', () => {
	assert.equal(alignHeadings('<h1 class="x">A</h1><H6>B</H6><h3>C</h3><hr>'), '<h3 class="x">A</h3><h4>B</h4><h3>C</h3><hr>')
})
