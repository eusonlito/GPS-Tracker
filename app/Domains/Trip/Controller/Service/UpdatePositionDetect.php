<?php declare(strict_types=1);

namespace App\Domains\Trip\Controller\Service;

use App\Domains\Position\Model\Position as PositionModel;
use App\Domains\Trip\Validate\UpdatePositionDetect as UpdatePositionDetectValidate;

class UpdatePositionDetect extends UpdatePosition
{
    public function data(array $detected = []): array
    {
        return parent::data() + [
            'max_speed' => $this->maxSpeed(),
            'max_distance' => $this->maxDistance(),
            'candidates' => $this->candidates($detected),
        ];
    }

    public function detectData(): array
    {
        return [
            'max_speed' => $this->maxSpeed(),
            'max_distance' => $this->maxDistance(),
        ];
    }

    protected function maxSpeed(): float
    {
        return $this->positiveFloat('max_speed', UpdatePositionDetectValidate::MAX_SPEED);
    }

    protected function maxDistance(): float
    {
        return $this->positiveFloat('max_distance', UpdatePositionDetectValidate::MAX_DISTANCE);
    }

    protected function positiveFloat(string $key, float $default): float
    {
        $value = $this->requestFloat($key, $default);

        return (is_finite($value) && ($value > 0)) ? $value : $default;
    }

    protected function candidates(array $detected): array
    {
        $positions = $this->positions()->keyBy('id');
        $list = [];

        foreach ($detected as $candidate) {
            if (empty($position = $positions->get($candidate['id']))) {
                continue;
            }

            $list[] = $this->candidateItem($position, $candidate);
        }

        return $list;
    }

    protected function candidateItem(PositionModel $position, array $candidate): array
    {
        return [
            'position' => $position,
            'evidence' => __('trip-update-position-detect.evidence', [
                'outbound' => helper()->unitDistanceHuman($candidate['distance']),
                'seconds' => $candidate['seconds'],
                'speed' => helper()->unitSpeedHuman($candidate['speed']),
                'direct' => helper()->unitDistanceHuman($candidate['return_distance']),
            ]),
        ];
    }
}
