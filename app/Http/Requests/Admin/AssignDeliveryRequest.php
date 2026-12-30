<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route is already limited to admins by role:admin
    }

    public function rules(): array
    {
        return [
            // Only active delivery managers can receive a delivery
            'delivery_manager_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', UserRole::Delivery->value)
                    ->where('status', UserStatus::Active->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'delivery_manager_id.required' => __('Choose a delivery manager first.'),
            'delivery_manager_id.integer' => __('Choose an active delivery manager from the list.'),
            'delivery_manager_id.exists' => __('Choose an active delivery manager from the list.'),
        ];
    }
}
