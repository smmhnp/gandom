<?php

namespace App\Http\Requests;

use App\Models\FoodItem;
use App\Models\Unit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantity' => ['required', 'numeric', 'gte:0', 'max:99999999.9999', 'decimal:0,4'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'minimum_quantity' => ['nullable', 'numeric', 'gte:0', 'max:99999999.9999', 'decimal:0,4'],
            'expiration_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $inventoryItem = $this->route('inventory') ?? $this->route('item');
            $unitId = $this->input('unit_id');

            if ($inventoryItem && $unitId) {
                $food = $inventoryItem->foodItem;
                $unit = Unit::find($unitId);

                if ($food && $unit && !$food->allowsUnit($unit)) {
                    $validator->errors()->add('unit_id', "The unit '{$unit->symbol}' is not permitted for {$food->name}.");
                }
            }
        });
    }
}
