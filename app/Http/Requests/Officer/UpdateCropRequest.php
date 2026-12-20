<?php

namespace App\Http\Requests\Officer;

use App\Models\Crop;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCropRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('officer') ?? false;
    }

    public function rules(): array
    {
        /** @var Crop $crop */
        $crop = $this->route('crop');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('crops', 'name')->ignore($crop)],
        ];
    }
}
