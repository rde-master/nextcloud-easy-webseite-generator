<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator;

use OCA\EasyWebseiteGenerator\Generator\Model\Image;

/** Macht aus einem Bild die quadratischen Symbole für Browser-Tab und Startbildschirm. */
final class Favicon {
	/**
	 * Das ganze Bild bleibt sichtbar, der Rand wird aufgefüllt. Kleine Bilder werden nicht vergrößert.
	 *
	 * @param bool $opaque weißer statt durchsichtiger Rand
	 * @return ?string PNG, null bei einem unlesbaren Bild
	 */
	public static function png(Image $image, int $size, bool $opaque = false): ?string {
		$variants = $image->variants;
		ksort($variants);
		// Die kleinste Größe ist immer noch größer als jedes Symbol
		$source = @imagecreatefromstring(reset($variants));
		if ($source === false) {
			return null;
		}
		$width = imagesx($source);
		$height = imagesy($source);
		$size = max(1, min($size, max($width, $height)));
		$scale = $size / max($width, $height);
		$newWidth = max(1, (int)round($width * $scale));
		$newHeight = max(1, (int)round($height * $scale));

		$icon = imagecreatetruecolor($size, $size);
		if ($icon === false) {
			return null;
		}
		imagealphablending($icon, false);
		imagesavealpha($icon, !$opaque);
		imagefill($icon, 0, 0, (int)imagecolorallocatealpha($icon, 255, 255, 255, $opaque ? 0 : 127));
		imagealphablending($icon, $opaque);
		imagecopyresampled($icon, $source, intdiv($size - $newWidth, 2), intdiv($size - $newHeight, 2), 0, 0, $newWidth, $newHeight, $width, $height);
		ob_start();
		$written = imagepng($icon, null, 9);
		$png = (string)ob_get_clean();
		return $written && $png !== '' ? $png : null;
	}
}
