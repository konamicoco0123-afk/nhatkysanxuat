<?php

namespace App\Http\Requests\Officer;

use App\Models\Plot;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('plot')) ?? false;
    }

    public function rules(): array
    {
        return [
            'farm_id' => [
                'required',
                'integer',
                'exists:farms,id',
                Rule::prohibitedIf(function (): bool {
                    $plot = $this->route('plot');

                    return $plot instanceof Plot
                        && (int) $this->input('farm_id') !== (int) $plot->farm_id
                        && $plot->seasons()->exists();
                }),
            ],
            'name' => ['required', 'string', 'max:255'],
            'area_m2' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'location' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'farm_id.prohibited' => 'Không thể chuyển thửa đất sang nông hộ khác khi đã có mùa vụ.',
        ];
    }
}
