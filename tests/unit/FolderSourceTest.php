<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use OCA\EasyWebseiteGenerator\Source\AssetStore;
use OCA\EasyWebseiteGenerator\Source\FolderSource;
use OCA\EasyWebseiteGenerator\Source\ImageProcessor;
use OCA\EasyWebseiteGenerator\Source\SourceException;
use OCA\EasyWebseiteGenerator\Source\SourceSettings;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\PhonePhoto;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\IUser;
use OCP\IUserManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class FolderSourceTest extends TestCase {
	/** @var array<string, string> */
	private array $stored = [];
	private int $reads = 0;

	public function testNurGeaendertesWirdNeuBerechnet(): void {
		$files = ['Orchester' => ['b.jpg' => PhonePhoto::jpeg(1, 60, 40), 'defekt.jpg' => 'kein Bild'], 'Dokumente' => ['Satzung.pdf' => '%PDF-1.4'], '' => []];
		$first = $this->source($files)->fetch([], static fn (): bool => false);
		self::assertSame(0, $first->left);
		self::assertSame(3, $this->reads);
		self::assertSame(['document', 'photo', 'problem'], array_column($first->data, 'kind'));

		$second = $this->source($files)->fetch($first->data, static fn (): bool => false);
		self::assertSame($first->data, $second->data);
		self::assertSame(3, $this->reads);

		$files['Orchester']['b.jpg'] = PhonePhoto::jpeg(1, 80, 40);
		$this->source($files)->fetch($first->data, static fn (): bool => false);
		self::assertSame(4, $this->reads);

		$this->stored = []; // Zwischenspeicher verloren
		$this->source($files)->fetch($first->data, static fn (): bool => false);
		self::assertSame(6, $this->reads);
	}

	public function testArbeitetInKleinenSchritten(): void {
		$files = ['Orchester' => ['a.jpg' => PhonePhoto::jpeg(1, 60, 40), 'b.jpg' => PhonePhoto::jpeg(1, 61, 40), 'c.jpg' => PhonePhoto::jpeg(1, 62, 40)]];
		$data = [];
		foreach ([2, 1, 0] as $left) {
			$result = $this->source($files)->fetch($data, static fn (): bool => true);
			self::assertSame($left, $result->left);
			$data = $result->data;
		}
		self::assertSame(['a.jpg', 'b.jpg', 'c.jpg'], array_column($data, 'name'));
	}

	public function testZerlegteUmlauteUndNatuerlicheReihenfolge(): void {
		$photo = PhonePhoto::jpeg(1, 60, 40);
		$result = $this->source(["Schu\u{308}ler" => ['Bild 10.jpg' => $photo, 'Bild 2.jpg' => $photo, '.versteckt.jpg' => $photo]])->fetch([], static fn (): bool => false);
		self::assertSame(['Schüler', 'Schüler'], array_column($result->data, 'folder'));
		self::assertSame(['Bild 2.jpg', 'Bild 10.jpg'], array_column($result->data, 'name'));
	}

	public function testFehlenderOrdner(): void {
		$this->expectException(SourceException::class);
		$this->expectExceptionMessage('gibt es nicht mehr');
		$this->source(null)->fetch([], static fn (): bool => false);
	}

	/** @param ?array<string, array<string, string>> $content Unterordner => Datei => Inhalt */
	private function source(?array $content): FolderSource {
		$settings = $this->createStub(SourceSettings::class);
		$settings->method('user')->willReturn('verein');
		$settings->method('folder')->willReturn('Webseite');
		$users = $this->createStub(IUserManager::class);
		$users->method('get')->willReturn($this->createStub(IUser::class));

		$home = $this->createStub(Folder::class);
		if ($content === null) {
			$home->method('get')->willThrowException(new NotFoundException());
		} else {
			$folders = [];
			foreach ($content as $name => $files) {
				$folders[] = $this->folder($name, array_map(fn (string $file, string $data): File => $this->file("$name/$file", $file, $data), array_keys($files), $files));
			}
			$home->method('get')->willReturn($this->folder('Webseite', $folders));
		}
		$root = $this->createStub(IRootFolder::class);
		$root->method('getUserFolder')->willReturn($home);

		$assets = $this->createStub(AssetStore::class);
		$assets->method('put')->willReturnCallback(function (string $data): string {
			$this->stored[hash('sha256', $data)] = $data;
			return hash('sha256', $data);
		});
		$assets->method('has')->willReturnCallback(fn (string $name): bool => isset($this->stored[$name]));
		return new FolderSource($settings, $root, $users, new ImageProcessor(), $assets, new NullLogger());
	}

	/** @param list<File|Folder> $nodes */
	private function folder(string $name, array $nodes): Folder {
		$folder = $this->createStub(Folder::class);
		$folder->method('getName')->willReturn($name);
		$folder->method('getDirectoryListing')->willReturn($nodes);
		return $folder;
	}

	private function file(string $path, string $name, string $data): File {
		$file = $this->createStub(File::class);
		$file->method('getId')->willReturn(crc32($path));
		$file->method('getName')->willReturn($name);
		$file->method('getEtag')->willReturn(md5($data));
		$file->method('getSize')->willReturn(strlen($data));
		$file->method('getContent')->willReturnCallback(function () use ($data): string {
			$this->reads++;
			return $data;
		});
		return $file;
	}
}
