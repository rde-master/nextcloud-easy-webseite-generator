<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use OCA\EasyWebseiteGenerator\Access\AccessGroup;
use OCA\EasyWebseiteGenerator\Controller\ConnectionController;
use OCA\EasyWebseiteGenerator\Controller\DraftController;
use OCA\EasyWebseiteGenerator\Controller\HistoryController;
use OCA\EasyWebseiteGenerator\Controller\PageController;
use OCA\EasyWebseiteGenerator\Controller\PreviewController;
use OCA\EasyWebseiteGenerator\Controller\PublishController;
use OCA\EasyWebseiteGenerator\Controller\SettingsController;
use OCA\EasyWebseiteGenerator\Controller\SourceController;
use OCA\EasyWebseiteGenerator\Middleware\AccessMiddleware;
use OCA\EasyWebseiteGenerator\Middleware\NotPermittedException;
use OCP\AppFramework\Controller;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AccessTest extends TestCase {
	/** @return array<string, array{class-string<Controller>, ?string, bool}> */
	public static function cases(): array {
		$cases = [];
		foreach ([PageController::class, DraftController::class, PreviewController::class, PublishController::class, HistoryController::class, SourceController::class] as $controller) {
			$cases["$controller Mitglied"] = [$controller, 'mitglied', true];
			$cases["$controller Admin ohne Gruppe"] = [$controller, 'admin', false];
			$cases["$controller andere"] = [$controller, 'andere', false];
			$cases["$controller nicht angemeldet"] = [$controller, null, false];
		}
		return $cases + [
			'Verbindungen Mitglied' => [ConnectionController::class, 'mitglied', false],
			'Verbindungen Admin' => [ConnectionController::class, 'admin', true],
			'Verbindungen nicht angemeldet' => [ConnectionController::class, null, false],
			'Einstellungen Mitglied' => [SettingsController::class, 'mitglied', false],
			'Einstellungen Admin' => [SettingsController::class, 'admin', true],
			'Einstellungen nicht angemeldet' => [SettingsController::class, null, false],
		];
	}

	/** @param class-string<Controller> $controller */
	#[DataProvider('cases')]
	public function testRechteJeRolle(string $controller, ?string $userId, bool $allowed): void {
		$this->check($controller, $userId, true, $allowed);
	}

	public function testOhneVorhandeneGruppeHatNiemandZugriff(): void {
		$this->check(PageController::class, 'mitglied', false, false);
	}

	/** @param class-string<Controller> $controller */
	private function check(string $controller, ?string $userId, bool $groupExists, bool $allowed): void {
		$user = $this->createStub(IUser::class);
		$user->method('getUID')->willReturn((string)$userId);
		$session = $this->createStub(IUserSession::class);
		$session->method('getUser')->willReturn($userId === null ? null : $user);
		$groups = $this->createStub(IGroupManager::class);
		$groups->method('groupExists')->willReturn($groupExists);
		$groups->method('isAdmin')->willReturnCallback(static fn (string $id): bool => $id === 'admin');
		$groups->method('isInGroup')->willReturnCallback(static fn (string $id, string $group): bool => $id === 'mitglied' && $group === 'Webseite');
		$config = $this->createStub(IAppConfig::class);
		$config->method('getValueString')->willReturnArgument(2);

		$middleware = new AccessMiddleware($session, new AccessGroup($config, $groups), $groups);
		if (!$allowed) {
			$this->expectException(NotPermittedException::class);
		}
		$middleware->beforeController($this->createStub($controller), 'index');
		$this->addToAssertionCount(1);
	}
}
