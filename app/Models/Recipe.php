<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Recipe extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'description',
        'servings',
        'preparation_time',
        'cooking_time',
        'difficulty',
        'instructions',
        'image_path',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'servings' => 'integer',
            'preparation_time' => 'integer',
            'cooking_time' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Recipe $recipe) {
            if (empty($recipe->slug) && !empty($recipe->title)) {
                $base = Str::slug($recipe->title);
                $recipe->slug = $base . '-' . Str::random(5);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(RecipeStep::class)->orderBy('step_number');
    }

    public function meals(): HasMany
    {
        return $this->hasMany(Meal::class);
    }

    public function getTotalTimeMinutesAttribute(): int
    {
        return ($this->preparation_time ?? 0) + ($this->cooking_time ?? 0);
    }

    public function duplicate(User $user, ?string $newTitle = null): self
    {
        $copy = $this->replicate(['slug']);
        $copy->user_id = $user->id;
        $copy->title = $newTitle ?? ($this->title . ' (Copy)');
        $copy->slug = Str::slug($copy->title) . '-' . Str::random(5);
        $copy->save();

        foreach ($this->ingredients as $ingredient) {
            $copy->ingredients()->create([
                'food_item_id' => $ingredient->food_item_id,
                'quantity' => $ingredient->quantity,
                'unit_id' => $ingredient->unit_id,
                'is_optional' => $ingredient->is_optional,
                'notes' => $ingredient->notes,
            ]);
        }

        foreach ($this->steps as $step) {
            $copy->steps()->create([
                'step_number' => $step->step_number,
                'title' => $step->title,
                'description' => $step->description,
                'duration_minutes' => $step->duration_minutes,
                'temperature' => $step->temperature,
                'notes' => $step->notes,
            ]);
        }

        return $copy;
    }
}
