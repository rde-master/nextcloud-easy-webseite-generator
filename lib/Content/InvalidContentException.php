<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Content;

use Exception;

class InvalidContentException extends Exception {
	/** @param array<string, string> $errors Feld (zum Beispiel "students.rehearsals.0.end") => Meldung */
	public function __construct(
		public readonly array $errors,
	) {
		parent::__construct('Ungültige Eingaben');
	}
}
