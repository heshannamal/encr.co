<?php

declare(strict_types=1);

namespace App\Http\Requests\Activities;

use App\Services\Activities\ActivitySelection;
use Illuminate\Foundation\Http\FormRequest;
use InvalidArgumentException;

class ActivitySelectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage activities') ?? false;
    }

    public function selectionField(): string
    {
        return match ($this->route()->getActionMethod()) {
            'markAsDone' => 'mark_as_done_activites',
            'mark_as_delete' => 'mark_to_delete_activites',
            'markAsTodo' => 'mark_as_todo_activites',
            'bulk_options' => 'mark_to_bulk_options_activites',
        };
    }

    public function rules(): array
    {
        return [
            $this->selectionField() => [
                'required',
                'array',
                function ($attribute, $value, $fail): void {
                    try {
                        ActivitySelection::normalize($value);
                    } catch (InvalidArgumentException $exception) {
                        $fail($exception->getMessage());
                    }
                },
            ],
        ];
    }

    public function activityIds(): array
    {
        return ActivitySelection::normalize($this->validated($this->selectionField()));
    }
}
