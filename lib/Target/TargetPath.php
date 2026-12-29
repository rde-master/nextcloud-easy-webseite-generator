<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Target;

/** Lässt nur Namen zu, die diese App selbst vergibt: höchstens ein Unterordner, kein "..". */
final class TargetPath {
	public static function check(string $path): string {
		if (!preg_match('~^(?:[a-z]+/)?\.?[A-Za-z0-9][A-Za-z0-9-]*(?:\.[A-Za-z0-9-]+)*\z~', $path)) {
			throw new TargetException('Unzulässiger Dateiname in der Ablage.');
		}
		return $path;
	}
}
