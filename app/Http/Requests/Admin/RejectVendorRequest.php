<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RejectVendorRequest extends FormRequest
{
    // Errors go to their own bag so the page can show them above the list
    protected $errorBag = 'reject';

    public function authorize(): bool
    {
        return true; // the route is already limited to admins by role:admin
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:255'],
        ];
    }
}
