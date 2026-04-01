<?php

namespace App\Console\Commands;

use App\Models\AlertDelivery;
use App\Models\IssueEvent;
use App\Models\IssueHourlyCount;
use Illuminate\Console\Command;

class SentinelPruneDataCommand extends Command
{
    protected $signature = 'sentinel:prune {--days=30}';

    protected $description = 'Delete old issue events and hourly aggregates.';

    public function handle(): int
    {
        $cutoff = now()->subDays((int) $this->option('days'));

        $events = IssueEvent::query()->where('occurred_at', '<', $cutoff)->delete();
        $hourly = IssueHourlyCount::query()->where('bucket_start', '<', $cutoff->copy()->startOfHour())->delete();
        $deliveries = AlertDelivery::query()->where('created_at', '<', $cutoff)->delete();

        $this->info("Pruned {$events} events, {$hourly} hourly buckets, and {$deliveries} alert deliveries.");

        return self::SUCCESS;
    }
}
