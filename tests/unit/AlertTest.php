<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use OCA\EasyWebseiteGenerator\Publishing\AlertService;
use OCA\EasyWebseiteGenerator\Source\SocialSettings;
use OCA\EasyWebseiteGenerator\Source\SourceState;
use OCA\EasyWebseiteGenerator\Source\SourceStore;
use OCP\IURLGenerator;
use OCP\Mail\IMailer;
use OCP\Mail\IMessage;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class AlertTest extends TestCase {
	/** @var array<string, SourceState> */
	private array $states = [];
	/** @var list<string> */
	private array $mails = [];
	private bool $mailWorks = true;

	public function testGenauEineMailJeStoerungUndEineDanach(): void {
		$alerts = $this->alerts('admin@example.org');
		foreach ([1, 2, 3, 4, 5] as $failures) {
			$this->set('youtube', $failures, 'YouTube liefert nichts');
			$alerts->notify();
			self::assertCount($failures < 3 ? 0 : 1, $this->mails);
		}
		self::assertStringContainsString('YouTube: YouTube liefert nichts', $this->mails[0]);
		$this->set('youtube', 0);
		$alerts->notify();
		$alerts->notify();
		self::assertCount(2, $this->mails);
		self::assertStringContainsString('behoben', $this->mails[1]);
	}

	public function testMehrereStoerungenInEinerMail(): void {
		$this->set('youtube', 3, 'A');
		$this->set('calendar', 3, 'B');
		$this->alerts('admin@example.org')->notify();
		self::assertCount(1, $this->mails);
	}

	public function testFehlgeschlageneMailWirdNachgeholt(): void {
		$alerts = $this->alerts('admin@example.org');
		$this->set('website', 3, 'A');
		$this->mailWorks = false;
		$alerts->notify();
		$this->mailWorks = true;
		$alerts->notify();
		self::assertCount(1, $this->mails);
	}

	public function testOhneAdresseKeineMail(): void {
		$this->set('website', 3, 'A');
		$this->alerts('')->notify();
		self::assertSame([], $this->mails);
	}

	private function set(string $name, int $failures, string $error = ''): void {
		$this->states[$name] = new SourceState([], 1, 1, $error, $failures, ($this->states[$name] ?? null)->notified ?? false);
	}

	private function alerts(string $email): AlertService {
		$settings = $this->createStub(SocialSettings::class);
		$settings->method('alertEmail')->willReturn($email);
		$store = $this->createStub(SourceStore::class);
		$store->method('load')->willReturnCallback(fn (string $name): SourceState => $this->states[$name] ?? new SourceState());
		$store->method('setNotified')->willReturnCallback(function (string $name, bool $notified): void {
			$old = $this->states[$name];
			$this->states[$name] = new SourceState([], 1, 1, $old->error, $old->failures, $notified);
		});
		$mailer = $this->createStub(IMailer::class);
		$mailer->method('createMessage')->willReturnCallback(function (): IMessage {
			$message = $this->createStub(IMessage::class);
			$message->method('setPlainBody')->willReturnCallback(function (string $body) use ($message): IMessage {
				if ($this->mailWorks) {
					$this->mails[] = $body;
				}
				return $message;
			});
			return $message;
		});
		$mailer->method('send')->willReturnCallback(fn (): array => $this->mailWorks ? [] : ['admin@example.org']);
		return new AlertService($settings, $store, $mailer, $this->createStub(IURLGenerator::class), new NullLogger());
	}
}
