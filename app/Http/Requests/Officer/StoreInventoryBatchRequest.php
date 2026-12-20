<?php

namespace App\Http\Requests\Officer;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('officer') ?? false;
    }

    public function rules(): array
    {
        return [
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'supplier' => ['required', 'string', 'max:255'],
            'batch_no' => [
                'required',
                'string',
                'max:255',
                Rule::unique('material_batches', 'batch_no')
                    ->where(fn (Builder $query) => $query->where('material_id', $this->input('material_id'))),
            ],
            'expiry_date' => ['required', 'date', 'after_or_equal:today'],
            'qty' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999999.999'],
        ];
    }

    public function messages(): array
    {
        return [
            'batch_no.unique' => 'Mã lô này đã tồn tại cho vật tư được chọn.',
            'expiry_date.after_or_equal' => 'Hạn sử dụng phải từ hôm nay trở đi.',
            'qty.decimal' => 'Số lượng chỉ được có tối đa 3 chữ số thập phân.',
            'qty.gt' => 'Số lượng nhập phải lớn hơn 0.',
        ];
    }
}
