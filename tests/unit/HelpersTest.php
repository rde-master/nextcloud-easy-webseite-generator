<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use DateTimeImmutable;
use OCA\EasyWebseiteGenerator\Generator\Color;
use OCA\EasyWebseiteGenerator\Generator\GermanDate;
use OCA\EasyWebseiteGenerator\Generator\Graphics;
use OCA\EasyWebseiteGenerator\Generator\Html;
use OCA\EasyWebseiteGenerator\Generator\Markdown;
use OCA\EasyWebseiteGenerator\Generator\Model\Event;
use OCA\EasyWebseiteGenerator\Generator\Model\Lineup;
use OCA\EasyWebseiteGenerator\Generator\Model\Rehearsal;
use OCA\EasyWebseiteGenerator\Generator\RehearsalScale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HelpersTest extends TestCase {
	/** @return list<array{string, ?string}> */
	public static function urls(): array {
		return [
			['https://example.org/a?b=1&c=2', 'https://example.org/a?b=1&c=2'],
			['info@example.org', 'mailto:info@example.org'],
			['mailto:info@example.org', 'mailto:info@example.org'],
			['tel:+49123', 'tel:+49123'],
			['http://example.org', null],
			['//example.org', null],
			['javascript:alert(1)', null],
			["java\nscript:alert(1)", null],
			[' JavaScript:alert(1)', null],
			['data:text/html,x', null],
			['https:\\\\example.org', null],
			['', null],
		];
	}

	#[DataProvider('urls')]
	public function testVerweise(string $url, ?string $expected): void {
		self::assertSame($expected, Html::safeUrl($url));
	}

	/** @return list<array{string, string}> */
	public static function markdown(): array {
		return [
			['', ''],
			["Eins\nzwei\n\nDrei", "<p>Eins<br>zwei</p>\n<p>Drei</p>"],
			['Das ist **sehr** wichtig', '<p>Das ist <strong>sehr</strong> wichtig</p>'],
			["Text\n- a\n- b\nEnde", "<p>Text</p>\n<ul class=\"liste\"><li>a</li><li>b</li></ul>\n<p>Ende</p>"],
			["1. a\n2. b", '<ol class="liste"><li>a</li><li>b</li></ol>'],
			['[Mehr](https://example.org/a_b)', '<p><a href="https://example.org/a_b">Mehr</a></p>'],
			['**[Mehr](https://example.org)**', '<p><strong><a href="https://example.org">Mehr</a></strong></p>'],
			['[x](javascript:alert)', '<p>x</p>'],
			['<b onclick="x">', '<p>&lt;b onclick=&quot;x&quot;&gt;</p>'],
		];
	}

	#[DataProvider('markdown')]
	public function testMarkdown(string $text, string $expected): void {
		self::assertSame($expected, Markdown::toHtml($text));
	}

	public function testAkzentfarbe(): void {
		self::assertTrue(Color::isUsableAccent('#5B59DD'));
		self::assertTrue(Color::isUsableAccent('#767676'));
		self::assertFalse(Color::isUsableAccent('#777777'));
		self::assertFalse(Color::isUsableAccent('#FFD800'));
		self::assertFalse(Color::isUsableAccent('red'));
		self::assertFalse(Color::isUsableAccent("#000000\n"));
	}

	public function testProbenAchse(): void {
		$short = new Rehearsal(1, '18:30', '20:00');
		$scale = RehearsalScale::for([$short, new Rehearsal(2, '17:00', '21:00')]);
		self::assertSame([17, 18, 19, 20, 21], $scale->hours);
		self::assertSame('left:37.5%;width:37.5%', $scale->barStyle($short));

		$long = RehearsalScale::for([new Rehearsal(6, '09:00', '22:00')]);
		self::assertSame([9, 12, 15, 18, 21, 24], $long->hours);
	}

	public function testTermindetails(): void {
		$event = static fn (string $start, string $end, bool $allDay = false, string $location = 'Halle'): string
			=> GermanDate::eventDetails(new Event('x', new DateTimeImmutable($start), new DateTimeImmutable($end), $allDay, $location));

		self::assertSame('14 Uhr, Halle', $event('2027-07-01 12:00 UTC', '2027-07-01 14:00 UTC'));
		self::assertSame('13 Uhr, Halle', $event('2027-01-01 12:00 UTC', '2027-01-01 14:00 UTC'));
		self::assertSame('19:30 Uhr', $event('2027-05-01 19:30 Europe/Berlin', '2027-05-02 00:00 Europe/Berlin', false, ''));
		self::assertSame('', $event('2027-05-01', '2027-05-02', true, ''));
		self::assertSame('bis 3. Mai, Halle', $event('2027-05-01', '2027-05-04', true));
	}

	public function testBesetzungMitAnderenMengen(): void {
		self::assertSame('drei Flöten, dahinter Tuba', Graphics::lineupText(new Lineup('Flöten', 3, ['Tuba'])));
		self::assertSame('Horn und Tuba', Graphics::lineupText(new Lineup(groups: ['Horn', 'Tuba'])));
		self::assertSame('Flöte', Graphics::lineupText(new Lineup('Flöte', 1)));

		$svg = Graphics::lineup(new Lineup('Stimmen', 1, ['Eins', 'Zwei', 'Drei', 'Vier', 'Fünf', 'Sechs', 'Sehr langer Gruppenname']));
		self::assertSame(8, substr_count($svg, '<path'));
		self::assertStringContainsString('font-size:', $svg);
		self::assertStringNotContainsString('NAN', $svg);
	}
}
