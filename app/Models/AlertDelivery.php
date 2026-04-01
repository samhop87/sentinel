<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlertDelivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'alert_rule_id',
        'webhook_endpoint_id',
        'issue_id',
        'bucket_start',
        'dedupe_key',
        'status',
        'response_code',
        'response_body',
        'error_message',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'bucket_start' => 'datetime',
            'response_code' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(AlertRule::class, 'alert_rule_id');
    }

    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id');
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }
}
