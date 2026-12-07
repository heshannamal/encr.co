<?php

declare(strict_types=1);

namespace App\Http\Requests\Activities;

final class ActivityBulkUpdateRequest extends ActivitySelectionRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'bulk' => 'required|array',
            'bulk.subject.is_edit' => 'required|in:0,1',
            'bulk.subject.val' => 'nullable|string|max:255',
            'bulk.user.is_edit' => 'required|in:0,1',
            'bulk.user.val' => 'nullable|integer|min:1',
            'bulk.priority.is_edit' => 'required|in:0,1',
            'bulk.priority.val' => 'nullable|integer|between:0,3',
            'bulk.done.is_edit' => 'required|in:0,1',
            'bulk.done.val' => 'nullable|in:on,1',
            'bulk.start_date.is_edit' => 'required|in:0,1',
            'bulk.start_date.val' => 'nullable|string|max:32',
        ]);
    }
}
