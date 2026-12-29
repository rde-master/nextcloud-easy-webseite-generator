<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator;

use RuntimeException;

/**
 * Packt die erzeugte Seite für die Vorschau in ein einziges Dokument. Der
 * abgeschottete Rahmen darf keine weiteren Dateien von der Nextcloud laden.
 */
final readonly class InlinePage {
	/** Links nach außen bleiben in der Vorschau ohne Wirkung. */
	private const PREVIEW_SCRIPT = "document.addEventListener('click',(e)=>{const a=e.target.closest('a[href]');if(a&&!a.getAttribute('href').startsWith('#'))e.preventDefault()});";

	private function __construct(
		public string $html,
		public string $policy,
	) {
	}

	/** @param array<string, string> $files Ergebnis des Generators */
	public static function from(array $files): self {
		$data = [];
		$css = $js = '';
		foreach ($files as $path => $content) {
			match (true) {
				str_ends_with($path, '.webp') => $data[$path] = 'data:image/webp;base64,' . base64_encode($content),
				str_ends_with($path, '.png') => $data[$path] = 'data:image/png;base64,' . base64_encode($content),
				str_ends_with($path, '.woff2') => $data[$path] = 'data:font/woff2;base64,' . base64_encode($content),
				str_ends_with($path, '.css') => $css = $content,
				str_ends_with($path, '.js') => $js = $content,
				default => null,
			};
		}
		$js .= self::PREVIEW_SCRIPT;
		$css = strtr($css, $data);
		$html = strtr($files['index.html'], $data);
		$html = preg_replace_callback('~<link rel="stylesheet"[^>]*>\s*<script[^>]*></script>~', static fn (): string => "<style>$css</style>", $html, 1, $count);
		if ($html === null || $count !== 1) {
			throw new RuntimeException('Die Vorschau konnte nicht erstellt werden.');
		}
		$html = str_replace('</body>', "<script>$js</script>\n</body>", $html);

		$hash = base64_encode(hash('sha256', $js, true));
		return new self($html, "default-src 'none'; img-src data:; font-src data:; style-src 'unsafe-inline'; script-src 'sha256-$hash'; "
			. "frame-src https://www.youtube-nocookie.com; base-uri 'none'; form-action 'none'; frame-ancestors 'self'; sandbox allow-scripts");
	}
}
