<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use DateTimeImmutable;
use DateTimeZone;
use OCA\EasyWebseiteGenerator\Generator\GermanDate;

/** Beiträge aller Netzwerke, zusammengefasst und nach den Wünschen der Redaktion gefiltert. */
final class PostList {
	private const MAX_TITLE = 110;
	private const MAX_EXCERPT = 240;

	/**
	 * @param array<string, array<array-key, mixed>> $byNetwork
	 * @return list<array{id: string, ids: list<string>, networks: non-empty-list<string>, title: string, excerpt: string, time: int, item: array<string, mixed>}>
	 */
	public static function all(array $byNetwork): array {
		return self::build(PostMerger::merge($byNetwork));
	}

	/**
	 * @param array<string, array<array-key, mixed>> $byNetwork
	 * @param list<string> $networks gewünschte Netzwerke
	 * @param list<string> $hidden Kennungen ausgeblendeter Beiträge
	 * @param string $pinned Kennung des Beitrags, der oben steht
	 * @param list<string> $order Kennungen in der Reihenfolge der Redaktion, leer heißt neueste zuerst
	 * @return list<array{id: string, ids: list<string>, networks: non-empty-list<string>, title: string, excerpt: string, time: int, item: array<string, mixed>}>
	 */
	public static function visible(array $byNetwork, array $networks, array $hidden, string $pinned, array $order = []): array {
		$groups = [];
		foreach (self::arrange(PostMerger::merge($byNetwork), $pinned, $order) as $group) {
			// Erst zusammenfassen, dann ausblenden: Sonst bliebe das Doppel im anderen Netzwerk sichtbar
			$wanted = array_intersect_key($group, array_flip($networks));
			if ($wanted !== [] && array_intersect(self::ids($group), $hidden) === []) {
				$groups[] = $wanted;
			}
		}
		return self::build($groups);
	}

	/**
	 * Neue Beiträge kommen nach oben. Taucht später ein älterer auf, steht er hinter dem
	 * nächstneueren bekannten. Dieselbe Regel steht für die Oberfläche in src/posts.js.
	 *
	 * @param list<non-empty-array<string, array<string, mixed>>> $groups neueste zuerst
	 * @param list<string> $order
	 * @return list<non-empty-array<string, array<string, mixed>>>
	 */
	private static function arrange(array $groups, string $pinned, array $order): array {
		$ranks = array_flip($order);
		$known = $unknown = $top = [];
		$anchor = -1;
		foreach ($groups as $group) {
			$ids = self::ids($group);
			$found = array_intersect_key($ranks, array_flip($ids));
			if ($found !== []) {
				$anchor = min($found);
				$known[$anchor] = $group;
			} else {
				$unknown[$anchor][] = $group;
			}
			if (in_array($pinned, $ids, true)) {
				$top = [$group];
			}
		}
		ksort($known);
		$result = $unknown[-1] ?? [];
		foreach ($known as $rank => $group) {
			$result = [...$result, $group, ...($unknown[$rank] ?? [])];
		}
		return $top === [] ? $result : [...$top, ...array_values(array_filter($result, static fn (array $group): bool => $group !== $top[0]))];
	}

	/** @param array<string, array<string, mixed>> $group
	 * @return list<string> */
	private static function ids(array $group): array {
		return array_map(static fn (string $network, array $item): string => "$network-{$item['id']}", array_keys($group), array_values($group));
	}

	/**
	 * @param list<non-empty-array<string, array<string, mixed>>> $groups
	 * @return list<array{id: string, ids: list<string>, networks: non-empty-list<string>, title: string, excerpt: string, time: int, item: array<string, mixed>}>
	 */
	private static function build(array $groups): array {
		$posts = [];
		foreach ($groups as $group) {
			$ids = self::ids($group);
			$item = $group[array_key_first($group)];
			[$title, $excerpt] = self::texts($item['text'], $item['time']);
			$posts[] = [
				'id' => $ids[0], 'ids' => $ids, 'networks' => array_keys($group),
				'title' => $title, 'excerpt' => $excerpt, 'time' => $item['time'], 'item' => $item,
			];
		}
		return $posts;
	}

	/**
	 * Erste Zeile als Titel, der Rest ohne Links und angehängte Schlagwörter als Auszug.
	 *
	 * @return array{string, string}
	 */
	private static function texts(string $text, int $time): array {
		$lines = explode("\n", trim($text), 2);
		$title = trim($lines[0]);
		$rest = $lines[1] ?? '';
		if (preg_match('/[\p{L}\p{N}]/u', $title) !== 1) {
			$date = (new DateTimeImmutable("@$time"))->setTimezone(new DateTimeZone('Europe/Berlin'));
			$title = 'Beitrag vom ' . $date->format('j. ') . GermanDate::month($date) . $date->format(' Y');
		} elseif (mb_strlen($title) > self::MAX_TITLE) {
			$short = self::shorten($title, self::MAX_TITLE);
			$rest = '… ' . trim(mb_substr($title, mb_strlen($short))) . "\n$rest";
			$title = "$short …";
		}
		$rest = (string)preg_replace(['~https?://\S+~u', '/\s+/u', '/(\s*#[\p{L}\p{N}_]+)+\s*\z/u'], ['', ' ', ''], $rest);
		$rest = preg_match('/[\p{L}\p{N}]/u', $rest) === 1 ? trim($rest) : '';
		return [$title, mb_strlen($rest) > self::MAX_EXCERPT ? self::shorten($rest, self::MAX_EXCERPT) . ' …' : $rest];
	}

	/** Kürzt am Ende eines Wortes. */
	private static function shorten(string $text, int $length): string {
		return (string)preg_replace('/\s+\S*\z/u', '', mb_substr($text, 0, $length));
	}
}
