<?php declare(strict_types=1);

namespace App\Domains\Trip\Validate;

class UpdatePositionClean extends UpdatePositionDetect
{
    public function rules(): array
    {
        return parent::rules() + [
            'id' => ['bail', 'nullable', 'integer', 'min:1'],
            'device_id' => ['bail', 'nullable', 'integer', 'min:1'],
            'delete' => ['bail', 'boolean'],
        ];
    }
}
