<?php declare(strict_types=1);

namespace App\Domains\Trip\Action;

use App\Domains\Trip\Model\Trip as Model;

class UpdatePositionDelete extends ActionAbstract
{
    /**
     * @return \App\Domains\Trip\Model\Trip
     */
    public function handle(): Model
    {
        $this->row = Model::query()->byId($this->row->id)->lockForUpdate()->firstOrFail();
        $ids = $this->data['position_ids'];
        $positions = $this->row->positions()->byIds($ids)->lockForUpdate()->pluck('id');

        if (count($ids) !== $positions->count()) {
            $this->exceptionValidator(__('trip-update-position.review-changed'));
        }

        if ($this->data['review'] !== null) {
            $preview = $this->factory()->action($this->data)->updatePositionPreview();

            if (!hash_equals($preview['review'], $this->data['review'])) {
                $this->exceptionValidator(__('trip-update-position.review-changed'));
            }
        }

        $this->delete();
        $this->save();

        return $this->row;
    }

    /**
     * @return void
     */
    protected function delete(): void
    {
        $this->row->positions()->byIds($this->data['position_ids'])->delete();
    }

    /**
     * @return void
     */
    protected function save(): void
    {
        $this->factory()->action()->updateNameDistanceTime();
    }
}
