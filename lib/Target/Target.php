<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Target;

/** Ordner auf dem Webspace. Alle Pfade sind relativ und müssen TargetPath bestehen. */
interface Target {
	/**
	 * Namen im Ordner, auch versteckte. Ein fehlender Unterordner gilt als leer.
	 *
	 * @param string $folder leer für den Zielordner selbst
	 * @return list<string>
	 * @throws TargetException
	 */
	public function names(string $folder): array;

	/**
	 * @return ?string null, wenn es die Datei nicht gibt
	 * @throws TargetException
	 */
	public function read(string $path): ?string;

	/** @throws TargetException */
	public function write(string $path, string $content): void;

	/**
	 * Ersetzt $to in einem Schritt.
	 *
	 * @throws TargetException
	 */
	public function rename(string $from, string $to): void;

	/** @throws TargetException */
	public function delete(string $path): void;
}
