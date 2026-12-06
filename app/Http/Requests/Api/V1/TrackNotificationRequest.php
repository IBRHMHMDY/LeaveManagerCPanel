<?php

// app/Http/Requests/Api/V1/TrackNotificationRequest.php
declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrackNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('event')) {
            $this->merge(['event' => strtoupper((string) $this->input('event'))]);
        }
    }

    public function rules(): array
    {
        return [
            'notification_id' => ['required', 'integer', 'exists:app_notifications,id'],
            'device_id' => ['required', 'string', 'max:255'],
            'event' => ['required', Rule::in(['OPENED', 'DELIVERED'])],
        ];
    }
}
