<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdjustInventoryQuantityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:increase,decrease'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.9999', 'decimal:0,4'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
