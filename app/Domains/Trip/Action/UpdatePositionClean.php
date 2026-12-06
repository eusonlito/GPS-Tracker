<?php declare(strict_types=1);

namespace App\Domains\Trip\Action;

use Illuminate\Support\LazyCollection;
use App\Domains\AlarmNotification\Model\AlarmNotification as AlarmNotificationModel;
use App\Domains\Refuel\Model\Refuel as RefuelModel;
use App\Domains\Trip\Model\Trip as Model;

class UpdatePositionClean extends ActionAbstract
{
    protected array $report = [];

    public function handle(): array
    {
        $this->check();
        $this->iterate();

        return $this->report;
    }

    protected function check(): void
    {
        $this->checkScope();
    }

    protected function checkScope(): void
    {
        if ($this->deleteWithoutScope()) {
            $this->exceptionValidator(__('trip-update-position.error.clean-scope'));
        }
    }

    protected function deleteWithoutScope(): bool
    {
        return $this->data['delete'] && empty($this->data['id']) && empty($this->data['device_id']);
    }

    protected function iterate(): void
    {
        foreach ($this->trips() as $trip) {
            $this->process($trip);
        }
    }

    protected function trips(): LazyCollection
    {
        return Model::query()
            ->whenId($this->data['id'])
            ->whenDeviceId($this->data['device_id'])
            ->whenPositionDateUtcAtBetween($this->data['start_at'], $this->data['end_at'])
            ->lazyById();
    }

    protected function process(Model $trip): void
    {
        $candidates = $this->detect($trip);

        if (empty($candidates)) {
            return;
        }

        $position_ids = array_column($candidates, 'id');
        $entry = $this->reportData($trip, $candidates, $position_ids);

        if ($this->data['delete']) {
            $this->delete($trip, $position_ids);
            $entry['deleted'] = count($position_ids);
        }

        $this->report[] = $entry;
    }

    protected function detect(Model $trip): array
    {
        return $this->factory(row: $trip)
            ->action($this->detectData())
            ->updatePositionDetect();
    }

    protected function detectData(): array
    {
        return [
            'start_at' => $this->data['start_at'],
            'end_at' => $this->data['end_at'],
            'max_speed' => $this->data['max_speed'],
            'max_distance' => $this->data['max_distance'],
        ];
    }

    protected function delete(Model $trip, array $position_ids): void
    {
        $this->factory(row: $trip)
            ->action(['position_ids' => $position_ids])
            ->updatePositionDelete();
    }

    protected function reportData(Model $trip, array $candidates, array $position_ids): array
    {
        return [
            'trip_id' => $trip->id,
            'candidates' => $candidates,
            'refuels' => $this->refuelsCount($position_ids),
            'notifications' => $this->notificationsCount($position_ids),
            'deleted' => 0,
        ];
    }

    protected function refuelsCount(array $position_ids): int
    {
        return RefuelModel::query()
            ->byPositionIds($position_ids)
            ->count();
    }

    protected function notificationsCount(array $position_ids): int
    {
        return AlarmNotificationModel::query()
            ->byPositionIds($position_ids)
            ->count();
    }
}
