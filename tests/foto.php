<?php

declare(strict_types=1);

// Gibt das Testfoto mit Aufnahmeort für tests/integration.sh aus.
require __DIR__ . '/Fixtures/PhonePhoto.php';

echo \OCA\EasyWebseiteGenerator\Tests\Fixtures\PhonePhoto::jpeg(6);
