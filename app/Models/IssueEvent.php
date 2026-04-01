<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssueEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'issue_id',
        'occurred_at',
        'environment',
        'level',
        'message',
        'exception_class',
        'stacktrace',
        'request_context',
        'tags',
        'context',
        'route',
        'method',
        'url',
        'ip_address',
        'user_identifier',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'stacktrace' => 'array',
            'request_context' => 'array',
            'tags' => 'array',
            'context' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }
}
