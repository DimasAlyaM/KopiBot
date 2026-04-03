<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'status',
        'started_at',
        'closed_at',
        'volunteer_user_id',
        'volunteer_username',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function hasVolunteer(): bool
    {
        return $this->volunteer_user_id !== null;
    }

    public function getTotalAmount(): float
    {
        return $this->orders->sum('price');
    }

    public function getPaidAmount(): float
    {
        return $this->orders->where('is_paid', true)->sum('price');
    }
}
