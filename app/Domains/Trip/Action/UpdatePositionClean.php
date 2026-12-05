<?php declare(strict_types=1);

namespace App\Domains\Trip\Action;

use App\Domains\Trip\Model\Trip as Model;

class UpdatePositionClean extends ActionAbstract
{
    /**
     * @return int
     */
    public function handle(): int
    {
        $trip = Model::query()->byDeviceId($this->row->device_id)->lockForUpdate()->find($this->row->id);

        if (!$trip) {
            return 0;
        }

        $factory = $this->factory(row: $trip);
        $candidates = $factory->action($this->data)->updatePositionDetect();
        $ids = array_values(array_intersect($this->data['position_ids'], array_column($candidates, 'id')));

        if ($ids) {
            $factory->action(['position_ids' => $ids])->updatePositionDelete();
        }

        return count($ids);
    }
}
