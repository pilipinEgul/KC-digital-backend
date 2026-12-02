<?php

declare(strict_types=1);

namespace App\Modules\Brand\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route is already protected by auth + policy; allow validated users through.
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'website' => ['nullable', 'url', 'max:255'],
            'industry' => ['nullable', 'string', 'max:80'],
            'status' => ['sometimes', 'in:pending,active,suspended'],
        ];
    }
}
