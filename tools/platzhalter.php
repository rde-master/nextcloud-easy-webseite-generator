<?php

declare(strict_types=1);

// Macht design/ im Browser ansehbar: neutrale Platzhalterbilder und die Schrift.
$design = __DIR__ . '/../design';
$html = (string)file_get_contents("$design/index.html");
preg_match_all('~bilder/([a-z0-9-]+)\.webp~', $html, $treffer);

$formate = [
	'startbild' => [2000, 1000], 'logo' => [600, 240], 'veranstaltung' => [1000, 800],
	'orchester' => [2000, 800], 'schnupperkurs' => [1000, 800], 'partner' => [800, 400],
	'beitrag-3' => [1280, 720], 'beitrag-9' => [1280, 720], 'beitrag-10' => [1280, 720],
];
foreach (["$design/bilder", "$design/schrift"] as $ordner) {
	if (!is_dir($ordner)) {
		mkdir($ordner);
	}
}
foreach (array_unique($treffer[1]) as $nr => $name) {
	[$breite, $hoehe] = $formate[$name] ?? match (strstr($name, '-', true)) {
		'beitrag' => [800, 1000],
		'schueler' => [800, 600],
		default => [900, 600],
	};
	$bild = imagecreatetruecolor($breite, $hoehe);
	$ton = 175 + ($nr * 11) % 45;
	imagefill($bild, 0, 0, imagecolorallocate($bild, $ton, $ton, $ton + 14));
	$schrift = imagecolorallocate($bild, 70, 70, 90);
	imagestring($bild, 5, 20, 20, "$name $breite x $hoehe", $schrift);
	imagewebp($bild, "$design/bilder/$name.webp", 80);
}
$paket = __DIR__ . '/../node_modules/@fontsource-variable/manrope';
if (!copy("$paket/files/manrope-latin-wght-normal.woff2", "$design/schrift/manrope-variable.woff2")
	|| !copy("$paket/LICENSE", "$design/schrift/LICENSE")) {
	fwrite(STDERR, "Schrift fehlt. Zuerst npm ci ausführen.\n");
	exit(1);
}
echo count(array_unique($treffer[1])) . " Bilder und die Schrift liegen in design/.\n";
