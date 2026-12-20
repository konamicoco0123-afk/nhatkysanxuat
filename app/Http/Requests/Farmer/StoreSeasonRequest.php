<?php

namespace App\Http\Requests\Farmer;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSeasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('farmer') ?? false;
    }

    public function rules(): array
    {
        return [
            'plot_id' => [
                'required',
                'integer',
                Rule::exists('plots', 'id')->where(fn (Builder $query) => $query->where('farm_id', $this->user()->farm_id)),
            ],
            'crop_id' => ['required', 'integer', 'exists:crops,id'],
            'started_at' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'plot_id.exists' => 'Thửa đất được chọn không thuộc nông hộ của bạn.',
        ];
    }
}
