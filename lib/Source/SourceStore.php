<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/** Zwischenspeicher: letzter erfolgreicher Stand je Quelle. Ein Fehler überschreibt ihn nie. */
class SourceStore {
	private const TABLE = 'ewg_source';

	public function __construct(
		private readonly IDBConnection $db,
		private readonly ITimeFactory $time,
	) {
	}

	public function load(string $name): SourceState {
		$query = $this->db->getQueryBuilder();
		$query->select('data', 'succeeded_at', 'checked_at', 'error', 'failures', 'notified')->from(self::TABLE)
			->where($query->expr()->eq('name', $query->createNamedParameter($name)));
		$result = $query->executeQuery();
		$row = $result->fetch();
		$result->closeCursor();
		if (!is_array($row)) {
			return new SourceState();
		}
		return new SourceState(
			json_decode((string)($row['data'] ?? '[]'), true, 512, JSON_THROW_ON_ERROR),
			$row['succeeded_at'] === null ? null : (int)$row['succeeded_at'],
			(int)$row['checked_at'],
			(string)$row['error'],
			(int)$row['failures'],
			(int)$row['notified'] === 1,
		);
	}

	/**
	 * @param array<array-key, mixed> $data
	 * @param bool $complete false hält nur einen Zwischenstand fest
	 */
	public function succeed(string $name, array $data = [], bool $complete = true): void {
		$now = $this->time->getTime(); // derselbe Wert: Daran erkennt der nächste Lauf, dass nichts offen ist
		$values = ['data' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'error' => '', 'failures' => 0];
		$this->write($name, $values + ($complete ? ['succeeded_at' => $now, 'checked_at' => $now] : []));
	}

	/** @param bool $count nur automatische Läufe zählen für die Störungsmail */
	public function fail(string $name, string $message, bool $count = true): void {
		$this->write($name, ['error' => mb_substr($message, 0, 500)] + ($count ? ['failures' => $this->load($name)->failures + 1] : []));
	}

	public function setNotified(string $name, bool $notified): void {
		$query = $this->db->getQueryBuilder();
		$query->update(self::TABLE)->set('notified', $query->createNamedParameter((int)$notified, IQueryBuilder::PARAM_INT))
			->where($query->expr()->eq('name', $query->createNamedParameter($name)))->executeStatement();
	}

	/** Nach einer Änderung der Einstellungen gilt der alte Stand nicht mehr. */
	public function reset(string $name): void {
		$query = $this->db->getQueryBuilder();
		$query->delete(self::TABLE)->where($query->expr()->eq('name', $query->createNamedParameter($name)))->executeStatement();
	}

	/** @param array<string, int|string> $values */
	private function write(string $name, array $values): void {
		$values += ['checked_at' => $this->time->getTime()];
		$type = static fn (int|string $value): int|string => is_int($value) ? IQueryBuilder::PARAM_INT : IQueryBuilder::PARAM_STR;
		$query = $this->db->getQueryBuilder();
		$query->update(self::TABLE)->where($query->expr()->eq('name', $query->createNamedParameter($name)));
		foreach ($values as $column => $value) {
			$query->set($column, $query->createNamedParameter($value, $type($value)));
		}
		if ($query->executeStatement() > 0) {
			return;
		}
		$query = $this->db->getQueryBuilder();
		$query->insert(self::TABLE)->setValue('name', $query->createNamedParameter($name));
		foreach ($values as $column => $value) {
			$query->setValue($column, $query->createNamedParameter($value, $type($value)));
		}
		$query->executeStatement();
	}
}
