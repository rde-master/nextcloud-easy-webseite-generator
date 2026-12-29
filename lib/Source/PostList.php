<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use DateTimeImmutable;
use DateTimeZone;
use OCA\EasyWebseiteGenerator\Generator\GermanDate;

/** Beiträge aller Netzwerke, zusammengefasst und nach den Wünschen der Redaktion gefiltert. */
final class PostList {
	private const MAX_TITLE = 110;

	/**
	 * @param array<string, array<array-key, mixed>> $byNetwork
	 * @return list<array{id: string, ids: list<string>, networks: non-empty-list<string>, title: string, time: int, item: array<string, mixed>}>
	 */
	public static function all(array $byNetwork): array {
		return self::build(PostMerger::merge($byNetwork));
	}

	/**
	 * @param array<string, array<array-key, mixed>> $byNetwork
	 * @param list<string> $networks gewünschte Netzwerke
	 * @param list<string> $hidden Kennungen ausgeblendeter Beiträge
	 * @param string $pinned Kennung des Beitrags, der oben steht
	 * @return list<array{id: string, ids: list<string>, networks: non-empty-list<string>, title: string, time: int, item: array<string, mixed>}>
	 */
	public static function visible(array $byNetwork, array $networks, array $hidden, string $pinned): array {
		$groups = [];
		foreach (PostMerger::merge($byNetwork) as $group) {
			// Erst zusammenfassen, dann ausblenden: Sonst bliebe das Doppel im anderen Netzwerk sichtbar
			$wanted = array_intersect_key($group, array_flip($networks));
			if ($wanted !== [] && array_intersect(self::ids($group), $hidden) === []) {
				$groups[] = $wanted;
			}
		}
		$posts = self::build($groups);
		usort($posts, static fn (array $a, array $b): int => in_array($pinned, $b['ids'], true) <=> in_array($pinned, $a['ids'], true));
		return $posts;
	}

	/** @param array<string, array<string, mixed>> $group
	 * @return list<string> */
	private static function ids(array $group): array {
		return array_map(static fn (string $network, array $item): string => "$network-{$item['id']}", array_keys($group), array_values($group));
	}

	/**
	 * @param list<non-empty-array<string, array<string, mixed>>> $groups
	 * @return list<array{id: string, ids: list<string>, networks: non-empty-list<string>, title: string, time: int, item: array<string, mixed>}>
	 */
	private static function build(array $groups): array {
		$posts = [];
		foreach ($groups as $group) {
			$ids = self::ids($group);
			$item = $group[array_key_first($group)];
			$posts[] = [
				'id' => $ids[0], 'ids' => $ids, 'networks' => array_keys($group),
				'title' => self::title($item['text'], $item['time']), 'time' => $item['time'], 'item' => $item,
			];
		}
		return $posts;
	}

	/** Erste Zeile des Beitrags, höchstens ein paar Wörter */
	private static function title(string $text, int $time): string {
		$line = trim(explode("\n", trim($text))[0]);
		if (preg_match('/[\p{L}\p{N}]/u', $line) !== 1) {
			$date = (new DateTimeImmutable("@$time"))->setTimezone(new DateTimeZone('Europe/Berlin'));
			return 'Beitrag vom ' . $date->format('j. ') . GermanDate::month($date) . $date->format(' Y');
		}
		if (mb_strlen($line) <= self::MAX_TITLE) {
			return $line;
		}
		return (string)preg_replace('/\s+\S*\z/u', '', mb_substr($line, 0, self::MAX_TITLE)) . ' …';
	}
}
