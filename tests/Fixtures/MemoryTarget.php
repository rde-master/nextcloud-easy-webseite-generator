<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\Fixtures;

use OCA\EasyWebseiteGenerator\Target\Target;
use OCA\EasyWebseiteGenerator\Target\TargetException;

/** Webspace im Speicher, dessen Verbindung bei einer bestimmten Änderung abreißt. */
final class MemoryTarget implements Target {
	public int $changes = 0;

	/** @param array<string, string> $files */
	public function __construct(
		public array $files = [],
		public ?int $failAt = null,
	) {
	}

	#[\Override]
	public function names(string $folder): array {
		$names = [];
		foreach (array_keys($this->files) as $path) {
			$parts = explode('/', $path);
			if ($folder === '') {
				$names[$parts[0]] = true;
			} elseif (count($parts) === 2 && $parts[0] === $folder) {
				$names[$parts[1]] = true;
			}
		}
		return array_map(strval(...), array_keys($names));
	}

	#[\Override]
	public function read(string $path): ?string {
		return $this->files[$path] ?? null;
	}

	#[\Override]
	public function write(string $path, string $content): void {
		if ($this->breaks()) {
			$this->files[$path] = substr($content, 0, intdiv(strlen($content), 2));
			throw new TargetException('Verbindung abgerissen');
		}
		$this->files[$path] = $content;
	}

	#[\Override]
	public function rename(string $from, string $to): void {
		if ($this->breaks()) {
			throw new TargetException('Verbindung abgerissen');
		}
		$this->files[$to] = $this->files[$from];
		unset($this->files[$from]);
	}

	#[\Override]
	public function delete(string $path): void {
		if ($this->breaks()) {
			throw new TargetException('Verbindung abgerissen');
		}
		unset($this->files[$path]);
	}

	private function breaks(): bool {
		return ++$this->changes === $this->failAt;
	}
}
