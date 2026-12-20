<?php

namespace App\Http\Requests\Farmer;

use App\Models\HarvestLot;
use App\Models\Season;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreHarvestLotRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $season = $this->route('season');

        if (! $user instanceof User || ! $user->hasRole('farmer')) {
            return false;
        }

        abort_unless(
            $season instanceof Season && Season::visibleTo($user)->whereKey($season->id)->exists(),
            404,
        );

        return $user->can('create', [HarvestLot::class, $season]);
    }

    public function rules(): array
    {
        return [
            'harvested_at' => ['required', 'date', 'before_or_equal:now'],
            'quantity_kg' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999999.999'],
        ];
    }

    public function messages(): array
    {
        return [
            'harvested_at.before_or_equal' => 'Ngày thu hoạch không được ở tương lai.',
            'quantity_kg.gt' => 'Sản lượng phải lớn hơn 0 kg.',
            'quantity_kg.decimal' => 'Sản lượng chỉ được có tối đa 3 chữ số thập phân.',
        ];
    }
}
