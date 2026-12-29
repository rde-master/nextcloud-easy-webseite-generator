<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator;

use OCA\EasyWebseiteGenerator\Generator\Model\Image;

/** Sammelt die Dateien der Seite. Jeder Name enthält eine Prüfsumme des Inhalts. */
final class Assets {
	/** @var array<string, string> Pfad => Inhalt */
	private array $files = [];

	public function add(string $prefix, string $content, string $extension): string {
		$path = $prefix . substr(hash('sha256', $content), 0, 16) . '.' . $extension;
		$this->files[$path] = $content;
		return $path;
	}

	/** Nimmt PDFs unter einem eigenen Namen auf, der aus der Beschriftung entsteht. */
	public function addPdf(string $label, string $pdf): string {
		$name = strtr(mb_strtolower($label), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
		$name = trim(substr((string)preg_replace('/[^a-z0-9]+/', '-', $name), 0, 60), '-');
		return $this->add('dokumente/' . ($name === '' ? 'dokument' : $name) . '-', $pdf, 'pdf');
	}

	/** @param array<string, string> $attributes */
	public function image(Image $image, string $sizes, array $attributes = [], ?string $alt = null): string {
		$variants = $image->variants;
		ksort($variants);
		$sources = [];
		$path = '';
		foreach ($variants as $width => $content) {
			$path = $this->add('bilder/', $content, 'webp');
			$sources[] = "$path {$width}w";
		}
		$all = ['class' => $attributes['class'] ?? null, 'src' => $path];
		if (count($sources) > 1) {
			$all += ['srcset' => implode(', ', $sources), 'sizes' => $sizes];
		}
		$all += ['alt' => $alt ?? $image->alt] + $attributes;

		$html = '<img';
		foreach ($all as $name => $value) {
			if ($value !== null) {
				$html .= " $name=\"" . Html::escape($value) . '"';
			}
		}
		return $html . '>';
	}

	/** @return array<string, string> */
	public function files(): array {
		return $this->files;
	}
}
