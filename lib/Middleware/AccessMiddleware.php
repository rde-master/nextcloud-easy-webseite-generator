<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Middleware;

use Exception;
use OCA\EasyWebseiteGenerator\Access\AccessGroup;
use OCA\EasyWebseiteGenerator\Controller\ConnectionController;
use OCA\EasyWebseiteGenerator\Controller\PageController;
use OCA\EasyWebseiteGenerator\Controller\SettingsController;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Middleware;
use OCP\IGroupManager;
use OCP\IUserSession;

/**
 * Prüft jede Route der App. Neue Controller sind damit von selbst auf die
 * Gruppe beschränkt, Einstellungen auf Administratoren.
 */
class AccessMiddleware extends Middleware {
	public function __construct(
		private readonly IUserSession $session,
		private readonly AccessGroup $group,
		private readonly IGroupManager $groups,
	) {
	}

	#[\Override]
	public function beforeController(Controller $controller, string $methodName): void {
		$userId = $this->session->getUser()?->getUID();
		$allowed = $controller instanceof SettingsController || $controller instanceof ConnectionController
			? $userId !== null && $this->groups->isAdmin($userId)
			: $this->group->includes($userId);
		if (!$allowed) {
			throw new NotPermittedException();
		}
	}

	#[\Override]
	public function afterException(Controller $controller, string $methodName, Exception $exception): Response {
		if (!$exception instanceof NotPermittedException) {
			throw $exception;
		}
		$message = 'Diesen Bereich dürfen nur Mitglieder der Gruppe für die Webseite öffnen.';
		return $controller instanceof PageController
			? new TemplateResponse('core', '403', ['message' => $message], TemplateResponse::RENDER_AS_ERROR, Http::STATUS_FORBIDDEN)
			: new JSONResponse(['message' => $message], Http::STATUS_FORBIDDEN);
	}
}
