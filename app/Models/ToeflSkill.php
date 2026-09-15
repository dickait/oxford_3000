<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ToeflSkill extends Model
{
    use HasFactory;

    protected $fillable = [
        'section',
        'cluster_id',
        'module_code',
        'title',
        'subtitle',
        'formula',
        'trap',
        'triggers',
        'description',
        'sort_order',
    ];

    protected $casts = [
        'triggers' => 'array',
        'cluster_id' => 'integer',
        'sort_order' => 'integer',
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(ToeflQuestion::class, 'skill_id');
    }

    public function practiceSessions(): HasMany
    {
        return $this->hasMany(ToeflPracticeSession::class, 'skill_id');
    }
}
