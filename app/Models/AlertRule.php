<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AlertRule extends Model
{
    use HasFactory;

    public const TYPE_FIRST_SEEN = 'first_seen';
    public const TYPE_HOURLY_THRESHOLD = 'hourly_threshold';

    protected $fillable = [
        'project_id',
        'name',
        'type',
        'threshold',
        'window_hours',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'threshold' => 'integer',
            'window_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(AlertDelivery::class);
    }
}
