<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TowerItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'type',
        'description',
        'price_coins',
        'effect_type',
        'effect_value',
        'icon_asset',
    ];

    protected function casts(): array
    {
        return [
            'price_coins' => 'integer',
            'effect_value' => 'integer',
        ];
    }

    public function userInventories(): HasMany
    {
        return $this->hasMany(UserTowerInventory::class, 'item_id');
    }
}
