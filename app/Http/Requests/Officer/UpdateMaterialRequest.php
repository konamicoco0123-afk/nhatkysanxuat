<?php

namespace App\Http\Requests\Officer;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('officer') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => [
                'required',
                Rule::in(['fertilizer', 'pesticide']),
                Rule::prohibitedIf(function (): bool {
                    $material = $this->route('material');

                    return $material instanceof Material
                        && $this->input('type') !== $material->type
                        && $material->batches()->exists();
                }),
            ],
            'active_ingredient' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:30'],
            'phi_days' => [
                Rule::requiredIf($this->input('type') === 'pesticide'),
                Rule::prohibitedIf($this->input('type') === 'fertilizer'),
                'nullable',
                'integer',
                'between:0,3650',
            ],
            'is_allowed' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phi_days.required' => 'Vui lòng nhập thời gian cách ly cho thuốc bảo vệ thực vật.',
            'phi_days.prohibited' => 'Phân bón không áp dụng thời gian cách ly.',
            'type.prohibited' => 'Không thể thay đổi loại vật tư khi đã có lô trong kho.',
        ];
    }
}
