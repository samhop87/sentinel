<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssueHourlyCount extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'issue_id',
        'bucket_start',
        'count',
    ];

    protected function casts(): array
    {
        return [
            'bucket_start' => 'datetime',
            'count' => 'integer',
        ];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }
}
