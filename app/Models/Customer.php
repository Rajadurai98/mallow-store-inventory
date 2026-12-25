<?php

namespace App\Models;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public static function findByEmail(string $email): ?self
    {
        return static::where('email', static::normalizeEmail($email))->first();
    }

    public static function firstOrCreateByEmail(string $email, string $name): self
    {
        return static::firstOrCreate(
            ['email' => static::normalizeEmail($email)],
            ['name' => trim($name)]
        );
    }

    public function paginatedOrderHistory(int $perPage = 10): LengthAwarePaginator
    {
        return $this->orders()
            ->withHistoryRelations()
            ->latest()
            ->paginate($perPage);
    }
}
