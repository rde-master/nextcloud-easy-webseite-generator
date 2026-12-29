<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use OCA\EasyWebseiteGenerator\Source\PostList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PostListTest extends TestCase {
	private const LONG = 'Am Samstag spielen wir unser großes Frühlingskonzert in der Stadthalle';

	/** @return array<string, mixed> */
	private static function post(string $id, string $text, int $time): array {
		return ['id' => $id, 'text' => $text, 'time' => $time, 'url' => "https://example.org/$id", 'videoId' => '', 'files' => [60 => 'a']];
	}

	#[DataProvider('pairs')]
	public function testDoppelteBeitraege(string $instagram, string $facebook, int $distance, bool $same): void {
		$posts = PostList::all(['instagram' => [self::post('1', $instagram, 1_000_000)], 'facebook' => [self::post('2', $facebook, 1_000_000 + $distance)]]);
		self::assertCount($same ? 1 : 2, $posts);
		if ($same) {
			self::assertSame([['instagram', 'facebook'], ['instagram-1', 'facebook-2']], [$posts[0]['networks'], $posts[0]['ids']]);
		}
	}

	/** @return iterable<string, array{string, string, int, bool}> */
	public static function pairs(): iterable {
		yield 'gleich' => ['Hallo zusammen', 'Hallo zusammen', 60, true];
		yield 'Schlagwörter, Links und Emojis' => ["Hallo zusammen! 🎶\n#musik #verein", 'Hallo zusammen https://example.org/x', 3600, true];
		yield 'gekürzt' => [self::LONG . ' und freuen uns auf euch', self::LONG . '…', 3600, true];
		yield 'anderes Datum' => ['Konzert am 3. Mai', 'Konzert am 10. Mai', 60, false];
		yield 'ähnlicher Anfang' => ['Konzert', 'Konzert am 10. Mai in der Halle', 60, false];
		yield 'jedes Jahr derselbe Gruß' => ['Frohe Weihnachten', 'Frohe Weihnachten', 365 * 86400, false];
		yield 'beide ohne Text, gleichzeitig' => ['🎶', '', 30, true];
		yield 'beide ohne Text, später' => ['', '', 3600, false];
		yield 'einer ohne Text' => ['Hallo', '', 30, false];
	}

	public function testJederBeitragWirdHoechstensEinmalZugeordnet(): void {
		$posts = PostList::all([
			'instagram' => [self::post('1', 'Probe heute', 1000), self::post('2', 'Probe heute', 90000)],
			'facebook' => [self::post('3', 'Probe heute', 90100), self::post('4', 'Probe heute', 1100)],
		]);
		self::assertSame([['instagram-2', 'facebook-3'], ['instagram-1', 'facebook-4']], array_column($posts, 'ids'));
	}

	public function testAusblendenAnheftenUndNetzwerkeAusschalten(): void {
		$data = [
			'instagram' => [self::post('1', 'Beide', 5000), self::post('2', 'Nur Instagram', 4000)],
			'facebook' => [self::post('3', 'Beide', 5000)],
			'youtube' => [self::post('4', 'Video', 3000)],
		];
		$all = ['instagram', 'facebook', 'youtube'];
		$ids = static fn (array $posts): array => array_column($posts, 'id');
		self::assertSame(['instagram-1', 'instagram-2', 'youtube-4'], $ids(PostList::visible($data, $all, [], '')));
		self::assertSame(['youtube-4', 'instagram-1', 'instagram-2'], $ids(PostList::visible($data, $all, [], 'youtube-4')));
		self::assertSame(['instagram-2', 'youtube-4'], $ids(PostList::visible($data, $all, ['facebook-3'], '')), 'Das Doppel verschwindet mit');
		self::assertSame(['facebook-3', 'youtube-4'], $ids(PostList::visible($data, ['facebook', 'youtube'], [], '')));
		self::assertSame(['instagram-1'], $ids(PostList::visible(['instagram' => $data['instagram']], $all, ['instagram-2'], 'gibt-es-nicht')));
	}

	public function testTitel(): void {
		$title = static fn (string $text): string => PostList::all(['instagram' => [self::post('1', $text, 1_796_000_000)]])[0]['title'];
		self::assertSame('Erste Zeile', $title("Erste Zeile\nZweite"));
		self::assertSame('Beitrag vom 30. November 2026', $title('🎶'));
		$long = $title(str_repeat('Wörter ', 40));
		self::assertStringEndsWith('Wörter …', $long);
		self::assertLessThanOrEqual(112, mb_strlen($long));
	}
}
