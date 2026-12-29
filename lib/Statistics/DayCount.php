<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Statistics;

/** Summen eines Tages. Was vom Webspace kommt, gilt als fremde Eingabe. */
final readonly class DayCount {
	private const MAX_SIZE = 2_000_000;
	private const MAX_COUNT = 100_000_000;
	private const MAX_REFERRERS = 50;

	/** @param array<string, int> $referrers Rechnername => Aufrufe */
	public function __construct(
		public int $views,
		public int $visitors,
		public int $mobile,
		public array $referrers,
	) {
	}

	/** @return ?self null, wenn die Datei gerade geschrieben wird oder unbrauchbar ist */
	public static function parse(string $content): ?self {
		$start = strpos($content, "\n");
		if ($start === false || strlen($content) > self::MAX_SIZE) {
			return null;
		}
		$data = json_decode(substr($content, $start + 1), true);
		if (!is_array($data)) {
			return null;
		}
		$views = self::count($data['views'] ?? null);
		$visitors = $data['visitors'] ?? null;
		$visitors = is_array($visitors) ? count($visitors) : self::count($visitors);
		if ($views === null || $visitors === null) {
			return null;
		}
		return new self($views, min($visitors, $views), min(self::count($data['mobile'] ?? null) ?? 0, $views), self::referrers($data['referrers'] ?? null));
	}

	/** @return array<string, int> */
	public static function referrers(mixed $input): array {
		$result = [];
		foreach (is_array($input) ? $input : [] as $host => $count) {
			$count = self::count($count);
			if ($count !== null && strlen((string)$host) <= 100 && preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+\z/', (string)$host)) {
				$result[(string)$host] = $count;
			}
		}
		arsort($result);
		return array_slice($result, 0, self::MAX_REFERRERS, true);
	}

	private static function count(mixed $value): ?int {
		return is_int($value) && $value >= 0 && $value <= self::MAX_COUNT ? $value : null;
	}
}
