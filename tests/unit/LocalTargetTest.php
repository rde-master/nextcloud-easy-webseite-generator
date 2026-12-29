<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use OCA\EasyWebseiteGenerator\Target\FtpsTarget;
use OCA\EasyWebseiteGenerator\Target\LocalTarget;
use OCA\EasyWebseiteGenerator\Target\TargetException;
use OCA\EasyWebseiteGenerator\Target\TargetPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LocalTargetTest extends TestCase {
	private string $base;

	#[\Override]
	protected function setUp(): void {
		$this->base = sys_get_temp_dir() . '/ewg-' . bin2hex(random_bytes(6));
		mkdir("$this->base/web", recursive: true);
		mkdir("$this->base/nextcloud/data", recursive: true);
		file_put_contents("$this->base/wichtig.txt", 'wichtig');
	}

	#[\Override]
	protected function tearDown(): void {
		$items = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->base, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
		foreach ($items as $item) {
			$item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
		}
		rmdir($this->base);
	}

	private function target(string $folder = 'web'): LocalTarget {
		return new LocalTarget("$this->base/$folder", ["$this->base/nextcloud"]);
	}

	public function testDateienVerwalten(): void {
		$target = $this->target();
		self::assertSame([], $target->names(''));
		self::assertSame([], $target->names('bilder'));
		self::assertNull($target->read('index.html'));
		$target->write('index.html.neu', 'neu');
		$target->write('bilder/a.webp', 'bild');
		$target->write('index.html', 'alt');
		$target->rename('index.html.neu', 'index.html');
		self::assertSame('neu', $target->read('index.html'));
		self::assertSame(['bilder', 'index.html'], $target->names(''));
		$target->delete('bilder/a.webp');
		$target->delete('bilder/a.webp');
		self::assertSame([], $target->names('bilder'));
	}

	/** @return list<array{string}> */
	public static function badPaths(): array {
		return [['../wichtig.txt'], ['bilder/../../wichtig.txt'], ['/etc/passwd'], ['a/b/c.txt'], [''], ['.'], ['..'], ["index.html\n"], ["a\r\nDELE b"], ['a b'], ['bilder/']];
	}

	#[DataProvider('badPaths')]
	public function testUnzulaessigePfade(string $path): void {
		$this->expectException(TargetException::class);
		TargetPath::check($path);
	}

	public function testFolgtKeinenVerknuepfungen(): void {
		symlink($this->base, "$this->base/web/bilder");
		symlink("$this->base/wichtig.txt", "$this->base/web/index.html");
		foreach (['bilder/wichtig.txt', 'index.html'] as $path) {
			try {
				$this->target()->write($path, 'kaputt');
				self::fail($path);
			} catch (TargetException) {
			}
		}
		self::assertSame('wichtig', file_get_contents("$this->base/wichtig.txt"));
	}

	/** @return list<array{string}> */
	public static function badRoots(): array {
		return [['nextcloud'], ['nextcloud/data'], ['.'], ['fehlt'], ['wichtig.txt']];
	}

	#[DataProvider('badRoots')]
	public function testUngeeigneteZielordner(string $folder): void {
		$this->expectException(TargetException::class);
		$this->target($folder);
	}

	public function testWurzelIstKeinZiel(): void {
		$this->expectException(TargetException::class);
		new LocalTarget('/', ["$this->base/nextcloud"]);
	}

	/** @return list<array{string, string}> */
	public static function badFtps(): array {
		return [['host/pfad', ''], ['user@host', ''], ["host\r\n", ''], ['', ''], ['example.org', "a\r\nDELE b"], ['example.org', '../andere']];
	}

	#[DataProvider('badFtps')]
	public function testUngueltigeFtpsAngaben(string $host, string $folder): void {
		$this->expectException(TargetException::class);
		new FtpsTarget($host, 21, 'x', 'x', $folder, '');
	}
}
