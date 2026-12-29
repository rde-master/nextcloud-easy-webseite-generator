<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator;

final class Color {
	/** Nur #RRGGBB, und nur wenn weiße Schrift darauf gut lesbar ist (mindestens 4,5:1). */
	public static function isUsableAccent(string $hex): bool {
		return preg_match('/^#[0-9a-f]{6}\z/i', $hex) === 1 && self::contrastWithWhite($hex) >= 4.5;
	}

	private static function contrastWithWhite(string $hex): float {
		$light = [];
		foreach (str_split(substr($hex, 1), 2) as $part) {
			$value = hexdec($part) / 255;
			$light[] = $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
		}
		return 1.05 / (0.2126 * $light[0] + 0.7152 * $light[1] + 0.0722 * $light[2] + 0.05);
	}
}
