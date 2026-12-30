<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use DateTimeImmutable;
use OCA\EasyWebseiteGenerator\Content\ContentSchema;
use OCA\EasyWebseiteGenerator\Content\InvalidContentException;
use OCA\EasyWebseiteGenerator\Content\SiteDataMapper;
use OCA\EasyWebseiteGenerator\Generator\InlinePage;
use OCA\EasyWebseiteGenerator\Generator\SiteGenerator;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\Musterverein;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ContentTest extends TestCase {
	public function testFehlendesWirdErgaenztUndUnbekanntesVerworfen(): void {
		$content = ContentSchema::normalize(['general' => ['name' => "  Muster\nverein\0 ", 'fremd' => 1], 'boese' => ['x' => 1]]);
		self::assertSame(['name' => 'Muster verein', 'logo' => 0, 'favicon' => 0, 'accentColor' => '#5B59DD', 'description' => ''], $content['general']);
		self::assertArrayNotHasKey('boese', $content);
		self::assertSame($content, ContentSchema::normalize($content));
	}

	/** @return array<string, array{array<string, mixed>, string}> */
	public static function invalid(): array {
		return [
			'zu helle Farbe' => [['general' => ['accentColor' => '#FFFF00']], 'general.accentColor'],
			'zu lang' => [['general' => ['name' => str_repeat('ä', 121)]], 'general.name'],
			'unsicherer Link' => [['highlight' => ['items' => [['buttonTarget' => 'javascript:alert(1)']]]], 'highlight.items.0.buttonTarget'],
			'unsicherer Link auf dem Bild' => [['highlight' => ['items' => [['photoTarget' => 'javascript:alert(1)']]]], 'highlight.items.0.photoTarget'],
			'falsches Datum' => [['highlight' => ['items' => [['date' => '2027-02-30']]]], 'highlight.items.0.date'],
			'falsche Uhrzeit' => [['highlight' => ['items' => [['time' => '24:00']]]], 'highlight.items.0.time'],
			'Ende vor Beginn' => [['students' => ['rehearsals' => [['weekday' => 1, 'start' => '18:00', 'end' => '17:00']]]], 'students.rehearsals.0.end'],
			'falscher Wochentag' => [['orchestra' => ['rehearsals' => [['weekday' => 8]]]], 'orchestra.rehearsals.0.weekday'],
			'zu viele Knöpfe' => [['trialCourse' => ['buttons' => [[], [], []]]], 'trialCourse.buttons'],
			'falsche E-Mail' => [['club' => ['email' => 'x']], 'club.email'],
		];
	}

	/** @param array<string, mixed> $content */
	#[DataProvider('invalid')]
	public function testFehlerNennenDasFeld(array $content, string $field): void {
		try {
			ContentSchema::normalize($content);
			self::fail('Keine Ablehnung');
		} catch (InvalidContentException $e) {
			self::assertSame([$field], array_keys($e->errors));
		}
	}

	public function testFelderErscheinenAufDerSeite(): void {
		$content = [
			'general' => ['name' => 'Musterverein', 'accentColor' => '#0b6e5f'],
			'welcome' => ['title' => 'Willkommen!', 'text' => 'Hallo **Welt**'],
			'highlight' => ['enabled' => true, 'title' => 'Konzert', 'date' => '2027-05-09', 'time' => '19:30', 'buttonLabel' => 'Karten', 'buttonTarget' => 'karten@example.org'],
			'orchestra' => ['rehearsals' => [['weekday' => 3, 'start' => '19:00', 'end' => '21:00'], ['weekday' => 1, 'start' => '18:00', 'end' => '19:00']], 'repertoire' => ['Klassik', ''], 'frontName' => 'Stimmen', 'frontCount' => 4, 'groups' => ['Bass']],
			'trialCourse' => ['title' => 'Ausprobieren', 'buttons' => [['label' => 'Anfragen', 'target' => ''], ['label' => 'Mehr', 'target' => 'https://example.org']]],
			'students' => ['stages' => [['title' => 'Stufe', 'text' => 'Text'], ['title' => '', 'text' => 'leer']]],
			'club' => ['timeline' => [['year' => '1950', 'text' => 'Gründung'], []], 'email' => 'info@example.org'],
			'legal' => ['imprint' => 'Angaben'],
		];
		$html = (new SiteGenerator())->generate(SiteDataMapper::map($content), new DateTimeImmutable('2027-01-01'))['index.html'];
		foreach (['<h1>Willkommen!</h1>', '<strong>Welt</strong>', 'Sonntag, 9. Mai 2027, 19:30 Uhr', 'mailto:karten@example.org', 'Vier Stimmen, dahinter Bass', '1950', 'id="impressum"'] as $part) {
			self::assertStringContainsString($part, $html);
		}
		self::assertLessThan(strpos($html, 'Mittwoch'), strpos($html, 'Montag'));
		self::assertSame(1, substr_count($html, 'class="akk-gehaeuse" x="24.5"'));
		foreach (['Anfragen', 'leer', 'id="datenschutz"', '<li></li>'] as $part) {
			self::assertStringNotContainsString($part, $html);
		}

		$content['highlight']['enabled'] = false;
		self::assertSame([], SiteDataMapper::map($content)->highlights);
	}

	public function testAeltereInhalteBleibenErhalten(): void {
		$content = ContentSchema::normalize([
			'highlight' => ['enabled' => true, 'title' => 'Konzert', 'date' => '2027-05-09', 'text' => "Mit **Chor**\n\n- Einlass & Kasse"],
		]);
		self::assertCount(1, $content['highlight']['items']);
		self::assertSame('Konzert', $content['highlight']['items'][0]['title']);
		self::assertSame("<p>Mit <strong>Chor</strong></p>\n<ul><li>Einlass &amp; Kasse</li></ul>", $content['highlight']['items'][0]['text']);
		self::assertSame($content, ContentSchema::normalize($content));
		// Leer war das Formular immer vorhanden
		self::assertSame([], ContentSchema::normalize(['highlight' => ['enabled' => true, 'title' => '', 'time' => '19:00']])['highlight']['items']);
	}

	public function testLaengeZaehltDenSichtbarenText(): void {
		$text = '<p>' . str_repeat('<strong>&amp;</strong>', 5000) . '</p>';
		self::assertStringContainsString('&amp;', ContentSchema::normalize(['welcome' => ['text' => $text]])['welcome']['text']);
		$this->expectException(InvalidContentException::class);
		ContentSchema::normalize(['welcome' => ['text' => '<p>' . str_repeat('ä', 5001) . '</p>']]);
	}

	public function testLeererEntwurfErgibtEineSeite(): void {
		$html = (new SiteGenerator())->generate(SiteDataMapper::map([]), new DateTimeImmutable('2027-01-01'))['index.html'];
		self::assertSame(1, substr_count($html, '<section'));
	}

	public function testVorschauLaedtNichtsNach(): void {
		$files = (new SiteGenerator())->generate(Musterverein::data(static fn (string $name): string => $name), new DateTimeImmutable('2027-01-01'));
		$page = InlinePage::from($files);

		self::assertDoesNotMatchRegularExpression('~(src|srcset)="(?!data:)|<link|url\("(?!data:)~', $page->html);
		self::assertSame(1, substr_count($page->html, '<script>'));
		$script = explode('</script>', explode('<script>', $page->html, 2)[1] ?? '', 2)[0];
		self::assertStringContainsString("'sha256-" . base64_encode(hash('sha256', $script, true)) . "'", $page->policy);
		self::assertStringEndsWith('sandbox allow-scripts', $page->policy);
	}
}
