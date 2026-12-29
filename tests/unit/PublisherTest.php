<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use DateTimeImmutable;
use OCA\EasyWebseiteGenerator\Generator\Model\SiteData;
use OCA\EasyWebseiteGenerator\Generator\SiteGenerator;
use OCA\EasyWebseiteGenerator\Publishing\Manifest;
use OCA\EasyWebseiteGenerator\Publishing\Publisher;
use OCA\EasyWebseiteGenerator\Publishing\SiteChecker;
use OCA\EasyWebseiteGenerator\Publishing\SiteCheckException;
use OCA\EasyWebseiteGenerator\Target\TargetException;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\MemoryTarget;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\Musterverein;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PublisherTest extends TestCase {
	private const DAY = 86400;

	/** @return array<string, string> */
	private static function site(string $version): array {
		$data = Musterverein::data(static fn (string $name, int $width): string => "$name $width " . ($name === 'logo' ? '' : $version));
		return (new SiteGenerator())->generate($data, new DateTimeImmutable('2027-01-01'));
	}

	/** @param array<string, string> $files */
	private static function publish(MemoryTarget $target, array $files, int $now = 0): int {
		return (new Publisher())->run($files, $target, 'seite', $now, static fn (): bool => false);
	}

	public function testVeroeffentlichtAllesUndDanachNichtsMehr(): void {
		$target = new MemoryTarget();
		$files = self::site('alt');
		self::assertSame(0, self::publish($target, $files));
		self::assertEquals($files, array_diff_key($target->files, [Manifest::FILE => true]));

		$target->changes = 0;
		self::publish($target, $files, self::DAY);
		self::assertSame(0, $target->changes);
	}

	public function testAbbruchAnJederStelleLaesstDieAlteSeiteUnversehrt(): void {
		$old = self::site('alt');
		$new = self::site('neu');
		$start = new MemoryTarget();
		self::publish($start, $old);
		$complete = new MemoryTarget($start->files);
		self::publish($complete, $new);
		self::assertGreaterThan(50, $complete->changes);

		for ($step = 1; $step <= $complete->changes; $step++) {
			$target = new MemoryTarget($start->files, $step);
			try {
				self::publish($target, $new);
				self::fail("Kein Abbruch bei $step");
			} catch (TargetException) {
			}
			// Online ist entweder noch die alte oder schon die neue Seite, jeweils mit allen Dateien
			$online = $target->files['index.html'] === $old['index.html'] ? $old : $new;
			foreach ($online as $path => $content) {
				self::assertSame($content, $target->files[$path] ?? null, "Schritt $step: $path");
			}

			self::assertSame(0, self::publish($target, $new));
			foreach ($new as $path => $content) {
				self::assertSame($content, $target->files[$path] ?? null, "Nach Schritt $step: $path");
			}
		}
	}

	public function testAbbruchBeimErstenMalLaesstSichFortsetzen(): void {
		$files = self::site('alt');
		foreach ([1, 2, 3, 10] as $step) {
			$target = new MemoryTarget(failAt: $step);
			try {
				self::publish($target, $files);
				self::fail('Kein Abbruch');
			} catch (TargetException) {
			}
			self::assertArrayNotHasKey('index.html', $target->files);
			self::assertSame(0, self::publish($target, $files));
		}
	}

	public function testArbeitetInKleinenSchritten(): void {
		$target = new MemoryTarget();
		$files = self::site('alt');
		$runs = 0;
		do {
			$left = (new Publisher())->run($files, $target, 'seite', 0, static fn (): bool => true);
			self::assertSame($left === 0, isset($target->files['index.html']));
			$runs++;
		} while ($left > 0);
		self::assertSame(count($files), $runs);
	}

	public function testAlteDateienBleibenBisZumEndeDerSchonfrist(): void {
		$old = self::site('alt');
		$new = self::site('neu');
		$onlyOld = array_diff_key($old, $new);
		self::assertNotEmpty($onlyOld);
		$target = new MemoryTarget();
		self::publish($target, $old);
		self::publish($target, $new, self::DAY);
		self::publish($target, $new, 7 * self::DAY);
		self::assertSame([], array_diff_key($onlyOld, $target->files));
		self::publish($target, $new, 8 * self::DAY);
		self::assertSame($onlyOld, array_diff_key($onlyOld, $target->files));
		self::assertEquals($new, array_diff_key($target->files, [Manifest::FILE => true]));
	}

	public function testFehlendeDateienWerdenErgaenzt(): void {
		$target = new MemoryTarget();
		$files = self::site('alt');
		self::publish($target, $files);
		$image = array_values(array_filter(array_keys($files), static fn (string $path): bool => str_starts_with($path, 'bilder/')))[0];
		unset($target->files[$image]);
		self::publish($target, $files);
		self::assertSame($files[$image], $target->files[$image]);
	}

	/** @return array<string, array{array<string, string>}> */
	public static function foreignFolders(): array {
		return [
			'WordPress' => [['index.php' => '<?php', 'wp-config.php' => 'geheim']],
			'nur versteckte Datei' => [['.htaccess' => 'fremd']],
			'andere Installation' => [[Manifest::FILE => '{"app":"easywebseitegenerator","site":"andere","files":{}}']],
			'beschädigte Kennung' => [[Manifest::FILE => '{"app":']],
			'gefährlicher Pfad' => [[Manifest::FILE => '{"app":"easywebseitegenerator","site":"seite","files":{"../wichtig.txt":{"unusedSince":-99999999}}}']],
		];
	}

	/** @param array<string, string> $files */
	#[DataProvider('foreignFolders')]
	public function testFremdeOrdnerBleibenUnberuehrt(array $files): void {
		$target = new MemoryTarget($files);
		try {
			self::publish($target, self::site('alt'));
			self::fail('Keine Ablehnung');
		} catch (TargetException) {
			self::assertSame($files, $target->files);
			self::assertSame(0, $target->changes);
		}
	}

	public function testFremdeDateienNebenDerSeiteBleibenLiegen(): void {
		$target = new MemoryTarget();
		self::publish($target, self::site('alt'));
		$target->files['bilder/fremd.webp'] = $target->files['google123.html'] = 'fremd';
		self::publish($target, self::site('neu'), 99 * self::DAY);
		self::publish($target, self::site('neu'), 199 * self::DAY);
		self::assertSame('fremd', $target->files['bilder/fremd.webp']);
		self::assertSame('fremd', $target->files['google123.html']);
	}

	/** @return array<string, array{callable(array<string, string>): array<string, string>}> */
	public static function brokenSites(): array {
		$html = static fn (string $search, string $replace): callable
			=> static fn (array $files): array => ['index.html' => str_replace($search, $replace, $files['index.html'])] + $files;
		return [
			'abgeschnitten' => [static fn (array $files): array => ['index.html' => substr($files['index.html'], 0, 3000)] + $files],
			'leer' => [static fn (array $files): array => ['index.html' => ''] + $files],
			'fremdes Bild' => [$html('</main>', '<img src="https://example.org/x.png"></main>')],
			'fremdes Bild ohne Protokoll' => [$html('</main>', '<img alt="" src="//example.org/x.png"></main>')],
			'fremdes srcset' => [$html('</main>', '<img srcset="bilder/a.webp 1w, https://example.org/x 2w"></main>')],
			'fremdes Skript' => [$html('</main>', '<script src="https://example.org/x.js"></script></main>')],
			'eingebetteter Rahmen' => [$html('</main>', '<iframe src="https://example.org"></iframe></main>')],
			'Bild fehlt' => [static fn (array $files): array => array_filter($files, static fn (string $path): bool => !str_starts_with($path, 'bilder/'), ARRAY_FILTER_USE_KEY)],
			'PDF fehlt' => [static fn (array $files): array => array_filter($files, static fn (string $path): bool => !str_starts_with($path, 'dokumente/'), ARRAY_FILTER_USE_KEY)],
			'fremde Schrift' => [static fn (array $files): array => array_map(static fn (string $content): string => str_replace('url("schrift/', 'url("https://example.org/', $content), $files)],
			'Passwort im Text' => [$html('Orchester', 'geheim&amp;123')],
		];
	}

	/** @param callable(array<string, string>): array<string, string> $break */
	#[DataProvider('brokenSites')]
	public function testPruefungErkenntFehler(callable $break): void {
		$files = self::site('alt');
		(new SiteChecker())->check($files, ['geheim&123']);
		$this->expectException(SiteCheckException::class);
		(new SiteChecker())->check($break($files), ['geheim&123']);
	}

	public function testKleinsteSeiteBestehtDiePruefung(): void {
		(new SiteChecker())->check((new SiteGenerator())->generate(new SiteData('x'), new DateTimeImmutable()), []);
		$this->addToAssertionCount(1);
	}
}
