<?php

declare(strict_types=1);

// Prüft appinfo/info.xml gegen das Schema des Nextcloud App Stores.
$schema = file_get_contents('https://apps.nextcloud.com/schema/apps/info.xsd');
$info = new DOMDocument();
if ($schema === false || !$info->load(__DIR__ . '/../appinfo/info.xml') || !$info->schemaValidateSource($schema)) {
	fwrite(STDERR, "info.xml ist ungültig oder das Schema war nicht erreichbar.\n");
	exit(1);
}
echo "info.xml ist gültig.\n";
