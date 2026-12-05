<?php declare(strict_types=1);

namespace App\Domains\Trip\Validate;

use App\Domains\Core\Validate\ValidateAbstract;

class UpdatePositionDetect extends ValidateAbstract
{
    /**
     * @var int
     */
    public const MAX_SPEED = 300;

    /**
     * @var int
     */
    public const MAX_DISTANCE = 50;

    /**
     * @return array
     */
    public function data(): array
    {
        $data = $this->data;

        foreach (['max_speed' => self::MAX_SPEED, 'max_distance' => self::MAX_DISTANCE] as $key => $default) {
            $value = $data[$key] ?? $default;
            $data[$key] = is_numeric($value) ? (float)$value : $value;
        }

        foreach (['start_at' => '00:00:00', 'end_at' => '23:59:59'] as $key => $time) {
            if (is_string($data[$key] ?? null) && (strlen($data[$key]) === 10)) {
                $data[$key] .= ' '.$time;
            }
        }

        return $data;
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            'start_at' => ['bail', 'nullable', 'date_format:Y-m-d H:i:s'],
            'end_at' => ['bail', 'nullable', 'date_format:Y-m-d H:i:s', 'after_or_equal:start_at'],
            'max_speed' => ['bail', 'required', 'numeric', 'gt:0'],
            'max_distance' => ['bail', 'required', 'numeric', 'gt:0'],
        ];
    }
}
