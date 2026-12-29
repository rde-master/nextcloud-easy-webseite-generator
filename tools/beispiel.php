<?php

declare(strict_types=1);

// Erzeugt zum Ansehen und für die Browsertests nach build/:
//   beispiel/  Webseite des erfundenen Mustervereins
//   referenz/  Seite aus den Inhalten des Designs, vom Generator erzeugt
//   vorlage/   das freigegebene Design selbst, mit denselben Bildern

use OCA\EasyWebseiteGenerator\Generator\SiteGenerator;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\Musterverein;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\ReferenceSite;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/platzhalter.php';

$design = __DIR__ . '/../design/';
$write = static function (string $folder, array $files): void {
	$root = __DIR__ . "/../build/$folder/";
	if (is_dir($root)) {
		foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $old) {
			unlink($old->getPathname());
		}
	}
	foreach ($files as $path => $content) {
		if (!is_dir(dirname($root . $path))) {
			mkdir(dirname($root . $path), recursive: true);
		}
		file_put_contents($root . $path, $content);
	}
	echo "build/$folder: " . count($files) . " Dateien\n";
};

$used = [];
$reference = new ReferenceSite(static function (string $path) use ($design, &$used): string {
	return $used[$path] = str_ends_with($path, '.pdf') ? "%PDF-1.4\n%$path" : (string)file_get_contents($design . $path);
});
$generator = new SiteGenerator();
$write('referenz', $generator->generate($reference->data(), ReferenceSite::now()));
$write('vorlage', $used + [
	'index.html' => $reference->html,
	'style.css' => file_get_contents($design . 'style.css'),
	'seite.js' => file_get_contents($design . 'seite.js'),
	'schrift/manrope-variable.woff2' => file_get_contents($design . 'schrift/manrope-variable.woff2'),
]);
$write('beispiel', $generator->generate(Musterverein::data(placeholder(...)), ReferenceSite::now()));
