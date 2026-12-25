<?php

namespace App\Http\Requests\Team;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTeamRequest extends FormRequest
{
     public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('tag'))) {
            $this->merge(['tag' => strtoupper(trim($this->input('tag')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:teams,name'],
            'tag' => ['required', 'string', 'min:2', 'max:5', 'unique:teams,short_name'],
            'logo' => ['nullable', 'string', 'url', 'max:255'],
        ];
    }
}
