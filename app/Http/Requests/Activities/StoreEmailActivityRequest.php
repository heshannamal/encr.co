<?php

declare(strict_types=1);

namespace App\Http\Requests\Activities;

final class StoreEmailActivityRequest extends StoreActivityRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'activity_email_no' => 'nullable|integer|min:1|max:2147483647',
        ]);
    }
}
