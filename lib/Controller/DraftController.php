<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCA\EasyWebseiteGenerator\Content\DraftConflictException;
use OCA\EasyWebseiteGenerator\Content\DraftStore;
use OCA\EasyWebseiteGenerator\Content\InvalidContentException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserManager;

class DraftController extends Controller {
	public function __construct(
		IRequest $request,
		private readonly DraftStore $drafts,
		private readonly IUserManager $users,
		private readonly ?string $userId,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Zugriff: Mitglieder der Gruppe, siehe AccessMiddleware.
	 *
	 * @param array<array-key, mixed> $content
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PUT', url: '/entwurf')]
	public function save(int $revision, array $content): JSONResponse {
		try {
			$draft = $this->drafts->save($content, $revision, (string)$this->userId);
			return new JSONResponse(['content' => $draft->content, 'revision' => $draft->revision]);
		} catch (InvalidContentException $e) {
			return new JSONResponse(['errors' => $e->errors], Http::STATUS_UNPROCESSABLE_ENTITY);
		} catch (DraftConflictException) {
			$draft = $this->drafts->load();
			return new JSONResponse([
				'content' => $draft->content,
				'revision' => $draft->revision,
				'user' => $this->users->getDisplayName($draft->userId) ?? $draft->userId,
			], Http::STATUS_CONFLICT);
		}
	}
}
