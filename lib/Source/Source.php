<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

/** Liefert Daten für die Webseite. Bei einem Fehler bleibt der letzte erfolgreiche Stand gültig. */
interface Source {
	public function name(): string;

	/**
	 * Darf in Teilen arbeiten: Ist $result->left größer als 0, folgt ein weiterer Aufruf.
	 *
	 * @param array<array-key, mixed> $previous letzter erfolgreicher Stand
	 * @param callable(): bool $shouldPause ob der Lauf für dieses Mal enden soll
	 * @throws SourceException
	 */
	public function fetch(array $previous, callable $shouldPause): SourceResult;
}
