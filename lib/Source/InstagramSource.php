<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

/** Eigene Beiträge des Instagram-Kontos, das mit der Facebook-Seite verknüpft ist. */
class InstagramSource extends SocialSource {
	#[\Override]
	public function name(): string {
		return 'instagram';
	}

	#[\Override]
	protected function entries(): array {
		$answer = $this->meta->get($this->settings->instagramAccount() . '/media', [
			'fields' => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp,children{media_type,media_url,thumbnail_url}',
			'limit' => '25',
		], $this->settings->metaToken());
		$entries = [];
		foreach (MetaClient::rows($answer) as $row) {
			$time = strtotime(MetaClient::text($row, 'timestamp'));
			$id = MetaClient::text($row, 'id');
			if (!ctype_digit($id) || $time === false) {
				continue;
			}
			$images = [];
			foreach ([$row, ...MetaClient::rows(is_array($row['children'] ?? null) ? $row['children'] : [])] as $media) {
				// Bei Videos ist media_url das Video selbst und fehlt bei geschützter Musik
				$images[] = MetaClient::text($media, MetaClient::text($media, 'media_type') === 'VIDEO' ? 'thumbnail_url' : 'media_url');
			}
			$entries[] = new PostEntry($id, MetaClient::text($row, 'caption'), $time, MetaClient::text($row, 'permalink'), array_slice(array_values(array_filter($images)), 0, 3));
		}
		return $entries;
	}
}
