<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

/** PDF zum Herunterladen, $pdf ist der Dateiinhalt. */
final readonly class Download {
	public function __construct(
		public string $label,
		public string $pdf,
	) {
	}
}
