<?php

namespace App\Http\Requests\Inspector;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSeasonInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'inspector';
    }

    public function rules(): array
    {
        return [
            'result' => ['required', 'string', Rule::in(['passed', 'needs_fix', 'failed'])],
            'inspected_at' => ['required', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:2000', 'required_if:result,needs_fix,failed'],
        ];
    }

    public function messages(): array
    {
        return [
            'result.required' => 'Vui lòng chọn kết quả kiểm định.',
            'result.in' => 'Kết quả kiểm định không hợp lệ.',
            'inspected_at.required' => 'Vui lòng nhập thời điểm kiểm định.',
            'inspected_at.date' => 'Thời điểm kiểm định không hợp lệ.',
            'inspected_at.before_or_equal' => 'Thời điểm kiểm định không được ở tương lai.',
            'notes.required_if' => 'Vui lòng ghi chú khi kết quả cần khắc phục hoặc không đạt.',
            'notes.max' => 'Ghi chú không được vượt quá 2.000 ký tự.',
        ];
    }
}
