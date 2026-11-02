<?php

namespace App\Http\Requests;

use App\Models\FoodItem;
use App\Models\Unit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'servings' => ['required', 'integer', 'min:1', 'max:100'],
            'preparation_time' => ['required', 'integer', 'min:0', 'max:1440'],
            'cooking_time' => ['required', 'integer', 'min:0', 'max:1440'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'instructions' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:1000'],

            'ingredients' => ['required', 'array', 'min:1'],
            'ingredients.*.food_item_id' => ['required', 'integer', 'exists:food_items,id'],
            'ingredients.*.quantity' => ['required', 'numeric', 'gt:0'],
            'ingredients.*.unit_id' => ['required', 'integer', 'exists:units,id'],
            'ingredients.*.is_optional' => ['nullable', 'boolean'],
            'ingredients.*.notes' => ['nullable', 'string', 'max:255'],

            'steps' => ['nullable', 'array'],
            'steps.*.title' => ['nullable', 'string', 'max:255'],
            'steps.*.description' => ['nullable', 'string', 'max:2000'],
            'steps.*.duration_minutes' => ['nullable', 'integer', 'min:0'],
            'steps.*.temperature' => ['nullable', 'string', 'max:50'],
            'steps.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'ingredients.required' => 'At least one ingredient is required for the recipe.',
            'ingredients.min' => 'At least one ingredient is required for the recipe.',
            'ingredients.*.quantity.gt' => 'Ingredient quantity must be greater than zero.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $ingredients = $this->input('ingredients', []);
            foreach ($ingredients as $idx => $ing) {
                if (!empty($ing['food_item_id']) && !empty($ing['unit_id'])) {
                    $food = FoodItem::find($ing['food_item_id']);
                    $unit = Unit::find($ing['unit_id']);
                    if ($food && $unit && !$food->allowsUnit($unit)) {
                        $validator->errors()->add(
                            "ingredients.{$idx}.unit_id",
                            "The unit '{$unit->symbol}' is not valid for {$food->name}."
                        );
                    }
                }
            }
        });
    }
}
