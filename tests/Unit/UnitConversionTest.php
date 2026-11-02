<?php

namespace Tests\Unit;

use App\Exceptions\InvalidConversionException;
use App\Models\FoodItem;
use App\Models\FoodUnitConversion;
use App\Models\Unit;
use App\Services\UnitConversionService;
use Database\Seeders\FoodDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class UnitConversionTest extends TestCase
{
    use RefreshDatabase;

    protected UnitConversionService $converter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoodDatabaseSeeder::class);
        $this->converter = app(UnitConversionService::class);
    }

    public function test_same_unit_returns_identical_quantity(): void
    {
        $kg = Unit::where('symbol', 'kg')->firstOrFail();
        $converted = $this->converter->convert(2.5, $kg, $kg);
        $this->assertEquals(2.5, $converted);
    }

    public function test_weight_to_weight_conversions(): void
    {
        $kg = Unit::where('symbol', 'kg')->firstOrFail();
        $g = Unit::where('symbol', 'g')->firstOrFail();

        // 1.5 kg -> 1500 g
        $this->assertEquals(1500.0, $this->converter->convert(1.5, $kg, $g));

        // 500 g -> 0.5 kg
        $this->assertEquals(0.5, $this->converter->convert(500.0, $g, $kg));
    }

    public function test_volume_to_volume_conversions(): void
    {
        $l = Unit::where('symbol', 'l')->firstOrFail();
        $ml = Unit::where('symbol', 'ml')->firstOrFail();

        // 1.25 L -> 1250 ml
        $this->assertEquals(1250.0, $this->converter->convert(1.25, $l, $ml));

        // 750 ml -> 0.75 L
        $this->assertEquals(0.75, $this->converter->convert(750.0, $ml, $l));
    }

    public function test_count_to_count_conversions(): void
    {
        $piece = Unit::where('symbol', 'piece')->firstOrFail();
        $dozen = Unit::where('symbol', 'dozen')->firstOrFail();

        // 2 dozen -> 24 pieces
        $this->assertEquals(24.0, $this->converter->convert(2.0, $dozen, $piece));

        // 12 pieces -> 1 dozen
        $this->assertEquals(1.0, $this->converter->convert(12.0, $piece, $dozen));
    }

    public function test_food_specific_custom_conversion_bottle_to_liter(): void
    {
        $milk = FoodItem::where('slug', 'milk')->firstOrFail();
        $bottle = Unit::where('symbol', 'bottle')->firstOrFail();
        $l = Unit::where('symbol', 'l')->firstOrFail();

        // 2 bottles of milk -> 2 Liters
        $converted = $this->converter->convert(2.0, $bottle, $l, $milk);
        $this->assertEquals(2.0, $converted);
    }

    public function test_cross_system_piece_to_weight_with_piece_weight(): void
    {
        $egg = FoodItem::where('slug', 'egg')->firstOrFail();
        $piece = Unit::where('symbol', 'piece')->firstOrFail();
        $g = Unit::where('symbol', 'g')->firstOrFail();

        // Egg piece_weight_g = 55g. 3 eggs = 165g
        $converted = $this->converter->convert(3.0, $piece, $g, $egg);
        $this->assertEquals(165.0, $converted);

        // 165g -> 3 eggs
        $back = $this->converter->convert(165.0, $g, $piece, $egg);
        $this->assertEquals(3.0, $back);
    }

    public function test_conversion_boundaries_precision_and_unit_chains(): void
    {
        $kg = Unit::where('symbol', 'kg')->firstOrFail();
        $g = Unit::where('symbol', 'g')->firstOrFail();
        $milk = FoodItem::where('slug', 'milk')->firstOrFail();
        $bottle = Unit::where('symbol', 'bottle')->firstOrFail();
        $ml = Unit::where('symbol', 'ml')->firstOrFail();

        $this->assertEquals(0.1, $this->converter->convert(0.0001, $kg, $g));
        $this->assertEquals(125.0, $this->converter->convert(0.125, $kg, $g));
        $this->assertEquals(1000.0, $this->converter->convert(1.0, $bottle, $ml, $milk));
    }

    public function test_negative_or_non_finite_amounts_are_rejected(): void
    {
        $piece = Unit::where('symbol', 'piece')->firstOrFail();

        try {
            $this->converter->convert(-1.0, $piece, $piece);
            $this->fail('Negative conversion amounts must be rejected.');
        } catch (InvalidConversionException) {
            $this->assertTrue(true);
        }

        $this->expectException(InvalidConversionException::class);
        $this->converter->convert(INF, $piece, $piece);
    }

    public function test_invalid_conversion_definitions_are_rejected(): void
    {
        $food = FoodItem::where('slug', 'egg')->firstOrFail();
        $piece = Unit::where('symbol', 'piece')->firstOrFail();
        $dozen = Unit::where('symbol', 'dozen')->firstOrFail();

        try {
            FoodUnitConversion::create([
                'food_item_id' => $food->id,
                'from_unit_id' => $piece->id,
                'to_unit_id' => $dozen->id,
                'factor' => 0,
            ]);
            $this->fail('Zero conversion factors must be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseMissing('food_unit_conversions', [
                'food_item_id' => $food->id,
                'from_unit_id' => $piece->id,
                'to_unit_id' => $dozen->id,
            ]);
        }

        $this->expectException(InvalidArgumentException::class);
        Unit::create([
            'name' => 'Broken unit', 'symbol' => 'broken', 'type' => 'mass',
            'base_unit' => 'g', 'base_conversion_factor' => 0,
        ]);
    }

    public function test_invalid_cross_category_without_attributes_throws_exception(): void
    {
        $piece = Unit::where('symbol', 'piece')->firstOrFail();
        $kg = Unit::where('symbol', 'kg')->firstOrFail();

        $this->expectException(InvalidConversionException::class);
        $this->converter->convert(5.0, $piece, $kg, null);
    }
}
