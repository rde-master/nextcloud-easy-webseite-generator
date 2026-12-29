<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

/**
 * Fasst denselben Beitrag aus Instagram und Facebook zusammen. Streng, damit
 * ähnliche Beiträge wie zwei Konzertankündigungen getrennt bleiben.
 */
final class PostMerger {
	private const SAME_TEXT = 3 * 86400;
	private const WITHOUT_TEXT = 120;
	/** So viel muss gleich sein, wenn ein Netzwerk den Text kürzt oder ergänzt */
	private const MIN_COMMON = 40;

	/**
	 * @param array<string, array<array-key, mixed>> $byNetwork Netzwerk => Beiträge
	 * @return list<non-empty-array<string, array<string, mixed>>> je Beitrag Netzwerk => Daten, neueste zuerst
	 */
	public static function merge(array $byNetwork): array {
		$facebook = $byNetwork['facebook'] ?? [];
		$groups = [];
		foreach ($byNetwork['instagram'] ?? [] as $post) {
			$group = ['instagram' => $post];
			$best = null;
			foreach ($facebook as $key => $other) {
				if (self::isSame($post, $other) && ($best === null || abs($post['time'] - $other['time']) < abs($post['time'] - $facebook[$best]['time']))) {
					$best = $key;
				}
			}
			if ($best !== null) {
				$group['facebook'] = $facebook[$best];
				unset($facebook[$best]);
			}
			$groups[] = $group;
		}
		foreach ($facebook as $post) {
			$groups[] = ['facebook' => $post];
		}
		foreach ($byNetwork['youtube'] ?? [] as $post) {
			$groups[] = ['youtube' => $post];
		}
		usort($groups, static fn (array $a, array $b): int => max(array_column($b, 'time')) <=> max(array_column($a, 'time')));
		return $groups;
	}

	/** Text ohne Schlagwörter, Links, Satzzeichen und Emojis */
	public static function normalize(string $text): string {
		$text = (string)preg_replace(['~https?://\S+~u', '/[#@][\w.]+/u', '/[^\p{L}\p{N}]+/u'], ' ', mb_strtolower($text));
		return trim((string)preg_replace('/\s+/', ' ', $text));
	}

	/**
	 * @param array<string, mixed> $a
	 * @param array<string, mixed> $b
	 */
	private static function isSame(array $a, array $b): bool {
		$distance = abs($a['time'] - $b['time']);
		[$short, $long] = [self::normalize($a['text']), self::normalize($b['text'])];
		if ($short === '' && $long === '') {
			return $distance <= self::WITHOUT_TEXT;
		}
		if (mb_strlen($short) > mb_strlen($long)) {
			[$short, $long] = [$long, $short];
		}
		return $distance <= self::SAME_TEXT
			&& ($short === $long || (mb_strlen($short) >= self::MIN_COMMON && str_starts_with($long, $short)));
	}
}
