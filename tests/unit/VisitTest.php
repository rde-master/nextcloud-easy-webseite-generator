<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use DateTimeImmutable;
use OCA\EasyWebseiteGenerator\Content\SiteDataMapper;
use OCA\EasyWebseiteGenerator\Generator\SiteGenerator;
use OCA\EasyWebseiteGenerator\Statistics\DayCount;
use OCA\EasyWebseiteGenerator\Statistics\VisitStore;
use OCA\EasyWebseiteGenerator\Statistics\VisitSync;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\MemoryTarget;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VisitTest extends TestCase {
	private const GUARD = "<?php exit; ?>\n";

	public function testZaehlerGibtEsNurWennEingeschaltet(): void {
		$generate = static fn (bool $enabled): array => (new SiteGenerator())->generate(SiteDataMapper::map(['statistics' => ['enabled' => $enabled]]), new DateTimeImmutable('2027-01-01'));
		$off = $generate(false);
		self::assertArrayNotHasKey('zaehler.php', $off);
		self::assertStringNotContainsString('zaehler', $off['index.html']);
		$on = $generate(true);
		self::assertArrayHasKey('zaehler.php', $on);
		self::assertSame(1, preg_match('/<script src="(zaehler-\w+\.js)" defer>/', $on['index.html'], $match));
		self::assertArrayHasKey($match[1] ?? '', $on);
	}

	/** @return iterable<string, array{string}> */
	public static function broken(): iterable {
		yield 'leer' => [''];
		yield 'gerade geschrieben' => [self::GUARD . '{"views":1,"visi'];
		yield 'negativ' => [self::GUARD . '{"views":-1,"visitors":0}'];
		yield 'Text statt Zahl' => [self::GUARD . '{"views":"1","visitors":0}'];
		yield 'kein Objekt' => [self::GUARD . '7'];
	}

	#[DataProvider('broken')]
	public function testUnbrauchbareDateiWirdUebergangen(string $content): void {
		self::assertNull(DayCount::parse($content));
	}

	public function testFremdeAngabenWerdenBegrenzt(): void {
		$count = DayCount::parse(self::GUARD . '{"views":5,"visitors":["a","b"],"mobile":9,"referrers":{"b.de":1,"a.de":3,"<b>":2,"x":1,"c.de":"viel"}}');
		self::assertEquals(new DayCount(5, 2, 5, ['a.de' => 3, 'b.de' => 1]), $count);
	}

	public function testHoltTageUndLoeschtNurAbgeschlossene(): void {
		$file = static fn (int $views): string => self::GUARD . json_encode(['views' => $views, 'visitors' => 1]);
		$target = new MemoryTarget([
			'zaehlung/2027-01-01.php' => $file(1), // schon vollständig gespeichert
			'zaehlung/2027-01-02.php' => $file(2),
			'zaehlung/2027-01-03.php' => $file(3),
			'zaehlung/2027-01-04.php' => $file(4), // Zukunft
			'zaehlung/fremd.txt' => 'x',
		]);
		$saved = [];
		$store = $this->createMock(VisitStore::class);
		$store->method('latestDay')->willReturn('2027-01-02');
		$store->expects(self::exactly(2))->method('save')->willReturnCallback(static function (string $day, DayCount $count) use (&$saved): void {
			$saved[$day] = $count->views;
		});
		// Kurz nach Mitternacht in Berlin, in UTC noch der Vortag
		(new VisitSync($store))->run($target, new DateTimeImmutable('2027-01-02T23:30:00Z'));
		self::assertSame(['2027-01-02' => 2, '2027-01-03' => 3], $saved);
		self::assertArrayNotHasKey('zaehlung/2027-01-02.php', $target->files);
		self::assertArrayHasKey('zaehlung/2027-01-03.php', $target->files);
	}
}
