<?php

namespace App\Http\Requests\Farmer;

use App\Models\DiaryEvent;
use App\Models\Material;
use App\Models\Season;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class DiaryEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User || ! $user->hasRole('farmer')) {
            return false;
        }

        $season = $this->route('season');

        abort_unless(
            $season instanceof Season && Season::visibleTo($user)->whereKey($season->id)->exists(),
            404,
        );

        $event = $this->route('event');

        abort_if($event instanceof DiaryEvent && $event->season_id !== $season->id, 404);

        return true;
    }

    public function rules(): array
    {
        $materialType = $this->input('type') === 'fertilizing' ? 'fertilizer' : 'pesticide';
        $season = $this->route('season');
        $eventAtRules = ['required', 'date', 'before_or_equal:now'];

        if ($season instanceof Season) {
            $eventAtRules[] = 'after_or_equal:'.$season->started_at->copy()->startOfDay()->format('Y-m-d H:i:s');
        }

        return [
            'type' => ['required', 'in:sowing,fertilizing,spraying,other'],
            'event_at' => $eventAtRules,
            'material_batch_id' => [
                'nullable',
                'required_if:type,fertilizing,spraying',
                'prohibited_unless:type,fertilizing,spraying',
                'integer',
                Rule::exists('material_batches', 'id')->where(
                    fn (Builder $query) => $query->whereIn(
                        'material_id',
                        Material::query()->select('id')->where('type', $materialType),
                    ),
                ),
            ],
            'quantity' => [
                'nullable',
                'required_if:type,fertilizing,spraying',
                'prohibited_unless:type,fertilizing,spraying',
                'numeric',
                'decimal:0,3',
                'gt:0',
                'max:999999999.999',
            ],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Vui lòng chọn loại hoạt động.',
            'type.in' => 'Loại hoạt động không hợp lệ.',
            'material_batch_id.required_if' => 'Vui lòng chọn lô vật tư cho hoạt động này.',
            'material_batch_id.prohibited_unless' => 'Hoạt động này không được sử dụng vật tư.',
            'material_batch_id.exists' => 'Lô vật tư không tồn tại hoặc không đúng loại hoạt động.',
            'quantity.required_if' => 'Vui lòng nhập liều lượng sử dụng.',
            'quantity.prohibited_unless' => 'Hoạt động này không được nhập liều lượng vật tư.',
            'quantity.decimal' => 'Liều lượng chỉ được có tối đa 3 chữ số thập phân.',
            'quantity.gt' => 'Liều lượng phải lớn hơn 0.',
            'event_at.before_or_equal' => 'Thời điểm nhật ký không được ở tương lai.',
            'event_at.after_or_equal' => 'Thời điểm nhật ký không được trước ngày bắt đầu mùa vụ.',
        ];
    }
}
