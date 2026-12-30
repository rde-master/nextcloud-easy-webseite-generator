<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use DateTimeImmutable;
use InvalidArgumentException;
use OCA\EasyWebseiteGenerator\Generator\Model\Club;
use OCA\EasyWebseiteGenerator\Generator\Model\Event;
use OCA\EasyWebseiteGenerator\Generator\Model\Highlight;
use OCA\EasyWebseiteGenerator\Generator\Model\Image;
use OCA\EasyWebseiteGenerator\Generator\Model\Lineup;
use OCA\EasyWebseiteGenerator\Generator\Model\Link;
use OCA\EasyWebseiteGenerator\Generator\Model\Orchestra;
use OCA\EasyWebseiteGenerator\Generator\Model\Post;
use OCA\EasyWebseiteGenerator\Generator\Model\SiteData;
use OCA\EasyWebseiteGenerator\Generator\Model\Stage;
use OCA\EasyWebseiteGenerator\Generator\Model\Students;
use OCA\EasyWebseiteGenerator\Generator\Model\TimelineEntry;
use OCA\EasyWebseiteGenerator\Generator\Model\TrialCourse;
use OCA\EasyWebseiteGenerator\Generator\SiteGenerator;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\Musterverein;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SiteGeneratorTest extends TestCase {
	private static function html(SiteData $data, string $now = '2027-01-01 12:00'): string {
		return (new SiteGenerator())->generate($data, new DateTimeImmutable("$now Europe/Berlin"))['index.html'];
	}

	public function testLeereBereicheEntfallenAuchImFuss(): void {
		$html = self::html(new SiteData('Musterverein', orchestra: new Orchestra(), students: new Students(), club: new Club()));

		self::assertSame(1, substr_count($html, '<section'));
		self::assertStringContainsString('<h1>Musterverein</h1>', $html);
		self::assertSame(1, substr_count($html, 'id="start"'));
		foreach (['<img', '<details', '#termine', '#neues', '#orchester', '#schueler', '#verein', '#kontakt', 'name="description"'] as $part) {
			self::assertStringNotContainsString($part, $html);
		}
	}

	public function testAlleVerweiseImFussHabenEinZiel(): void {
		$html = self::html(Musterverein::data(static fn (string $name, int $width): string => $name . $width));
		preg_match_all('/href="#([^"]+)"/', $html, $targets);
		self::assertCount(7, $targets[1]);
		foreach ($targets[1] as $id) {
			self::assertSame(1, substr_count($html, "id=\"$id\""), $id);
		}
	}

	public function testAlleEigenenDateienSindVorhanden(): void {
		$files = (new SiteGenerator())->generate(
			Musterverein::data(static fn (string $name, int $width): string => $name . $width),
			new DateTimeImmutable('2027-01-01'),
		);
		self::assertSame('index.html', array_key_last($files));
		self::assertArrayHasKey('.htaccess', $files);
		$all = implode("\n", $files);
		preg_match_all('~(?:bilder|dokumente|schrift)/[\w.-]+|(?:style|seite)-\w+\.(?:css|js)~', $all, $used);
		foreach (array_unique($used[0]) as $path) {
			self::assertArrayHasKey($path, $files);
		}
		self::assertStringContainsString('--akzent:#0B6E5F;', $all);
	}

	public function testFaviconIstQuadratischUndPasstGanzHinein(): void {
		$wide = imagecreatetruecolor(480, 240);
		imagefill($wide, 0, 0, (int)imagecolorallocate($wide, 200, 0, 0));
		ob_start();
		imagewebp($wide);
		$favicon = new Image('', [480 => (string)ob_get_clean()]);
		$files = (new SiteGenerator())->generate(new SiteData('Musterverein', favicon: $favicon), new DateTimeImmutable('2027-01-01'));

		// Rand: im Tab durchsichtig, auf dem Startbildschirm weiß
		foreach (['icon" type="image/png' => [192, 127], 'apple-touch-icon' => [180, 0]] as $rel => [$size, $alpha]) {
			self::assertSame(1, preg_match("~<link rel=\"$rel\" href=\"(bilder/symbol-\w+\.png)\">~", $files['index.html'], $match));
			$icon = imagecreatefromstring($files[$match[1] ?? ''] ?? '');
			self::assertNotFalse($icon);
			self::assertSame([$size, $size], [imagesx($icon), imagesy($icon)]);
			$edge = imagecolorsforindex($icon, (int)imagecolorat($icon, 0, 0));
			self::assertSame([255, 255, 255, $alpha], array_values($edge));
			$middle = imagecolorsforindex($icon, (int)imagecolorat($icon, 90, 90));
			self::assertGreaterThan(180, $middle['red']);
			self::assertLessThan(20, $middle['green']);
			self::assertSame(0, $middle['alpha']);
		}
	}

	public function testOhneLesbaresFaviconEntfaelltDasSymbol(): void {
		self::assertStringNotContainsString('icon"', self::html(new SiteData('Musterverein')));
		self::assertStringNotContainsString('icon"', self::html(new SiteData('Musterverein', favicon: new Image('', [480 => 'kaputt']))));
	}

	public function testFremdeTexteWerdenUeberallMaskiert(): void {
		$bad = '"><script>alert(1)</script>\'';
		$image = new Image($bad, [100 => 'x']);
		$link = new Link($bad, 'javascript:alert(1)');
		$start = new DateTimeImmutable('2027-05-01 10:00');
		$html = self::html(new SiteData(
			$bad,
			description: $bad,
			logo: $image,
			heroImage: $image,
			welcomeTitle: $bad,
			welcomeText: $bad,
			highlights: [new Highlight($bad, $start, $bad, $bad, $image, $link, 'javascript:alert(1)')],
			events: [new Event($bad, $start, $start, location: $bad)],
			posts: [
				new Post(['instagram'], $bad, $image, 'https://example.org/"><script>', time: $start, excerpt: $bad),
				new Post(['facebook'], 'boese', $image, 'javascript:alert(1)'),
				new Post(['youtube'], 'boese', $image, videoId: $bad),
				new Post([$bad], 'boese', $image, 'https://example.org'),
			],
			orchestra: new Orchestra($bad, $image, [], '', [$bad], new Lineup($bad, 2, [$bad]), [$image]),
			trialCourse: new TrialCourse($bad, $bad, $image, [$link]),
			students: new Students($bad, [], $bad, [new Stage($bad, $bad)], [$image]),
			club: new Club([new TimelineEntry($bad, $bad)], $bad, [], $bad, $bad, $image, 'data:text/html,x'),
			imprint: $bad,
			privacy: "[$bad](javascript:alert(1))",
		));

		self::assertSame(1, substr_count($html, '<script'));
		self::assertDoesNotMatchRegularExpression('/(href|src)="(javascript|data):/', $html);
		self::assertStringNotContainsString('boese', $html);
	}

	/** @return array<string, array{string, bool}> */
	public static function highlightTimes(): array {
		return [
			'davor' => ['2027-05-09 09:00', true],
			'am selben Abend' => ['2027-05-09 23:59', true],
			'am Tag danach' => ['2027-05-10 00:00', false],
		];
	}

	#[DataProvider('highlightTimes')]
	public function testGrosseVeranstaltungVerschwindetVonSelbst(string $now, bool $visible): void {
		$data = new SiteData('Musterverein', highlights: [new Highlight('Konzert', new DateTimeImmutable('2027-05-09 14:00 Europe/Berlin'))]);
		$html = self::html($data, $now);
		self::assertSame($visible, str_contains($html, 'highlight__text'));
		self::assertSame($visible, str_contains($html, 'id="termine"'));
	}

	public function testTermineSindSortiertUndNichtDoppelt(): void {
		$at = static fn (string $time): DateTimeImmutable => new DateTimeImmutable("$time Europe/Berlin");
		$html = self::html(new SiteData(
			'Musterverein',
			highlights: [new Highlight('Zweites Konzert', $at('2027-07-01 19:00')), new Highlight('Konzert als Block', $at('2027-05-09 14:00'))],
			events: [
				new Event('Spaeter', $at('2027-06-01 10:00'), $at('2027-06-01 11:00')),
				new Event('Konzert im Kalender', new DateTimeImmutable('2027-05-09 12:00 UTC'), $at('2027-05-09 16:00')),
				new Event('Laeuft noch', $at('2027-05-01 10:00'), $at('2027-05-02 12:00')),
				new Event('Vorbei', $at('2027-04-01 10:00'), $at('2027-04-01 11:00')),
			],
		), '2027-05-02 11:00');
		preg_match_all('~<h3>(.*?)</h3>~', $html, $titles);
		self::assertSame(['Laeuft noch', 'Konzert im Kalender', 'Spaeter', 'Zweites Konzert'], $titles[1]);
		self::assertSame(2, substr_count($html, 'class="highlight__text"'));
		// Die Reihenfolge der Blöcke bestimmt der Verein
		self::assertLessThan(strpos($html, '<h2>Konzert als Block'), strpos($html, '<h2>Zweites Konzert'));
	}

	public function testLinkAufDemBild(): void {
		$start = new DateTimeImmutable('2027-05-09 14:00 Europe/Berlin');
		$page = static fn (string $alt, string $target): string => self::html(new SiteData(
			'Musterverein',
			highlights: [new Highlight('Konzert "Eins"', $start, image: new Image($alt, [100 => 'x']), imageTarget: $target)],
		), '2027-05-01');
		self::assertStringContainsString('<div class="highlight__bild"><a href="https://example.org/?a=1&amp;b=2"><img', $page('Plakat', 'https://example.org/?a=1&b=2'));
		self::assertStringContainsString('<a href="mailto:info@example.org" aria-label="Konzert &quot;Eins&quot;"><img', $page('', 'info@example.org'));
		self::assertStringContainsString('<div class="highlight__bild"><img', $page('Plakat', ''));
	}

	public function testOrchesterMitUndOhneBild(): void {
		$page = static fn (?Image $image): string => self::html(new SiteData('Musterverein', orchestra: new Orchestra('Text', $image, lineup: new Lineup('Stimmen', 2, ['Bass']))));
		foreach (['mit' => new Image('Orchester', [100 => 'x']), 'ohne' => null] as $image) {
			$html = $page($image);
			self::assertSame($image !== null, str_contains($html, '<div class="orchester">'));
			self::assertStringContainsString('class="besetzung"', $html);
			self::assertSame(substr_count($html, '<div'), substr_count($html, '</div>'));
		}
	}

	/** @return array<string, array{string, bool, int}> */
	public static function carousels(): array {
		return [
			'zwei kommende' => ['2027-05-09 09:00', true, 2],
			'nur noch eine' => ['2027-05-10 00:00', false, 1],
			'alle vorbei' => ['2027-07-02 00:00', false, 0],
		];
	}

	#[DataProvider('carousels')]
	public function testKarussellNurMitKommendenVeranstaltungen(string $now, bool $isCarousel, int $count): void {
		$at = static fn (string $time): DateTimeImmutable => new DateTimeImmutable("$time Europe/Berlin");
		$html = self::html(new SiteData(
			'Musterverein',
			highlights: [new Highlight('Eins', $at('2027-05-09 14:00')), new Highlight('Zwei', $at('2027-07-01 19:00'))],
			highlightCarousel: true,
		), $now);
		self::assertSame($isCarousel, str_contains($html, 'veranstaltungen__reihe'));
		self::assertSame($isCarousel, str_contains($html, '1 von 2'));
		self::assertSame($count, substr_count($html, 'class="highlight__text"'));
	}

	public function testMehrereBildgroessen(): void {
		$html = self::html(new SiteData('Musterverein', heroImage: new Image('Bild', [2000 => 'gross', 800 => 'klein'])));
		self::assertMatchesRegularExpression('~src="(bilder/\w+\.webp)" srcset="bilder/\w+\.webp 800w, \1 2000w" sizes="100vw" alt="Bild"~', $html);
	}

	/** @return array<string, array{SiteData}> */
	public static function invalidSettings(): array {
		return [
			'zu helle Farbe' => [new SiteData('x', '#FFD800')],
			'CSS in der Farbe' => [new SiteData('x', '#000000;}body{')],
			'CSS im Bildausschnitt' => [new SiteData('x', heroPosition: '0% 0%;color:red')],
		];
	}

	#[DataProvider('invalidSettings')]
	public function testUngueltigeEinstellungen(SiteData $data): void {
		$this->expectException(InvalidArgumentException::class);
		self::html($data);
	}
}
