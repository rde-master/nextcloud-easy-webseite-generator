/** So viele Beiträge zeigt die Webseite unter „Alle“, siehe site/vorlagen/neues.php */
export const WALL = 8

/**
 * Bringt die Beiträge in die Reihenfolge der Webseite. Dieselbe Regel steht in lib/Source/PostList.php.
 *
 * @param {Array<{ids: string[]}>} posts Beiträge, neueste zuerst
 * @param {string[]} order Kennungen in der eigenen Reihenfolge
 * @param {string} pinned Kennung des angehefteten Beitrags
 * @return {Array<{ids: string[]}>} neue Liste
 */
export function arrange(posts, order, pinned) {
	const ranks = new Map(order.map((id, index) => [id, index]))
	const known = []
	const unknown = new Map([[-1, []]])
	let anchor = -1
	for (const post of posts) {
		const rank = Math.min(...post.ids.map((id) => ranks.get(id) ?? Infinity))
		if (rank === Infinity) {
			unknown.get(anchor).push(post)
		} else {
			anchor = rank
			known.push({ rank, post })
			unknown.set(rank, [])
		}
	}
	known.sort((a, b) => a.rank - b.rank)
	const result = [...unknown.get(-1), ...known.flatMap(({ rank, post }) => [post, ...unknown.get(rank)])]
	const isPinned = ({ ids }) => ids.includes(pinned)
	return [...result.filter(isPinned), ...result.filter((post) => !isPinned(post))]
}

/**
 * @param {Array<{ids: string[]}>} posts alle Beiträge in ihrer jetzigen Reihenfolge, auch ausgeblendete
 * @param {{ids: string[]}} post der verschobene Beitrag
 * @param {{ids: string[]}} target Beitrag, dessen Platz er einnimmt
 * @return {string[]} neue Reihenfolge mit allen Kennungen
 */
export function moveTo(posts, post, target) {
	const isDown = posts.indexOf(post) < posts.indexOf(target)
	const result = posts.filter((other) => other !== post)
	result.splice(result.indexOf(target) + (isDown ? 1 : 0), 0, post)
	return result.flatMap(({ ids }) => ids)
}
