<?php

namespace App\Jobs;

use App\Models\AlertDelivery;
use App\Services\AlertService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class SendIssueAlertJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(public int $deliveryId)
    {
    }

    public function handle(AlertService $alerts): void
    {
        $delivery = AlertDelivery::query()->find($this->deliveryId);

        if ($delivery !== null) {
            $alerts->sendDelivery($delivery);
        }
    }
}
