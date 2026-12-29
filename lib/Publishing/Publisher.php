<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Publishing;

use OCA\EasyWebseiteGenerator\Target\Target;
use OCA\EasyWebseiteGenerator\Target\TargetException;

/**
 * Bringt die erzeugte Seite auf den Webspace. Bis zum letzten Schritt, dem
 * Umbenennen von index.html, zeigt der Webspace unverändert die bisherige Seite.
 *
 * Ein Lauf darf jederzeit abbrechen: Der nächste macht anhand der Dateiliste weiter.
 */
final class Publisher {
	/** So lange bleiben nicht mehr benötigte Dateien liegen, für Besucher mit altem Stand im Browser */
	private const GRACE = 7 * 86400;
	private const CHECKPOINT = 20;
	private const TEMPORARY = '.neu';

	/**
	 * @param array<string, string> $files geprüftes Ergebnis des Generators
	 * @param callable(): bool $shouldPause ob der Lauf für dieses Mal enden soll
	 * @return int Zahl der noch fehlenden Dateien, 0 heißt fertig
	 * @throws TargetException
	 */
	public function run(array $files, Target $target, string $siteId, int $now, callable $shouldPause): int {
		$present = array_flip($target->names(''));
		$manifest = $this->open($target, $siteId, array_keys($present));
		$before = $manifest->toJson();
		foreach (array_unique(array_map(dirname(...), array_keys($files))) as $folder) {
			foreach ($folder === '.' ? [] : $target->names($folder) as $name) {
				$present["$folder/$name"] = true;
			}
		}

		// Ohne Änderung bleibt $pending leer und es wird nichts übertragen
		$pending = [];
		foreach ($files as $path => $content) {
			if (!isset($present[$path]) || !$manifest->has($path, hash('sha256', $content))) {
				$pending[$path] = $content;
			}
		}
		uksort($pending, static fn (string $a, string $b): int => self::order($a) <=> self::order($b));

		if ($pending !== []) {
			foreach (array_keys($pending) as $path) {
				$manifest->announce($path);
			}
			$this->saveManifest($target, $manifest);
			$done = 0;
			foreach ($pending as $path => $content) {
				if ($done > 0 && $shouldPause()) {
					$this->saveManifest($target, $manifest);
					return count($pending) - $done;
				}
				self::order($path) === 0 ? $target->write($path, $content) : $this->replace($target, $path, $content);
				$manifest->complete($path, hash('sha256', $content));
				if (++$done % self::CHECKPOINT === 0) {
					$this->saveManifest($target, $manifest);
				}
			}
			$before = '';
		}

		foreach ($manifest->retire(array_keys($files), $now, self::GRACE) as $path) {
			$target->delete($path);
			$manifest->forget($path);
		}
		if ($manifest->toJson() !== $before) {
			$this->saveManifest($target, $manifest);
		}
		return 0;
	}

	/**
	 * Prüft ohne Änderung, ob der Zielordner leer ist oder dieser App gehört.
	 *
	 * @throws TargetException
	 */
	public function inspect(Target $target, string $siteId): void {
		$this->open($target, $siteId, $target->names(''));
	}

	/** @param array<array-key> $names */
	private function open(Target $target, string $siteId, array $names): Manifest {
		$json = $target->read(Manifest::FILE);
		if ($json !== null) {
			return Manifest::parse($json, $siteId);
		}
		// Ein Abbruch ganz am Anfang kann die noch nicht umbenannte Liste hinterlassen
		if (array_diff($names, [Manifest::FILE . self::TEMPORARY]) !== [] || $target->read('.htaccess') !== null) {
			throw new TargetException('Der Zielordner ist nicht leer und wurde nicht von dieser App angelegt. Es wurde nichts verändert.');
		}
		return Manifest::create($siteId);
	}

	/** Zuerst Dateien mit Prüfsumme im Namen, dann solche mit festem Namen, index.html zuletzt. */
	private static function order(string $path): int {
		return match (true) {
			$path === 'index.html' => 2,
			preg_match('/-?[0-9a-f]{16}\.[a-z0-9]+\z/', $path) === 1 => 0,
			default => 1,
		};
	}

	private function saveManifest(Target $target, Manifest $manifest): void {
		$this->replace($target, Manifest::FILE, $manifest->toJson());
	}

	private function replace(Target $target, string $path, string $content): void {
		$target->write($path . self::TEMPORARY, $content);
		$target->rename($path . self::TEMPORARY, $path);
	}
}
