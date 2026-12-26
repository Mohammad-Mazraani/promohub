<?php

namespace App\Http\Requests\Vendor;

use App\Enums\PromotionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->vendor?->isApproved() === true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],

            'description' => ['required', 'string', 'max:10000'],

            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('is_active', true),
            ],

            'original_price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                'max:99999999.99',
            ],

            'discount_percent' => [
                'required', 'integer', 'between:1,99',
            ],

            'stock_quantity' => [
                'required', 'integer', 'min:0', 'max:4294967295',
            ],

            'start_date' => ['required', 'date_format:Y-m-d'],

            'end_date' => [
                'required', 'date_format:Y-m-d', 'after:start_date',
            ],

            'image' => [
                'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048',
            ],

            'status' => [
                'required',
                Rule::in([
                    PromotionStatus::Draft->value,
                    PromotionStatus::Active->value,
                ]),
            ],
        ];
    }
}
