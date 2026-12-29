<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use OCA\EasyWebseiteGenerator\Content\SiteDataMapper;
use OCA\EasyWebseiteGenerator\Generator\Model\Download;
use OCA\EasyWebseiteGenerator\Generator\Model\Image;
use OCA\EasyWebseiteGenerator\Source\SourceData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SourceDataTest extends TestCase {
	private const ITEMS = [
		['id' => 1, 'folder' => 'Startbild', 'name' => 'buehne.jpg', 'kind' => 'photo', 'files' => [480 => 'a', 960 => 'b', 1920 => 'c']],
		['id' => 2, 'folder' => 'Orchester', 'name' => 'probe.jpg', 'kind' => 'photo', 'files' => [300 => 'd']],
		['id' => 3, 'folder' => 'Schüler', 'name' => 'defekt.jpg', 'kind' => 'problem', 'problem' => 'kaputt'],
		['id' => 4, 'folder' => 'Dokumente', 'name' => '01_Mitglied_werden.pdf', 'kind' => 'document', 'files' => [0 => 'e']],
		['id' => 5, 'folder' => '', 'name' => 'intern.pdf', 'kind' => 'document', 'files' => [0 => 'f']],
		['id' => 6, 'folder' => 'Orchester', 'name' => 'verloren.jpg', 'kind' => 'photo', 'files' => [300 => 'fehlt']],
	];

	private static function source(bool $small = false): SourceData {
		return new SourceData([], self::ITEMS, static fn (string $name): ?string => $name === 'fehlt' ? null : "Inhalt $name", $small);
	}

	public function testFotosUndDokumenteLandenImRichtigenBereich(): void {
		$site = SiteDataMapper::map([
			'general' => ['name' => 'Musterverein', 'logo' => 2, 'favicon' => 2],
			'hero' => ['photo' => 1, 'focusX' => 20, 'focusY' => 80],
			'photos' => ['alts' => [['id' => 1, 'text' => 'Auf der Bühne']]],
		], self::source());
		self::assertEquals(new Image('Auf der Bühne', [480 => 'Inhalt a', 960 => 'Inhalt b', 1920 => 'Inhalt c']), $site->heroImage);
		self::assertSame('20% 80%', $site->heroPosition);
		self::assertEquals(new Image('Musterverein', [300 => 'Inhalt d']), $site->logo);
		self::assertEquals(new Image('', [300 => 'Inhalt d']), $site->favicon);
		self::assertEquals([new Image('', [300 => 'Inhalt d'])], $site->orchestra?->gallery);
		self::assertSame([], $site->students?->photos);
		self::assertEquals([new Download('Mitglied werden', 'Inhalt e')], $site->club?->downloads);
	}

	public function testVorschauBrauchtNurEineGroesse(): void {
		$image = self::source(true)->photo(1, []);
		self::assertNotNull($image);
		self::assertSame([960 => 'Inhalt b'], $image->variants);
	}

	public function testUnbekanntesFotoEntfaellt(): void {
		self::assertNull(self::source()->photo(99, []));
		self::assertNull(self::source()->photo(0, []));
		self::assertNull(self::source()->photo(3, []));
	}

	#[DataProvider('labels')]
	public function testBeschriftung(string $file, string $label): void {
		self::assertSame($label, SourceData::label($file));
	}

	/** @return list<array{string, string}> */
	public static function labels(): array {
		return [['Satzung.pdf', 'Satzung'], ['02 - Steckbrief.PDF', 'Steckbrief'], ['2027.pdf', '2027'], ['Jahres_bericht_2027.pdf', 'Jahres bericht 2027'], ['.pdf', 'Dokument']];
	}
}
