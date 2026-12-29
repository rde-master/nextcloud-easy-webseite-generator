<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use PHPUnit\Framework\TestCase;

/** Angaben, die an mehreren Stellen stehen, dürfen nicht auseinanderlaufen. */
class AppInfoTest extends TestCase {
	public function testVersionUndPlattformStimmen(): void {
		$info = simplexml_load_file(__DIR__ . '/../../appinfo/info.xml');
		self::assertNotFalse($info);
		$package = json_decode((string)file_get_contents(__DIR__ . '/../../package.json'), true, 512, JSON_THROW_ON_ERROR);

		self::assertSame('easywebseitegenerator', (string)$info->id);
		self::assertSame($package['version'], (string)$info->version);
		self::assertSame('35', (string)$info->dependencies->nextcloud['min-version']);
		self::assertSame('35', (string)$info->dependencies->nextcloud['max-version']);
	}
}
