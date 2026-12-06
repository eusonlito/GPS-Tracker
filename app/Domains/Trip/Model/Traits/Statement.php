<?php declare(strict_types=1);

namespace App\Domains\Trip\Model\Traits;

use Illuminate\Database\Query\Builder;
use App\Domains\Position\Model\Position as PositionModel;

trait Statement
{
    public function updateDistanceTime(): void
    {
        static::db()->table(static::TABLE)
            ->crossJoinSub($this->updateDistanceTimeSummary(), 'summary')
            ->where(static::TABLE.'.id', $this->id)
            ->update([
                static::TABLE.'.distance' => static::db()->raw('summary.distance'),
                static::TABLE.'.time' => static::db()->raw('summary.time'),
            ]);
    }

    protected function updateDistanceTimeSummary(): Builder
    {
        return static::db()->query()
            ->fromSub($this->updateDistanceTimeSegments(), 'segments')
            ->selectRaw('ROUND(COALESCE(SUM(distance), 0)) AS distance')
            ->selectRaw('COALESCE(TIMESTAMPDIFF(SECOND, MIN(date_utc_at), MAX(date_utc_at)), 0) AS time');
    }

    protected function updateDistanceTimeSegments(): Builder
    {
        return static::db()->table(PositionModel::TABLE)
            ->where('trip_id', $this->id)
            ->selectRaw('date_utc_at, ST_Distance(LAG(point) OVER (ORDER BY date_utc_at, id), point) AS distance');
    }
}
