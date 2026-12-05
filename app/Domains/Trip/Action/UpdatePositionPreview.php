<?php declare(strict_types=1);

namespace App\Domains\Trip\Action;

use App\Domains\AlarmNotification\Model\AlarmNotification as AlarmNotificationModel;
use App\Domains\Refuel\Model\Refuel as RefuelModel;

class UpdatePositionPreview extends ActionAbstract
{
    /**
     * @return array
     */
    public function handle(): array
    {
        $ids = $this->data['position_ids'];
        sort($ids, SORT_NUMERIC);

        $positions = $this->row->positions()->selectRelated()->orderBy('id')->toBase()->get();

        if (array_diff($ids, $positions->pluck('id')->all())) {
            $this->exceptionValidator(__('trip-update-position.review-changed'));
        }

        $refuels = RefuelModel::query()->whereIntegerInRaw('position_id', $ids)->count();
        $notifications = AlarmNotificationModel::query()->whereIntegerInRaw('position_id', $ids)->count();
        $before = $this->row->positionDistance();
        $after = $this->row->positionDistance($ids);

        return [
            'before' => $before,
            'after' => $after,
            'refuels' => $refuels,
            'notifications' => $notifications,
            'review' => hash('sha256', serialize([$this->row->id, $ids, $positions->all(), $before, $after, $refuels, $notifications])),
        ];
    }
}
