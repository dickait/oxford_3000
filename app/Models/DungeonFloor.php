<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DungeonFloor extends Model
{
    use HasFactory;

    protected $fillable = [
        'floor_number',
        'name',
        'recommended_cefr',
        'total_camps',
        'camps_config',
        'boss_name',
        'boss_hp',
        'boss_atk',
        'boss_attack_interval_sec',
        'boss_sprite',
        'reward_xp',
        'reward_coins',
    ];

    protected function casts(): array
    {
        return [
            'floor_number' => 'integer',
            'total_camps' => 'integer',
            'camps_config' => 'array',
            'boss_hp' => 'integer',
            'boss_atk' => 'integer',
            'boss_attack_interval_sec' => 'integer',
            'reward_xp' => 'integer',
            'reward_coins' => 'integer',
        ];
    }

    public function isCityHub(): bool
    {
        return $this->floor_number === 0;
    }

    public function isBossFloor(): bool
    {
        return !empty($this->boss_name);
    }
}
