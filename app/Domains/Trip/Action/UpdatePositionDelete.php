<?php declare(strict_types=1);

namespace App\Domains\Trip\Action;

use App\Domains\Position\Model\Position as PositionModel;
use App\Domains\Trip\Model\Trip as Model;

class UpdatePositionDelete extends ActionAbstract
{
    public function handle(): Model
    {
        $this->check();
        $this->delete();
        $this->save();

        return $this->row;
    }

    protected function check(): void
    {
        $this->checkPositions();
    }

    protected function checkPositions(): void
    {
        if ($this->positionsCount() !== count($this->data['position_ids'])) {
            $this->exceptionValidator(__('trip-update-position.error.positions'));
        }
    }

    protected function positionsCount(): int
    {
        return PositionModel::query()
            ->byTripId($this->row->id)
            ->byIds($this->data['position_ids'])
            ->count();
    }

    protected function delete(): void
    {
        PositionModel::query()
            ->byTripId($this->row->id)
            ->byIds($this->data['position_ids'])
            ->delete();
    }

    protected function save(): void
    {
        $this->factory()->action()->updateNameDistanceTime();
    }
}
