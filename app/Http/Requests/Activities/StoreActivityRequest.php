<?php

declare(strict_types=1);

namespace App\Http\Requests\Activities;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage activities') ?? false;
    }

    public function rules(): array
    {
        return [
            'activity_subject' => 'required|string|max:255',
            'activity_note' => 'nullable|string',
            'activity_user_id' => 'nullable|integer|min:1',
            'activity_order_id' => 'nullable|integer|min:1',
            'activity_contact_id' => 'nullable|integer|min:1',
            'activity_organization_id' => 'nullable|integer|min:1',
            'priority' => 'nullable|integer|between:0,3',
            'start_date' => 'required|date_format:m/d/Y,m-d-Y,Y-m-d',
            'start_time' => 'nullable|date_format:g:i A,h:i A,G:i,H:i,H:i:s',
            'is_done' => 'nullable|in:on',
        ];
    }

    public function startDateTime(): string
    {
        $date = Carbon::parse(str_replace('-', '/', $this->validated('start_date')))->format('Y-m-d');
        $time = $this->validated('start_time');
        return $date.' '.($time ? Carbon::parse($time)->format('H:i:s') : '00:00:00');
    }
}
