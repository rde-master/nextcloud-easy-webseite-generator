<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use GdImage;

/**
 * Berechnet Fotos neu: mehrere Größen als WebP, richtig gedreht. Dabei gehen alle
 * Metadaten verloren, auch der Aufnahmeort.
 */
class ImageProcessor {
	/** Bei Änderungen an der Berechnung erhöhen, dann entstehen alle Bilder neu */
	public const VERSION = 1;
	private const WIDTHS = [480, 960, 1920];
	private const MAX_PIXELS = 50_000_000;
	private const QUALITY = 80;
	private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];

	/**
	 * @return non-empty-array<int, string> Breite => WebP
	 * @throws SourceException
	 */
	public function process(string $content): array {
		if (!function_exists('imagewebp')) {
			throw new SourceException('Auf dem Server fehlt die PHP-Erweiterung GD mit WebP.');
		}
		// Der Dateityp kommt aus dem Inhalt, nie aus dem Namen
		$info = @getimagesizefromstring($content);
		if ($info === false || !in_array($info[2], self::TYPES, true)) {
			throw new SourceException(preg_match('/^.{4}ftyp(hei|hev|mif)/s', $content)
				? 'HEIC-Fotos vom iPhone lassen sich nicht lesen. Bitte als JPEG speichern.'
				: 'Dieses Format lässt sich nicht verwenden. Möglich sind JPEG, PNG, WebP und GIF.');
		}
		[$width, $height] = $info;
		if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS || !$this->fitsMemory($width * $height)) {
			throw new SourceException('Das Foto hat zu viele Bildpunkte. Bitte vorher verkleinern.');
		}
		$source = @imagecreatefromstring($content);
		if ($source === false) {
			throw new SourceException('Das Foto ist beschädigt.');
		}
		$orientation = $info[2] === IMAGETYPE_JPEG ? $this->orientation($content) : 1;
		// Hochkant gespeicherte Fotos werden erst nach dem Verkleinern gedreht, das spart Speicher
		$swapped = $orientation >= 5;
		$fullWidth = $swapped ? $height : $width;

		$result = [];
		foreach (self::WIDTHS as $target) {
			$target = min($target, $fullWidth);
			if (isset($result[$target])) {
				break;
			}
			$scale = $target / $fullWidth;
			$small = $this->resize($source, $width, $height, max(1, (int)round($width * $scale)), max(1, (int)round($height * $scale)));
			$small = $this->orient($small, $orientation);
			ob_start();
			$written = imagewebp($small, null, self::QUALITY);
			$webp = (string)ob_get_clean();
			if (!$written || $webp === '') {
				throw new SourceException('Das Foto konnte nicht umgerechnet werden.');
			}
			$result[$target] = $webp;
		}
		return $result;
	}

	private function resize(GdImage $source, int $width, int $height, int $newWidth, int $newHeight): GdImage {
		$image = imagecreatetruecolor(max(1, $newWidth), max(1, $newHeight));
		if ($image === false) {
			throw new SourceException('Der Server hat zu wenig Speicher für dieses Foto.');
		}
		// Durchsichtige Flächen erhalten, zum Beispiel beim Logo
		imagealphablending($image, false);
		imagesavealpha($image, true);
		imagecopyresampled($image, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
		return $image;
	}

	private function orient(GdImage $image, int $orientation): GdImage {
		if (in_array($orientation, [2, 5, 7], true)) {
			imageflip($image, IMG_FLIP_HORIZONTAL);
		} elseif ($orientation === 4) {
			imageflip($image, IMG_FLIP_VERTICAL);
		}
		$angle = [3 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90][$orientation] ?? 0;
		$rotated = $angle === 0 ? $image : imagerotate($image, $angle, 0);
		if ($rotated === false) {
			throw new SourceException('Das Foto konnte nicht gedreht werden.');
		}
		return $rotated;
	}

	private function orientation(string $jpeg): int {
		$stream = fopen('php://temp', 'r+b');
		if ($stream === false) {
			return 1;
		}
		fwrite($stream, $jpeg);
		rewind($stream);
		$exif = @exif_read_data($stream);
		fclose($stream);
		$orientation = is_array($exif) ? (int)($exif['Orientation'] ?? 1) : 1;
		return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
	}

	private function fitsMemory(int $pixels): bool {
		$limit = ini_parse_quantity((string)ini_get('memory_limit'));
		return $limit <= 0 || memory_get_usage() + $pixels * 5 + 60_000_000 < $limit;
	}
}
