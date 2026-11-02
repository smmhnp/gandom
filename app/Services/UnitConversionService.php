<?php

namespace App\Services;

use App\Exceptions\InvalidConversionException;
use App\Models\FoodItem;
use App\Models\FoodUnitConversion;
use App\Models\Unit;
use InvalidArgumentException;

class UnitConversionService
{
    /**
     * Convert an amount from one unit to another.
     *
     * @throws InvalidArgumentException
     */
    public function convert(float $amount, Unit $fromUnit, Unit $toUnit, ?FoodItem $foodItem = null): float
    {
        if (! is_finite($amount) || $amount < 0) {
            throw new InvalidConversionException('Conversion amount must be finite and non-negative.');
        }
        $this->assertValidUnitFactor($fromUnit);
        $this->assertValidUnitFactor($toUnit);

        if ((int) $fromUnit->id === (int) $toUnit->id || $fromUnit->symbol === $toUnit->symbol) {
            return $amount;
        }

        // 1. Same physical dimension (standard conversion via base unit)
        if ($fromUnit->type === $toUnit->type) {
            $converted = ($amount * (float) $fromUnit->base_conversion_factor) / (float) $toUnit->base_conversion_factor;
            if (! is_finite($converted)) {
                throw new InvalidConversionException('Conversion result is outside the supported numeric range.');
            }

            return $converted;
        }

        // 2. Cross-dimension conversion with explicit food item conversion
        if ($foodItem !== null) {
            $conversion = $this->findSpecificConversion($foodItem, $fromUnit, $toUnit);
            if ($conversion !== null) {
                $converted = $amount * $conversion;
                if (! is_finite($converted)) {
                    throw new InvalidConversionException('Conversion result is outside the supported numeric range.');
                }

                return $converted;
            }

            // Check if piece weight is defined for count <-> weight conversion
            if ($this->canConvertViaPieceWeight($foodItem, $fromUnit, $toUnit)) {
                return $this->convertViaPieceWeight($amount, $foodItem, $fromUnit, $toUnit);
            }
        }

        throw new InvalidConversionException(
            sprintf(
                'Cannot convert %s (%s) to %s (%s)%s.',
                $fromUnit->name,
                $fromUnit->symbol,
                $toUnit->name,
                $toUnit->symbol,
                $foodItem ? " for item '{$foodItem->name}'" : ''
            )
        );
    }

