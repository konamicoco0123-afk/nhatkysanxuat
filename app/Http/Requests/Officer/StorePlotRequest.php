<?php

namespace App\Http\Requests\Officer;

use App\Models\Plot;
use Illuminate\Foundation\Http\FormRequest;

class StorePlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Plot::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'farm_id' => ['required', 'integer', 'exists:farms,id'],
            'name' => ['required', 'string', 'max:255'],
            'area_m2' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'location' => ['nullable', 'string', 'max:255'],
        ];
    }
}
