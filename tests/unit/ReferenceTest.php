<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use OCA\EasyWebseiteGenerator\Generator\SiteGenerator;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\ReferenceSite;
use PHPUnit\Framework\TestCase;

/** Die erzeugte Seite muss dem freigegebenen Design entsprechen. */
class ReferenceTest extends TestCase {
	public function testErzeugteSeiteGleichtDemDesign(): void {
		// Als Inhalt dient der Pfad aus dem Design. So lässt sich jeder erzeugte Name zurückführen.
		$reference = new ReferenceSite(static fn (string $path): string => $path);
		$files = (new SiteGenerator())->generate($reference->data(), ReferenceSite::now());

		$names = [];
		foreach ($files as $path => $content) {
			$names[$path] = match (true) {
				str_starts_with($path, 'bilder/'), str_starts_with($path, 'dokumente/') => $content,
				str_starts_with($path, 'style-') => 'style.css',
				str_starts_with($path, 'seite-') => 'seite.js',
				default => $path,
			};
		}
		// Einzige Abweichung, unsichtbar: Der Titel steht als Bildbeschreibung statt als aria-label.
		// So gehört auch der sichtbare Netzwerkname zum vorgelesenen Namen.
		$expected = (string)preg_replace('/(<a class="beitrag[^>]*) aria-label="([^"]*)"([^>]*><img src="[^"]*" alt=")"/', '$1$3$2"', $reference->html, -1, $count);
		self::assertSame(7, $count);
		self::assertSame(self::lines($expected), self::lines(strtr($files['index.html'], $names)));
	}

	public function testStilUndSkriptEntsprechenDemDesign(): void {
		foreach (['style.css', 'seite.js'] as $file) {
			self::assertFileEquals(__DIR__ . "/../../design/$file", __DIR__ . "/../../site/$file");
		}
	}

	/** Ein Tag oder Text je Zeile, ohne Kommentare und Einrückung */
	private static function lines(string $html): string {
		$html = str_replace("\u{AD}", '&shy;', (string)preg_replace('/<!--.*?-->/s', '', $html));
		$parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
		return implode("\n", array_filter(array_map(trim(...), $parts), static fn (string $part): bool => $part !== ''));
	}
}
