<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'phone'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $attributes = ['is_active' => true];

    public const ROLES = ['customer' => 'Pelanggan', 'manager' => 'Manager Outlet', 'admin' => 'Admin'];

    public function role(): string
    {
        return $this->is_admin ? 'admin' : ($this->managed_outlet_id !== null ? 'manager' : 'customer');
    }

    public function managedOutlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'managed_outlet_id');
    }

    public function canManage(): bool
    {
        return $this->is_active && ($this->is_admin || ($this->managedOutlet?->is_active ?? false));
    }

    public function managedOutlets(): Builder
    {
        return $this->is_admin ? Outlet::query() : Outlet::whereKey($this->managed_outlet_id);
    }

    public function managedMeals(): Builder
    {
        return $this->is_admin ? Meal::query() : Meal::where('outlet_id', $this->managed_outlet_id);
    }

    public function managedOrders(): Builder
    {
        return $this->is_admin ? Order::query() : Order::where('outlet_id', $this->managed_outlet_id);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_admin' => 'boolean',
            'managed_outlet_id' => 'integer',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }
}
