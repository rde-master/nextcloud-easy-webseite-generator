const same = (a, b) => JSON.stringify(a) === JSON.stringify(b)

/**
 * Führt zwei gleichzeitige Änderungen bereichsweise zusammen.
 *
 * @param {object} mine eigener Stand
 * @param {object} mineBase eigener Stand beim letzten Speichern
 * @param {object} theirs neuer Stand auf dem Server
 * @param {object} theirsBase Stand auf dem Server beim letzten Speichern
 * @return {{content: object, conflicts: string[]}} In Bereichen mit Konflikt steht der eigene Stand
 */
export function merge(mine, mineBase, theirs, theirsBase) {
	const content = {}
	const conflicts = []
	for (const section of Object.keys(theirs)) {
		const iChanged = !same(mine[section], mineBase[section])
		const theyChanged = !same(theirs[section], theirsBase[section])
		content[section] = iChanged ? mine[section] : theirs[section]
		if (iChanged && theyChanged && !same(mine[section], theirs[section])) {
			conflicts.push(section)
		}
	}
	return { content, conflicts }
}
