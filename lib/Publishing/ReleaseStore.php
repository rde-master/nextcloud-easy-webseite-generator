<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Publishing;

use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/** Veröffentlichte Stände und das Protokoll, wer wann veröffentlicht oder wiederhergestellt hat. */
class ReleaseStore {
	private const TABLE = 'ewg_release';
	private const PUBLISH = 'publish';
	private const RESTORE = 'restore';
	private const KEEP = 50;

	public function __construct(
		private readonly IDBConnection $db,
		private readonly ITimeFactory $time,
	) {
	}

	/** @param array<string, array<string, mixed>> $content */
	public function create(array $content, string $userId): int {
		return $this->insert(self::PUBLISH, json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $userId, null, null);
	}

	public function logRestore(int $releaseId, string $userId): void {
		$this->insert(self::RESTORE, '', $userId, $this->time->getTime(), $releaseId);
	}

	public function finish(int $id): void {
		$query = $this->db->getQueryBuilder();
		$query->update(self::TABLE)
			->set('finished_at', $query->createNamedParameter($this->time->getTime(), IQueryBuilder::PARAM_INT))
			->where($query->expr()->eq('id', $query->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
			->andWhere($query->expr()->isNull('finished_at'));
		$query->executeStatement();
		$this->prune();
	}

	public function find(int $id): ?Release {
		$query = $this->select('id', 'content', 'user_id', 'finished_at');
		$query->andWhere($query->expr()->eq('id', $query->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->one($query);
	}

	/** Der Stand, der gerade online ist. */
	public function current(): ?Release {
		$query = $this->select('id', 'content', 'user_id', 'finished_at');
		$query->andWhere($query->expr()->isNotNull('finished_at'))->orderBy('id', 'DESC')->setMaxResults(1);
		return $this->one($query);
	}

	/** Ob nach diesem schon ein anderer Stand veröffentlicht wurde oder gerade wird. */
	public function isOutdated(int $id): bool {
		$query = $this->select('id');
		$query->andWhere($query->expr()->gt('id', $query->createNamedParameter($id, IQueryBuilder::PARAM_INT)))->setMaxResults(1);
		$result = $query->executeQuery();
		$found = $result->fetch() !== false;
		$result->closeCursor();
		return $found;
	}

	/** @return list<array{id: int, action: string, userId: string, time: int, releaseId: ?int}> neueste zuerst */
	public function history(): array {
		$query = $this->db->getQueryBuilder();
		$query->select('id', 'action', 'user_id', 'finished_at', 'release_id')->from(self::TABLE)
			->where($query->expr()->isNotNull('finished_at'))
			->orderBy('id', 'DESC')->setMaxResults(2 * self::KEEP);
		$result = $query->executeQuery();
		$history = [];
		while (is_array($row = $result->fetch())) {
			$history[] = [
				'id' => (int)$row['id'],
				'action' => (string)$row['action'],
				'userId' => (string)$row['user_id'],
				'time' => (int)$row['finished_at'],
				'releaseId' => $row['release_id'] === null ? null : (int)$row['release_id'],
			];
		}
		$result->closeCursor();
		return $history;
	}

	private function select(string ...$columns): IQueryBuilder {
		$query = $this->db->getQueryBuilder();
		$query->select(...$columns)->from(self::TABLE)
			->where($query->expr()->eq('action', $query->createNamedParameter(self::PUBLISH)));
		return $query;
	}

	private function one(IQueryBuilder $query): ?Release {
		$result = $query->executeQuery();
		$row = $result->fetch();
		$result->closeCursor();
		if (!is_array($row)) {
			return null;
		}
		return new Release(
			(int)$row['id'],
			json_decode((string)$row['content'], true, 512, JSON_THROW_ON_ERROR),
			(string)$row['user_id'],
			$row['finished_at'] === null ? null : (int)$row['finished_at'],
		);
	}

	private function insert(string $action, string $content, string $userId, ?int $finishedAt, ?int $releaseId): int {
		$query = $this->db->getQueryBuilder();
		$query->insert(self::TABLE)->values([
			'action' => $query->createNamedParameter($action),
			'content' => $query->createNamedParameter($content),
			'user_id' => $query->createNamedParameter($userId),
			'finished_at' => $query->createNamedParameter($finishedAt, $finishedAt === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_INT),
			'release_id' => $query->createNamedParameter($releaseId, $releaseId === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_INT),
		]);
		$query->executeStatement();
		return $query->getLastInsertId();
	}

	/** Hebt die letzten Veröffentlichungen auf, ältere Einträge entfallen. */
	private function prune(): void {
		$query = $this->select('id');
		$query->andWhere($query->expr()->isNotNull('finished_at'))->orderBy('id', 'DESC')->setFirstResult(self::KEEP - 1)->setMaxResults(1);
		$result = $query->executeQuery();
		$row = $result->fetch();
		$result->closeCursor();
		if (is_array($row)) {
			$delete = $this->db->getQueryBuilder();
			$delete->delete(self::TABLE)->where($delete->expr()->lt('id', $delete->createNamedParameter((int)$row['id'], IQueryBuilder::PARAM_INT)));
			$delete->executeStatement();
		}
	}
}
