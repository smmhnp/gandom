<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'is_active', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function getNameAttribute($value): string
    {
        if (!empty($value)) {
            return $value;
        }
        if (isset($this->attributes['first_name'])) {
            return trim(($this->attributes['first_name'] ?? '') . ' ' . ($this->attributes['last_name'] ?? ''));
        }
        if (isset($this->attributes['username'])) {
            return $this->attributes['username'];
        }
        if (isset($this->attributes['email'])) {
            return explode('@', $this->attributes['email'])[0];
        }
        return 'سرآشپز دمو';
    }

    public static function findOrCreateDemoUser(): self
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('users') && !\Illuminate\Support\Facades\Schema::hasColumn('users', 'name')) {
            try {
                \Illuminate\Support\Facades\Schema::table('users', function ($table) {
                    $table->string('name')->nullable();
                });
            } catch (\Throwable) {
                // Table might be locked or column added concurrently
            }
        }

        $existing = static::where('email', 'demo@kitchen.test')->first();
        if ($existing) {
            if (isset($existing->is_active) && !$existing->is_active) {
                $existing->is_active = true;
                $existing->save();
            }
            return $existing;
        }

        $data = [
            'email' => 'demo@kitchen.test',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'is_active' => true,
            'role' => 'admin',
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'name')) {
            $data['name'] = 'سرآشپز دمو';
        }

        return static::create($data);
    }

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    public function meals(): HasMany
    {
        return $this->hasMany(Meal::class);
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }
}
