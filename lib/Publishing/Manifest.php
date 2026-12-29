<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Publishing;

use JsonException;
use OCA\EasyWebseiteGenerator\Target\TargetException;
use OCA\EasyWebseiteGenerator\Target\TargetPath;

/**
 * Kennung und Liste der eigenen Dateien im Zielordner. Nur was hier steht, darf
 * überschrieben oder gelöscht werden.
 */
final class Manifest {
	public const FILE = '.easywebseite.json';
	private const APP = 'easywebseitegenerator';

	/** @param array<string, array{hash: string, done: bool, unusedSince: ?int}> $files */
	private function __construct(
		private readonly string $siteId,
		private array $files,
	) {
	}

	public static function create(string $siteId): self {
		return new self($siteId, []);
	}

	/** @throws TargetException wenn der Ordner jemand anderem gehört */
	public static function parse(string $json, string $siteId): self {
		try {
			$data = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
		} catch (JsonException) {
			$data = null;
		}
		if (!is_array($data) || ($data['app'] ?? null) !== self::APP || !is_array($data['files'] ?? null)) {
			throw new TargetException('Die Kennungsdatei im Zielordner ist beschädigt. Zur Sicherheit wurde nichts verändert.');
		}
		if (($data['site'] ?? null) !== $siteId) {
			throw new TargetException('Der Zielordner gehört zu einer anderen Nextcloud. Es wurde nichts verändert.');
		}
		$files = [];
		foreach ($data['files'] as $path => $entry) {
			$files[TargetPath::check((string)$path)] = [
				'hash' => (string)($entry['hash'] ?? ''),
				'done' => ($entry['done'] ?? false) === true,
				'unusedSince' => isset($entry['unusedSince']) ? (int)$entry['unusedSince'] : null,
			];
		}
		return new self($siteId, $files);
	}

	public function toJson(): string {
		return json_encode(['app' => self::APP, 'site' => $this->siteId, 'files' => (object)$this->files], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
	}

	public function has(string $path, string $hash): bool {
		return ($this->files[$path]['done'] ?? false) && $this->files[$path]['hash'] === $hash;
	}

	/** Vor der Übertragung eintragen, damit auch halbe Dateien als eigene bekannt sind. */
	public function announce(string $path): void {
		$this->files[$path] = ['hash' => '', 'done' => false, 'unusedSince' => null];
	}

	public function complete(string $path, string $hash): void {
		$this->files[$path] = ['hash' => $hash, 'done' => true, 'unusedSince' => null];
	}

	/**
	 * Merkt sich, seit wann Dateien nicht mehr gebraucht werden.
	 *
	 * @param list<string> $used
	 * @return list<string> Dateien, deren Schonfrist abgelaufen ist
	 */
	public function retire(array $used, int $now, int $grace): array {
		$expired = [];
		$used = array_flip($used);
		foreach ($this->files as $path => $entry) {
			$since = isset($used[$path]) ? null : $entry['unusedSince'] ?? $now;
			$this->files[$path]['unusedSince'] = $since;
			if ($since !== null && $since + $grace <= $now) {
				$expired[] = $path;
			}
		}
		return $expired;
	}

	public function forget(string $path): void {
		unset($this->files[$path]);
	}
}