    /**
     * Check if an amount can be converted between two units.
     */
    public function canConvert(Unit $fromUnit, Unit $toUnit, ?FoodItem $foodItem = null): bool
    {
        $this->assertValidUnitFactor($fromUnit);
        $this->assertValidUnitFactor($toUnit);
        if ((int) $fromUnit->id === (int) $toUnit->id || $fromUnit->symbol === $toUnit->symbol) {
            return true;
        }

        if ($fromUnit->type === $toUnit->type) {
            return true;
        }

        if ($foodItem !== null) {
            if ($this->findSpecificConversion($foodItem, $fromUnit, $toUnit) !== null) {
                return true;
            }

            if ($this->canConvertViaPieceWeight($foodItem, $fromUnit, $toUnit)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Find specific custom conversion factor between two units for a food item.
     */
    protected function findSpecificConversion(FoodItem $foodItem, Unit $fromUnit, Unit $toUnit): ?float
    {
        // Direct conversion
        $direct = FoodUnitConversion::where('food_item_id', $foodItem->id)
            ->where('from_unit_id', $fromUnit->id)
            ->where('to_unit_id', $toUnit->id)
            ->first();

        if ($direct) {
            return $this->validatedConversionFactor($direct->factor);
        }

        // Reverse conversion
        $reverse = FoodUnitConversion::where('food_item_id', $foodItem->id)
            ->where('from_unit_id', $toUnit->id)
            ->where('to_unit_id', $fromUnit->id)
            ->first();

        if ($reverse) {
            return 1.0 / $this->validatedConversionFactor($reverse->factor);
        }

        // Check if there's a conversion to/from base units
        // e.g. from piece -> g exists, and target is kg
        $allConversions = FoodUnitConversion::with(['fromUnit', 'toUnit'])
            ->where('food_item_id', $foodItem->id)
            ->get();

        foreach ($allConversions as $conv) {
            // Case A: conv converts fromUnit to an intermediate unit that has same type as toUnit
            if ($conv->from_unit_id === $fromUnit->id && $conv->toUnit->type === $toUnit->type) {
                $intermediateAmount = $conv->factor; // 1 fromUnit = X intermediateUnits
                // Now convert intermediate to toUnit
                $final = $this->convert($intermediateAmount, $conv->toUnit, $toUnit);
                return $final;
            }

            // Case B: conv converts from an intermediate unit (same type as fromUnit) to toUnit
            if ($conv->fromUnit->type === $fromUnit->type && $conv->to_unit_id === $toUnit->id) {
                // 1 intermediateUnit = X toUnit
                // 1 fromUnit = Y intermediateUnits
                $fromUnitInIntermediate = $this->convert(1.0, $fromUnit, $conv->fromUnit);
                return $fromUnitInIntermediate * $conv->factor;
            }
        }

        return null;
    }

    protected function canConvertViaPieceWeight(FoodItem $foodItem, Unit $fromUnit, Unit $toUnit): bool
    {
        if (! is_finite((float) $foodItem->piece_weight_g) || (float) $foodItem->piece_weight_g <= 0) {
            return false;
        }

        return ($fromUnit->isCount() && $toUnit->isWeight()) || ($fromUnit->isWeight() && $toUnit->isCount());
    }

    protected function convertViaPieceWeight(float $amount, FoodItem $foodItem, Unit $fromUnit, Unit $toUnit): float
    {
        $pieceWeightGrams = (float)$foodItem->piece_weight_g;

        if ($fromUnit->isCount() && $toUnit->isWeight()) {
            // Convert count to base pieces first (e.g. dozen -> pieces)
            $pieces = $amount * $fromUnit->base_conversion_factor;
            $grams = $pieces * $pieceWeightGrams;
            // Now convert grams to target weight unit
            $gUnit = Unit::where('symbol', 'g')->first() ?? $toUnit;
            if ($toUnit->symbol === 'g') {
                return $grams;
            }
            return $this->convert($grams, $gUnit, $toUnit);
        }

        if ($fromUnit->isWeight() && $toUnit->isCount()) {
            // Convert weight to grams first
            $gUnit = Unit::where('symbol', 'g')->first() ?? $fromUnit;
            $grams = $this->convert($amount, $fromUnit, $gUnit);
            $pieces = $grams / $pieceWeightGrams;
            // Convert pieces to target count unit
            return $pieces / $toUnit->base_conversion_factor;
        }

        throw new InvalidArgumentException("Cannot convert via piece weight between these units.");
    }

    private function assertValidUnitFactor(Unit $unit): void
    {
        $factor = (float) $unit->base_conversion_factor;
        if (! is_finite($factor) || $factor <= 0) {
            throw new InvalidConversionException("Invalid conversion factor for unit {$unit->symbol}.");
        }
    }

    private function validatedConversionFactor(mixed $factor): float
    {
        $factor = (float) $factor;
        if (! is_finite($factor) || $factor <= 0) {
            throw new InvalidConversionException('Food conversion factor must be finite and greater than zero.');
        }

        return $factor;
    }

    /**
     * Format a numerical quantity for nice display.
     */
    public function formatQuantity(float $amount, string $symbol): string
    {
        $formatted = (float)$amount;
        if (floor($formatted) == $formatted) {
            $formatted = number_format($formatted, 0);
        } else {
            $formatted = rtrim(rtrim(number_format($formatted, 2), '0'), '.');
        }

        return "{$formatted} {$symbol}";
    }
}
