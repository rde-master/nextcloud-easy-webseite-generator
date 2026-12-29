<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\Fixtures;

/** Erzeugt ein JPEG wie vom Handy: gedreht gespeichert, mit Kameradaten und Aufnahmeort. */
final class PhonePhoto {
	public const SECRET = 'GEHEIMER-ORT';

	/** Links oben ist das gespeicherte Bild rot, sonst blau. */
	public static function jpeg(int $orientation, int $width = 1200, int $height = 800): string {
		$image = imagecreatetruecolor(max(1, $width), max(1, $height));
		imagefill($image, 0, 0, (int)imagecolorallocate($image, 0, 0, 220));
		imagefilledrectangle($image, 0, 0, intdiv($width, 2) - 1, intdiv($height, 2) - 1, (int)imagecolorallocate($image, 220, 0, 0));
		ob_start();
		imagejpeg($image, null, 92);
		$jpeg = (string)ob_get_clean();

		// TIFF-Kopf, dann Hauptverzeichnis mit Kameraname, Drehung und Verweis auf die Ortsangaben
		$secret = self::SECRET . "\0";
		$make = 8 + 2 + 3 * 12 + 4;
		$gps = $make + strlen($secret) + 1;
		$tiff = "II*\0" . pack('V', 8) . pack('v', 3)
			. pack('vvVV', 0x010F, 2, strlen($secret), $make)
			. pack('vvVvv', 0x0112, 3, 1, $orientation, 0)
			. pack('vvVV', 0x8825, 4, 1, $gps)
			. pack('V', 0) . $secret . "\0"
			. pack('v', 2) . pack('vvV', 0x0001, 2, 2) . "N\0\0\0"
			. pack('vvVV', 0x0002, 5, 3, $gps + 2 + 2 * 12 + 4) . pack('V', 0)
			. pack('V6', 48, 1, 23, 1, 59, 1);
		$exif = "Exif\0\0" . $tiff;
		return substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2);
	}
}
