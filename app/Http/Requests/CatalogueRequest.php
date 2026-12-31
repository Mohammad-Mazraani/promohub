<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'vendor' => ['nullable', 'string', 'max:255'],
            'min_discount' => ['nullable', 'integer', 'min:0', 'max:100'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => [
                'nullable',
                Rule::in(['discount', 'ending', 'price', 'newest']),
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->sometimes(
            'max_price',
            'gte:min_price',
            fn ($input) => $input->min_price !== null
                && $input->max_price !== null
        );
    }

    protected function getRedirectUrl(): string
    {
        return route('catalogue.index');
    }
}
