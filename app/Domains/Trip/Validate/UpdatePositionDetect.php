<?php declare(strict_types=1);

namespace App\Domains\Trip\Validate;

use App\Domains\Core\Validate\ValidateAbstract;

class UpdatePositionDetect extends ValidateAbstract
{
    public const MAX_SPEED = 300;

    public const MAX_DISTANCE = 50;

    public function data(): array
    {
        $data = $this->data;

        $data['max_speed'] = $this->dataFloat($data['max_speed'] ?? self::MAX_SPEED);
        $data['max_distance'] = $this->dataFloat($data['max_distance'] ?? self::MAX_DISTANCE);
        $data['start_at'] = $this->dataDate($data['start_at'] ?? null, '00:00:00');
        $data['end_at'] = $this->dataDate($data['end_at'] ?? null, '23:59:59');

        return $data;
    }

    public function rules(): array
    {
        return [
            'start_at' => ['bail', 'nullable', 'date_format:Y-m-d H:i:s'],
            'end_at' => ['bail', 'nullable', 'date_format:Y-m-d H:i:s', 'after_or_equal:start_at'],
            'max_speed' => ['bail', 'required', 'numeric', 'min:0.001'],
            'max_distance' => ['bail', 'required', 'numeric', 'min:0.001'],
        ];
    }

    protected function dataFloat(mixed $value): mixed
    {
        if (is_numeric($value) === false) {
            return $value;
        }

        $float = floatval($value);

        return is_finite($float) ? $float : false;
    }

    protected function dataDate(mixed $value, string $time): mixed
    {
        if (is_string($value) && (strlen($value) === 10)) {
            return $value.' '.$time;
        }

        return $value;
    }
}
