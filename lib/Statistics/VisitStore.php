<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Statistics;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/** Aufrufe und Besucher je Tag. Gespeichert werden nur Summen, nichts zu einzelnen Personen. */
class VisitStore {
	private const TABLE = 'ewg_visits';

	public function __construct(
		private readonly IDBConnection $db,
	) {
	}

	/** Neuester gespeicherter Tag, leer ohne Daten */
	public function latestDay(): string {
		$query = $this->db->getQueryBuilder();
		$result = $query->select($query->func()->max('day'))->from(self::TABLE)->executeQuery();
		$day = $result->fetchOne();
		$result->closeCursor();
		return is_string($day) ? $day : '';
	}

	/** Zahlen eines Tages wachsen nur. Ein kleinerer Wert ist unvollständig und wird übergangen. */
	public function save(string $day, DayCount $count): void {
		$query = $this->db->getQueryBuilder();
		$query->select('views')->from(self::TABLE)->where($query->expr()->eq('day', $query->createNamedParameter($day)));
		$result = $query->executeQuery();
		$known = $result->fetchOne();
		$result->closeCursor();
		if ($known !== false && (int)$known >= $count->views) {
			return;
		}
		$query = $this->db->getQueryBuilder();
		$values = [
			'views' => $query->createNamedParameter($count->views, IQueryBuilder::PARAM_INT),
			'visitors' => $query->createNamedParameter($count->visitors, IQueryBuilder::PARAM_INT),
			'mobile' => $query->createNamedParameter($count->mobile, IQueryBuilder::PARAM_INT),
			'referrers' => $query->createNamedParameter(json_encode($count->referrers, JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT)),
		];
		if ($known === false) {
			$query->insert(self::TABLE)->values($values + ['day' => $query->createNamedParameter($day)]);
		} else {
			$query->update(self::TABLE)->where($query->expr()->eq('day', $query->createNamedParameter($day)));
			foreach ($values as $column => $value) {
				$query->set($column, $value);
			}
		}
		$query->executeStatement();
	}

	/** @return list<array{day: string, views: int, visitors: int, mobile: int, referrers: array<string, int>}> älteste zuerst */
	public function since(string $day): array {
		$query = $this->db->getQueryBuilder();
		$query->select('day', 'views', 'visitors', 'mobile', 'referrers')->from(self::TABLE)
			->where($query->expr()->gte('day', $query->createNamedParameter($day)))
			->orderBy('day');
		$result = $query->executeQuery();
		$days = [];
		while (is_array($row = $result->fetch())) {
			$days[] = [
				'day' => (string)$row['day'],
				'views' => (int)$row['views'],
				'visitors' => (int)$row['visitors'],
				'mobile' => (int)$row['mobile'],
				'referrers' => DayCount::referrers(json_decode((string)$row['referrers'], true)),
			];
		}
		$result->closeCursor();
		return $days;
	}
}
