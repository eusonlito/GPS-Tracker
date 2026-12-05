<?php declare(strict_types=1);

namespace App\Domains\Trip\Model\Traits;

use Illuminate\Database\Query\Builder;
use App\Domains\Position\Model\Position as PositionModel;

trait Statement
{
    /**
     * @param array $exclude = []
     *
     * @return \Illuminate\Database\Query\Builder
     */
    protected function positionSummary(array $exclude = []): Builder
    {
        $segments = static::db()->table(PositionModel::TABLE)
            ->where('trip_id', $this->id)
            ->whereIntegerNotInRaw('id', $exclude)
            ->selectRaw('date_utc_at, ST_Distance(LAG(point) OVER (ORDER BY date_utc_at, id), point) AS distance');

        return static::db()->query()->fromSub($segments, 'segments')
            ->selectRaw('ROUND(COALESCE(SUM(distance), 0)) AS distance')
            ->selectRaw('COALESCE(TIMESTAMPDIFF(SECOND, MIN(date_utc_at), MAX(date_utc_at)), 0) AS time');
    }

    /**
     * @param array $exclude = []
     *
     * @return int
     */
    public function positionDistance(array $exclude = []): int
    {
        return (int)$this->positionSummary($exclude)->value('distance');
    }

    /**
     * @return void
     */
    public function updateDistanceTime(): void
    {
        static::db()->table(static::TABLE)
            ->crossJoinSub($this->positionSummary(), 'summary')
            ->where('id', $this->id)
            ->update([
                'trip.distance' => static::db()->raw('summary.distance'),
                'trip.time' => static::db()->raw('summary.time'),
            ]);
    }
}
