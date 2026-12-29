<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCA\EasyWebseiteGenerator\Publishing\PublishException;
use OCA\EasyWebseiteGenerator\Publishing\UpdateService;
use OCA\EasyWebseiteGenerator\Source\SourceLoader;
use OCA\EasyWebseiteGenerator\Source\SourceOverview;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/** Fotos, Termine und Status. Zugriff: Mitglieder der Gruppe, siehe AccessMiddleware. */
class SourceController extends Controller {
	private const SECONDS_PER_STEP = 8;

	public function __construct(
		IRequest $request,
		private readonly SourceOverview $overview,
		private readonly SourceLoader $loader,
		private readonly UpdateService $updates,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/quellen')]
	public function index(): JSONResponse {
		return new JSONResponse($this->overview->describe());
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/quellen/aktualisieren')]
	public function update(): JSONResponse {
		$end = microtime(true) + self::SECONDS_PER_STEP;
		try {
			return new JSONResponse(['left' => $this->updates->step(static fn (): bool => microtime(true) >= $end, true)]);
		} catch (PublishException $e) {
			return new JSONResponse(['message' => $e->getMessage()], Http::STATUS_CONFLICT);
		}
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/beitraege/{id}', requirements: ['id' => '[\w-]+'])]
	public function post(string $id): DataDisplayResponse|JSONResponse {
		return $this->image($this->loader->postThumbnail($id));
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/fotos/{id}', requirements: ['id' => '\d+'])]
	public function photo(int $id): DataDisplayResponse|JSONResponse {
		return $this->image($this->loader->thumbnail($id));
	}

	private function image(?string $webp): DataDisplayResponse|JSONResponse {
		return $webp === null
			? new JSONResponse(['message' => 'Dieses Bild gibt es nicht.'], Http::STATUS_NOT_FOUND)
			: new DataDisplayResponse($webp, Http::STATUS_OK, ['Content-Type' => 'image/webp']);
	}
}
