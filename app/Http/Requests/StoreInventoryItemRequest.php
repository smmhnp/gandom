<?php

namespace App\Http\Requests;

use App\Models\FoodItem;
use App\Models\Unit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:food_categories,id'],
            'food_item_id' => ['required', 'integer', 'exists:food_items,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:99999999.9999', 'decimal:0,4'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'minimum_quantity' => ['nullable', 'numeric', 'gte:0', 'max:99999999.9999', 'decimal:0,4'],
            'expiration_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $foodItemId = $this->input('food_item_id');
            $unitId = $this->input('unit_id');

            if (is_numeric($foodItemId) && $unitId) {
                $food = FoodItem::find($foodItemId);
                $unit = Unit::find($unitId);

                if ($food && $unit && !$food->allowsUnit($unit)) {
                    $validator->errors()->add('unit_id', "واحد «{$unit->name}» برای {$food->name} مجاز نیست.");
                }
            }
        });
    }
}
