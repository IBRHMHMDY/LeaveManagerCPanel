<?php

// app/Http/Requests/Api/V1/InitConfigRequest.php
declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Enums\OsType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InitConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // The published app sends "platform"; the panel expects os_type.
        if (! $this->filled('os_type') && $this->filled('platform')) {
            $this->merge(['os_type' => $this->input('platform')]);
        }
    }

    public function rules(): array
    {
        return [
            'os_type' => ['required', 'string', Rule::enum(OsType::class)],
            // the app sends its version and device id with the request
            'app_version' => ['nullable', 'string', 'max:20'],
            'device_id' => ['nullable', 'string', 'max:255'],
        ];
    }
}
