<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use OCA\EasyWebseiteGenerator\Source\AssetStore;
use OCA\EasyWebseiteGenerator\Source\FacebookSource;
use OCA\EasyWebseiteGenerator\Source\ImageProcessor;
use OCA\EasyWebseiteGenerator\Source\InstagramSource;
use OCA\EasyWebseiteGenerator\Source\MetaClient;
use OCA\EasyWebseiteGenerator\Source\SocialSettings;
use OCA\EasyWebseiteGenerator\Source\SocialSource;
use OCA\EasyWebseiteGenerator\Source\SourceException;
use OCA\EasyWebseiteGenerator\Source\WebClient;
use OCA\EasyWebseiteGenerator\Source\YoutubeSource;
use OCA\EasyWebseiteGenerator\Tests\Fixtures\PhonePhoto;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class SocialTest extends TestCase {
	private const TOKEN = 'geheimer-schluessel';
	/** @var list<array{string, array<string, mixed>}> */
	private array $requests = [];
	/** @var array<string, string> */
	private array $stored = [];

	private const FEED = '<?xml version="1.0"?><feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom"><title>Kanal &amp; Verein</title>
		<entry><yt:videoId>abc-DEF_123</yt:videoId><title>Konzert &lt;b&gt;</title><published>2026-12-01T10:00:00+00:00</published><media:group><media:description>Aus der Halle</media:description></media:group></entry>
		<entry><yt:videoId>"onclick=</yt:videoId><title>kaputt</title><published>2026-12-01T10:00:00+00:00</published></entry></feed>';

	public function testYoutube(): void {
		$source = $this->source(YoutubeSource::class, ['youtube.com/feeds' => [200, self::FEED], 'maxresdefault' => [404, ''], 'hq720' => [200, PhonePhoto::jpeg(1, 60, 40)]]);
		$result = $source->fetch([], static fn (): bool => false);
		self::assertCount(1, $result->data);
		self::assertSame(['abc-DEF_123', "Konzert <b>\nAus der Halle", strtotime('2026-12-01T10:00:00Z')], [$result->data[0]['videoId'], $result->data[0]['text'], $result->data[0]['time']]);
		self::assertSame([60], array_keys($result->data[0]['files']));

		$this->requests = [];
		self::assertSame($result->data, $source->fetch($result->data, static fn (): bool => false)->data);
		self::assertCount(1, $this->requests, 'Bilder werden nur einmal geladen');
	}

	public function testXmlMitEntitaetenWirdAbgelehnt(): void {
		$this->expectException(SourceException::class);
		$this->source(YoutubeSource::class, ['feeds' => [200, '<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><feed xmlns="http://www.w3.org/2005/Atom"><title>&e;</title></feed>']])->fetch([], static fn (): bool => false);
	}

	public function testInstagram(): void {
		$answer = json_encode(['data' => [
			['id' => '1', 'caption' => 'Bild', 'media_type' => 'IMAGE', 'media_url' => 'https://scontent.cdninstagram.com/1.jpg?oh=signatur&oe=123', 'permalink' => 'https://www.instagram.com/p/1/', 'timestamp' => '2026-12-01T10:00:00+0000'],
			['id' => '2', 'media_type' => 'VIDEO', 'thumbnail_url' => 'https://scontent-fra3-1.cdninstagram.com/2.jpg', 'permalink' => 'https://www.instagram.com/reel/2/', 'timestamp' => '2026-12-02T10:00:00+0000'],
			['id' => '3', 'media_type' => 'CAROUSEL_ALBUM', 'children' => ['data' => [['media_type' => 'IMAGE', 'media_url' => 'https://a.fbcdn.net/3.jpg']]], 'permalink' => 'https://www.instagram.com/p/3/', 'timestamp' => '2026-12-03T10:00:00+0000'],
			['id' => '4', 'media_type' => 'IMAGE', 'media_url' => 'https://fbcdn.net.example.org/4.jpg', 'timestamp' => '2026-12-04T10:00:00+0000'],
			['id' => '../5', 'timestamp' => '2026-12-04T10:00:00+0000'], 'unsinn',
		]], JSON_THROW_ON_ERROR);
		$result = $this->source(InstagramSource::class, ['/222/media' => [200, $answer], '.jpg' => [200, PhonePhoto::jpeg(1, 60, 40)]])->fetch([], static fn (): bool => false);
		self::assertSame(['1', '2', '3'], array_column($result->data, 'id'));
		foreach ($this->requests as [$url, $options]) {
			self::assertStringNotContainsString(self::TOKEN, $url . json_encode($options['query'] ?? []));
			self::assertStringNotContainsString('example.org', $url);
			self::assertSame(str_contains($url, 'graph.facebook.com'), isset($options['headers']['Authorization']), 'Schlüssel nur an Meta selbst');
			self::assertFalse($options['allow_redirects']);
			// Guzzle ersetzt mit „query“ die Parameter in der Adresse, auch wenn die Angabe leer ist
			self::assertSame(str_contains($url, 'graph.facebook.com'), isset($options['query']), 'Signatur der Bildadresse bleibt erhalten');
		}
	}

	public function testFacebookNurEigeneVeroeffentlichte(): void {
		$post = ['message' => 'Hallo', 'created_time' => '2026-12-01T10:00:00+0000', 'full_picture' => 'https://scontent.xx.fbcdn.net/1.jpg', 'permalink_url' => 'https://www.facebook.com/1', 'is_published' => true, 'from' => ['id' => '111']];
		$answer = json_encode(['data' => [
			['id' => '111_1'] + $post,
			['id' => '111_2', 'is_published' => false] + $post,
			['id' => '111_3', 'is_hidden' => true] + $post,
			['id' => '111_4', 'from' => ['id' => '999']] + $post,
			array_diff_key(['id' => '111_5'] + $post, ['full_picture' => 1]),
		]], JSON_THROW_ON_ERROR);
		$result = $this->source(FacebookSource::class, ['/111/feed' => [200, $answer], '.jpg' => [200, PhonePhoto::jpeg(1, 60, 40)]])->fetch([], static fn (): bool => false);
		self::assertSame(['111_1'], array_column($result->data, 'id'));
	}

	#[DataProvider('failures')]
	public function testFehlerVonMetaSindVerstaendlich(int $status, string $body, string $message): void {
		try {
			$this->source(FacebookSource::class, ['/111/feed' => [$status, $body]])->fetch([], static fn (): bool => false);
			self::fail('Kein Fehler');
		} catch (SourceException $e) {
			self::assertStringContainsString($message, $e->getMessage());
			self::assertStringNotContainsString(self::TOKEN, $e->getMessage());
		}
	}

	/** @return iterable<string, array{int, string, string}> */
	public static function failures(): iterable {
		yield 'abgelaufen' => [400, '{"error":{"code":190,"message":"geheimer-schluessel"}}', 'erneuere'];
		yield 'Rechte' => [403, '{"error":{"code":200}}', 'Berechtigungen'];
		yield 'zu viel' => [400, '{"error":{"code":80001}}', 'keine weiteren Abfragen'];
		yield 'Störung' => [503, '<html>', 'Störung'];
		yield 'Unsinn' => [200, 'kein JSON', 'abgelehnt'];
		yield 'zu groß' => [200, str_repeat('x', 5_100_000), 'zu groß'];
	}

	public function testUmtauschSchicktGeheimesNieInDerAdresse(): void {
		$pages = (new MetaClient($this->web([
			'oauth/access_token' => [200, '{"access_token":"lang"}'],
			'me/accounts' => [200, '{"data":[{"id":"111","name":"Verein","access_token":"seite","instagram_business_account":{"id":"222","username":"verein"}},{"id":"112","name":"Ohne","access_token":"zwei"}]}'],
		])))->pages('123', 'app-geheim', self::TOKEN);
		self::assertSame(['id' => '111', 'name' => 'Verein', 'token' => 'seite', 'instagramId' => '222', 'instagramName' => 'verein'], $pages[0]);
		self::assertSame('', $pages[1]['instagramId']);
		self::assertSame('https://graph.facebook.com/v27.0/oauth/access_token', $this->requests[0][0]);
		self::assertSame('app-geheim', $this->requests[0][1]['body']['client_secret']);
		self::assertSame('Bearer lang', $this->requests[1][1]['headers']['Authorization']);
	}

	/**
	 * @template T of SocialSource
	 * @param class-string<T> $class
	 * @param array<string, array{int, string}> $answers
	 * @return T
	 */
	private function source(string $class, array $answers): SocialSource {
		$settings = $this->createStub(SocialSettings::class);
		$settings->method('networks')->willReturn(['instagram', 'facebook', 'youtube']);
		$settings->method('youtubeChannel')->willReturn('UC_x5XG1OV2P6uZZ5FSM9Ttw');
		$settings->method('facebookPage')->willReturn('111');
		$settings->method('instagramAccount')->willReturn('222');
		$settings->method('metaToken')->willReturn(self::TOKEN);
		$assets = $this->createStub(AssetStore::class);
		$assets->method('put')->willReturnCallback(function (string $data): string {
			$this->stored[md5($data)] = $data;
			return md5($data);
		});
		$assets->method('has')->willReturnCallback(fn (string $name): bool => isset($this->stored[$name]));
		$web = $this->web($answers);
		return new $class($settings, $web, new MetaClient($web), new ImageProcessor(), $assets, new NullLogger());
	}

	/** @param array<string, array{int, string}> $answers Teil der Adresse => Statuscode und Inhalt */
	private function web(array $answers): WebClient {
		$answer = function (string $url, array $options) use ($answers): IResponse {
			$this->requests[] = [$url, $options];
			foreach ($answers as $part => [$status, $body]) {
				if (str_contains($url, $part)) {
					$stream = fopen('php://temp', 'r+b');
					self::assertNotFalse($stream);
					fwrite($stream, $body);
					rewind($stream);
					$response = $this->createStub(IResponse::class);
					$response->method('getStatusCode')->willReturn($status);
					$response->method('getBody')->willReturn($stream);
					return $response;
				}
			}
			self::fail("Unerwartete Anfrage: $url");
		};
		$client = $this->createStub(IClient::class);
		$client->method('get')->willReturnCallback($answer);
		$client->method('post')->willReturnCallback($answer);
		$clients = $this->createStub(IClientService::class);
		$clients->method('newClient')->willReturn($client);
		return new WebClient($clients);
	}
}
