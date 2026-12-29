<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCA\EasyWebseiteGenerator\Content\DraftStore;
use OCA\EasyWebseiteGenerator\Content\SiteDataMapper;
use OCA\EasyWebseiteGenerator\Generator\InlinePage;
use OCA\EasyWebseiteGenerator\Generator\SiteGenerator;
use OCA\EasyWebseiteGenerator\Publishing\ReleaseStore;
use OCA\EasyWebseiteGenerator\Source\SourceLoader;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IRequest;

class PreviewController extends Controller {
	public function __construct(
		IRequest $request,
		private readonly DraftStore $drafts,
		private readonly ReleaseStore $releases,
		private readonly SourceLoader $sources,
		private readonly SiteGenerator $generator,
		private readonly ITimeFactory $time,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Zeigt den gespeicherten Entwurf oder mit $stand einen früheren Stand. Die Oberfläche ruft die Vorschau als Formular
	 * auf, damit der CSRF-Schutz auch hier gilt und kein Schlüssel in der Adresse steht.
	 *
	 * @return DataDisplayResponse<Http::STATUS_OK, array<string, mixed>>
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/vorschau')]
	public function show(int $stand = 0): DataDisplayResponse {
		$content = ($stand > 0 ? $this->releases->find($stand)?->content : null) ?? $this->drafts->load()->content;
		$content['statistics'] = ['enabled' => false]; // Die eigene Vorschau zählt nicht mit
		$page = InlinePage::from($this->generator->generate(SiteDataMapper::map($content, $this->sources->load(small: true)), $this->time->now()));
		return new DataDisplayResponse($page->html, Http::STATUS_OK, [
			'Content-Type' => 'text/html; charset=utf-8',
			'Content-Security-Policy' => $page->policy,
		]);
	}
}
