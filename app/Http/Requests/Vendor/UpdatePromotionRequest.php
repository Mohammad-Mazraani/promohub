<?php

namespace App\Http\Requests\Vendor;

use App\Enums\PromotionStatus;
use App\Models\Promotion;
use Illuminate\Validation\Rule;

class UpdatePromotionRequest extends StorePromotionRequest
{
    public function authorize(): bool
    {
        $promotion = $this->route('promotion');

        return parent::authorize()
            && $promotion instanceof Promotion
            && (int) $promotion->vendor_id === (int) $this->user()->vendor->id
            && $promotion->status !== PromotionStatus::Blocked;
    }

    public function rules(): array
    {
        $rules = parent::rules();

        $rules['status'] = [
            'required',
            Rule::in([
                PromotionStatus::Draft->value,
                PromotionStatus::Active->value,
                PromotionStatus::Inactive->value,
            ]),
        ];

        return $rules;
    }
}
