<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCA\EasyWebseiteGenerator\Content\DraftStore;
use OCA\EasyWebseiteGenerator\Publishing\PublishException;
use OCA\EasyWebseiteGenerator\Publishing\PublishService;
use OCA\EasyWebseiteGenerator\Publishing\SiteCheckException;
use OCA\EasyWebseiteGenerator\Target\TargetException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/** Zugriff: Mitglieder der Gruppe, siehe AccessMiddleware. */
class PublishController extends Controller {
	public function __construct(
		IRequest $request,
		private readonly DraftStore $drafts,
		private readonly PublishService $service,
		private readonly ?string $userId,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/** Veröffentlicht wird nur der Entwurf, den die Person auch gesehen hat. */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/veroeffentlichen')]
	public function start(int $revision): JSONResponse {
		$draft = $this->drafts->load();
		if ($draft->revision !== $revision) {
			return self::failure('Der Entwurf wurde inzwischen geändert. Bitte sieh dir die Vorschau noch einmal an.');
		}
		try {
			return new JSONResponse(['id' => $this->service->start($draft, (string)$this->userId), 'content' => $draft->content]);
		} catch (PublishException $e) {
			return self::failure($e->getMessage());
		}
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/veroeffentlichen/{id}', requirements: ['id' => '\d+'])]
	public function step(int $id): JSONResponse {
		try {
			return new JSONResponse(['left' => $this->service->step($id, (string)$this->userId)]);
		} catch (PublishException|SiteCheckException|TargetException $e) {
			return self::failure($e->getMessage());
		}
	}

	private static function failure(string $message): JSONResponse {
		return new JSONResponse(['message' => $message], Http::STATUS_CONFLICT);
	}
}
