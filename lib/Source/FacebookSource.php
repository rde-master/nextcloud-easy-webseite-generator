<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

/** Eigene Beiträge der Facebook-Seite. */
class FacebookSource extends SocialSource {
	#[\Override]
	public function name(): string {
		return 'facebook';
	}

	#[\Override]
	protected function entries(): array {
		$page = $this->settings->facebookPage();
		$answer = $this->meta->get("$page/feed", [
			'fields' => 'id,message,created_time,full_picture,permalink_url,is_published,is_hidden,from{id}',
			'limit' => '25',
		], $this->settings->metaToken());
		$entries = [];
		foreach (MetaClient::rows($answer) as $row) {
			$id = MetaClient::text($row, 'id');
			$time = strtotime(MetaClient::text($row, 'created_time'));
			// Die Liste enthält auch geplante Beiträge und solche von Besuchern der Seite
			$isOwn = is_array($row['from'] ?? null) && MetaClient::text($row['from'], 'id') === $page;
			if (!$isOwn || ($row['is_published'] ?? false) !== true || ($row['is_hidden'] ?? false) === true || preg_match('/^\d+(_\d+)?\z/', $id) !== 1 || $time === false) {
				continue;
			}
			$entries[] = new PostEntry($id, MetaClient::text($row, 'message'), $time, MetaClient::text($row, 'permalink_url'), array_values(array_filter([MetaClient::text($row, 'full_picture')])));
		}
		return $entries;
	}
}
