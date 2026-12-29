<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Settings;

use OCA\EasyWebseiteGenerator\Access\AccessGroup;
use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCA\EasyWebseiteGenerator\Source\SocialSettings;
use OCA\EasyWebseiteGenerator\Source\SourceSettings;
use OCA\EasyWebseiteGenerator\Target\TargetSettings;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\Settings\ISettings;
use OCP\Util;

class AdminSettings implements ISettings {
	public function __construct(
		private readonly AccessGroup $group,
		private readonly IGroupManager $groups,
		private readonly TargetSettings $target,
		private readonly SourceSettings $sources,
		private readonly SocialSettings $social,
		private readonly IInitialState $state,
	) {
	}

	#[\Override]
	public function getForm(): TemplateResponse {
		$this->state->provideInitialState('settings', [
			'group' => $this->group->id(),
			'groupExists' => $this->group->exists($this->group->id()),
			'groups' => array_values(array_map(
				static fn (IGroup $group): array => ['id' => $group->getGID(), 'label' => $group->getDisplayName()],
				$this->groups->search('', 500),
			)),
			'sources' => $this->sources->describe(),
			'social' => $this->social->describe(),
			'target' => $this->target->describe(),
		]);
		Util::addScript(Application::APP_ID, Application::APP_ID . '-admin');
		Util::addStyle(Application::APP_ID, Application::APP_ID . '-admin');
		return new TemplateResponse(Application::APP_ID, 'admin', [], '');
	}

	#[\Override]
	public function getSection(): string {
		return 'additional';
	}

	#[\Override]
	public function getPriority(): int {
		return 50;
	}
}
