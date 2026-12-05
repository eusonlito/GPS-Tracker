<?php declare(strict_types=1);

namespace App\Domains\Trip\Validate;

class UpdatePositionDelete extends UpdatePositionPreview
{
    /**
     * @return array
     */
    public function rules(): array
    {
        return parent::rules() + [
            'review' => ['nullable', 'string', 'size:64'],
        ];
    }
}
