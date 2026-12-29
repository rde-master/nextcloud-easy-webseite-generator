import assert from 'node:assert/strict'
import test from 'node:test'
import { axisMax, columns, topReferrers } from '../../src/statistics.js'

const day = (name, visitors, referrers = {}) => ({ day: name, views: visitors * 2, visitors, mobile: 1, referrers })

test('30 Tage enden heute und zeigen auch Tage ohne Besuch', () => {
	const result = columns([day('2027-02-28', 3), day('2027-03-01', 5), day('2026-01-01', 99)], '2027-03-01', 'days')
	assert.equal(result.length, 30)
	assert.deepEqual([result[0].key, result[28].key, result[29].key], ['2027-01-31', '2027-02-28', '2027-03-01'])
	assert.deepEqual(result.slice(-3).map(({ visitors }) => visitors), [0, 3, 5])
	assert.equal(result[29].label, 'Heute')
})

test('12 Monate fassen Tage über den Jahreswechsel zusammen', () => {
	const result = columns([day('2026-12-01', 1), day('2026-12-31', 2), day('2027-01-01', 4), day('2026-01-31', 50)], '2027-01-31', 'months')
	assert.equal(result.length, 12)
	assert.equal(result[0].key, '2026-02')
	assert.deepEqual(result.slice(-2).map(({ visitors, views }) => [visitors, views]), [[3, 6], [4, 8]])
	assert.equal(result[10].label, 'Dezember 2026')
})

test('Herkunft wird summiert und sortiert', () => {
	assert.deepEqual(topReferrers([day('2027-01-01', 1, { 'a.de': 1, 'b.de': 2 }), day('2027-01-02', 1, { 'a.de': 4 })]), [{ host: 'a.de', views: 5 }, { host: 'b.de', views: 2 }])
})

test('Achse endet auf einer runden Zahl', () => {
	assert.deepEqual([0, 1, 3, 5, 11, 45, 100, 101].map(axisMax), [2, 2, 4, 6, 20, 60, 100, 200])
})
