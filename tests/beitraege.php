<?php

declare(strict_types=1);

// Legt für tests/integration.sh erfundene Beiträge an, als wären sie gerade geholt worden. Ohne Netzwerk.
use OCA\EasyWebseiteGenerator\Source\AssetStore;
use OCA\EasyWebseiteGenerator\Source\ImageProcessor;
use OCA\EasyWebseiteGenerator\Source\SocialSettings;
use OCA\EasyWebseiteGenerator\Source\SourceStore;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\PhonePhoto;
use OCP\App\IAppManager;
use OCP\Server;

require getcwd() . '/lib/base.php'; // Aufruf aus dem Ordner der Nextcloud
require __DIR__ . '/Fixtures/PhonePhoto.php';
Server::get(IAppManager::class)->loadApp('easywebseitegenerator');

$assets = Server::get(AssetStore::class);
$states = Server::get(SourceStore::class);
$post = static fn (string $id, string $text, int $age, string $url, string $videoId = ''): array => [
	'id' => $id, 'text' => $text, 'time' => time() - $age * 3600, 'url' => $url, 'videoId' => $videoId,
	'files' => array_map($assets->put(...), (new ImageProcessor())->process(PhonePhoto::jpeg(1, 500 + $age, 400))),
];
$settings = Server::get(SocialSettings::class);
$settings->saveMeta(['id' => '1', 'name' => 'Musterverein', 'token' => 'test-schluessel-der-nie-online-steht', 'instagramId' => '2', 'instagramName' => 'musterverein']);
$settings->saveYoutube('UC' . str_repeat('x', 22), 'Musterverein');
$states->succeed('instagram', [
	$post('11', "Rückblick & Dank\n#musik", 1, 'https://www.instagram.com/p/11/'),
	$post('12', 'Nur auf Instagram', 5, 'https://www.instagram.com/p/12/'),
	...array_map(static fn (int $n): array => $post((string)$n, "Älterer Beitrag $n", $n, "https://www.instagram.com/p/$n/"), range(31, 37)),
]);
$states->succeed('facebook', [$post('1_21', 'Rückblick & Dank', 2, 'https://www.facebook.com/1/posts/21')]);
$states->succeed('youtube', [$post('abcdefghijk', 'Unser Konzertvideo', 9, 'https://www.youtube.com/watch?v=abcdefghijk', 'abcdefghijk')]);
