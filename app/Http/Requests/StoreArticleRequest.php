<?php

namespace App\Http\Requests;

use App\Services\SeoPresetCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'target_keyword' => ['required', 'string', 'min:3', 'max:160'],
            'tone' => ['required', 'string', Rule::in(SeoPresetCatalog::tones())],
            'use_preset_fallback' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_keyword.required' => 'Please enter a target SEO keyword or topic.',
            'target_keyword.min' => 'Target keyword should be at least 3 characters.',
            'tone.in' => 'Please choose one of the supported editorial tones.',
        ];
    }
}
