<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserTowerInventory extends Model
{
    use HasFactory;

    protected $table = 'user_tower_inventory';

    protected $fillable = [
        'user_id',
        'item_id',
        'quantity',
        'is_equipped',
        'quick_slot',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'is_equipped' => 'boolean',
            'quick_slot' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(TowerItem::class, 'item_id');
    }
}
