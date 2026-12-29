<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use OCA\EasyWebseiteGenerator\Source\ImageProcessor;
use OCA\EasyWebseiteGenerator\Source\SourceException;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\PhonePhoto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ImageProcessorTest extends TestCase {
	public function testKeineMetadatenUndMehrereGroessen(): void {
		$photo = PhonePhoto::jpeg(1);
		self::assertStringContainsString(PhonePhoto::SECRET, $photo);
		$exif = exif_read_data('data://image/jpeg;base64,' . base64_encode($photo));
		self::assertIsArray($exif);
		self::assertSame('N', $exif['GPSLatitudeRef'] ?? null);

		$variants = (new ImageProcessor())->process($photo);
		self::assertSame([480, 960, 1200], array_keys($variants));
		foreach ($variants as $width => $webp) {
			$info = getimagesizefromstring($webp);
			self::assertIsArray($info);
			self::assertSame([$width, intdiv($width * 2, 3), IMAGETYPE_WEBP], [$info[0], $info[1], $info[2]]);
			self::assertStringNotContainsString(PhonePhoto::SECRET, $webp);
			// Nur Bilddaten, keine Blöcke für Metadaten
			self::assertDoesNotMatchRegularExpression('/EXIF|XMP |ICCP/', $webp);
		}
	}

	/** Die rote Ecke liegt gespeichert links oben und muss an die richtige Stelle wandern. */
	#[DataProvider('orientations')]
	public function testDrehung(int $orientation, bool $portrait, bool $right, bool $bottom): void {
		$webp = (new ImageProcessor())->process(PhonePhoto::jpeg($orientation, 300, 200))[$portrait ? 200 : 300];
		$image = imagecreatefromstring($webp);
		self::assertNotFalse($image);
		[$width, $height] = [imagesx($image), imagesy($image)];
		self::assertSame($portrait ? [200, 300] : [300, 200], [$width, $height]);
		foreach ([false, true] as $x) {
			foreach ([false, true] as $y) {
				$color = imagecolorsforindex($image, (int)imagecolorat($image, intdiv($width * ($x ? 3 : 1), 4), intdiv($height * ($y ? 3 : 1), 4)));
				self::assertSame($x === $right && $y === $bottom, $color['red'] > $color['blue'], 'rechts: ' . (int)$x . ', unten: ' . (int)$y);
			}
		}
	}

	/** @return iterable<int, array{int, bool, bool, bool}> Drehung, hochkant, rote Ecke rechts, rote Ecke unten */
	public static function orientations(): iterable {
		yield 1 => [1, false, false, false];
		yield 2 => [2, false, true, false];
		yield 3 => [3, false, true, true];
		yield 4 => [4, false, false, true];
		yield 5 => [5, true, false, false];
		yield 6 => [6, true, true, false];
		yield 7 => [7, true, true, true];
		yield 8 => [8, true, false, true];
	}

	public function testDurchsichtigesLogoBleibtDurchsichtig(): void {
		$logo = imagecreatetruecolor(100, 50);
		imagesavealpha($logo, true);
		imagefill($logo, 0, 0, (int)imagecolorallocatealpha($logo, 0, 0, 0, 127));
		ob_start();
		imagepng($logo);
		$result = imagecreatefromstring((new ImageProcessor())->process((string)ob_get_clean())[100]);
		self::assertNotFalse($result);
		self::assertSame(127, imagecolorsforindex($result, (int)imagecolorat($result, 10, 10))['alpha']);
	}

	#[DataProvider('unusable')]
	public function testUnbrauchbares(string $content, string $message): void {
		$this->expectException(SourceException::class);
		$this->expectExceptionMessage($message);
		(new ImageProcessor())->process($content);
	}

	/** @return iterable<string, array{string, string}> */
	public static function unusable(): iterable {
		yield 'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'Dieses Format'];
		yield 'HEIC' => ["\0\0\0\x18ftypheic\0\0\0\0", 'HEIC'];
		yield 'leer' => ['', 'Dieses Format'];
		// PNG-Kopf mit 30000 x 30000 Bildpunkten, ohne Bilddaten
		yield 'zu viele Bildpunkte' => ["\x89PNG\r\n\x1A\n\0\0\0\rIHDR" . pack('NN', 30000, 30000) . "\x08\x02\0\0\0" . pack('N', 0), 'zu viele Bildpunkte'];
	}
}
