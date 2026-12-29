<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCA\EasyWebseiteGenerator\Content\DraftConflictException;
use OCA\EasyWebseiteGenerator\Content\DraftStore;
use OCA\EasyWebseiteGenerator\Publishing\ReleaseStore;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IRequest;
use OCP\IUserManager;
use OCP\Log\Audit\CriticalActionPerformedEvent;

/** Frühere Stände. Zugriff: Mitglieder der Gruppe, siehe AccessMiddleware. */
class HistoryController extends Controller {
	public function __construct(
		IRequest $request,
		private readonly ReleaseStore $releases,
		private readonly DraftStore $drafts,
		private readonly IUserManager $users,
		private readonly IEventDispatcher $events,
		private readonly ?string $userId,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/staende')]
	public function index(): JSONResponse {
		return new JSONResponse(array_map(fn (array $entry): array => [
			'id' => $entry['id'],
			'action' => $entry['action'],
			'user' => $this->users->getDisplayName($entry['userId']) ?? $entry['userId'],
			'time' => $entry['time'],
			'releaseId' => $entry['releaseId'],
		], $this->releases->history()));
	}

	/** Macht einen früheren Stand zum Entwurf. Online geht er erst mit dem nächsten Veröffentlichen. */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/staende/{id}/wiederherstellen', requirements: ['id' => '\d+'])]
	public function restore(int $id, int $revision): JSONResponse {
		$release = $this->releases->find($id);
		if ($release === null || $release->finishedAt === null) {
			return new JSONResponse(['message' => 'Diesen Stand gibt es nicht mehr.'], Http::STATUS_NOT_FOUND);
		}
		try {
			$draft = $this->drafts->save($release->content, $revision, (string)$this->userId);
		} catch (DraftConflictException) {
			return new JSONResponse(['message' => 'Der Entwurf wurde inzwischen geändert. Bitte lade die Seite neu.'], Http::STATUS_CONFLICT);
		}
		$this->releases->logRestore($id, (string)$this->userId);
		$this->events->dispatchTyped(new CriticalActionPerformedEvent('Webseite: Stand %s als Entwurf wiederhergestellt von "%s"', [$id, $this->userId]));
		return new JSONResponse(['content' => $draft->content, 'revision' => $draft->revision]);
	}
}
