<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Content;

use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\Exception;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/** Der eine Entwurf der Webseite. Jede Änderung erhöht seine Revision. */
class DraftStore {
	private const TABLE = 'ewg_draft';
	private const NAME = 'entwurf';

	public function __construct(
		private readonly IDBConnection $db,
		private readonly ITimeFactory $time,
	) {
	}

	public function load(): Draft {
		$query = $this->db->getQueryBuilder();
		$query->select('content', 'revision', 'user_id')->from(self::TABLE)
			->where($query->expr()->eq('name', $query->createNamedParameter(self::NAME)));
		$result = $query->executeQuery();
		$row = $result->fetch();
		$result->closeCursor();
		if (!is_array($row)) {
			return new Draft(ContentSchema::normalize([]));
		}
		$content = json_decode((string)$row['content'], true, 512, JSON_THROW_ON_ERROR);
		return new Draft(ContentSchema::normalize($content), (int)$row['revision'], (string)$row['user_id']);
	}

	/**
	 * Speichert nur, wenn seit $revision niemand anderes gespeichert hat.
	 *
	 * @param array<array-key, mixed> $content
	 * @throws DraftConflictException
	 * @throws InvalidContentException
	 */
	public function save(array $content, int $revision, string $userId): Draft {
		$draft = new Draft(ContentSchema::normalize($content), $revision + 1, $userId);
		$json = json_encode($draft->content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
		$query = $this->db->getQueryBuilder();
		$values = [
			'content' => $query->createNamedParameter($json),
			'revision' => $query->createNamedParameter($draft->revision, IQueryBuilder::PARAM_INT),
			'user_id' => $query->createNamedParameter($userId),
			'updated_at' => $query->createNamedParameter($this->time->getTime(), IQueryBuilder::PARAM_INT),
		];
		if ($revision === 0) {
			$values['name'] = $query->createNamedParameter(self::NAME);
			try {
				$query->insert(self::TABLE)->values($values)->executeStatement();
			} catch (Exception $e) {
				throw $e->getReason() === Exception::REASON_UNIQUE_CONSTRAINT_VIOLATION ? new DraftConflictException() : $e;
			}
			return $draft;
		}
		$query->update(self::TABLE);
		foreach ($values as $column => $value) {
			$query->set($column, $value);
		}
		// Vergleich und Änderung in einem Befehl, damit nichts dazwischenkommt
		$query->where($query->expr()->eq('name', $query->createNamedParameter(self::NAME)))
			->andWhere($query->expr()->eq('revision', $query->createNamedParameter($revision, IQueryBuilder::PARAM_INT)));
		if ($query->executeStatement() !== 1) {
			throw new DraftConflictException();
		}
		return $draft;
	}
}
