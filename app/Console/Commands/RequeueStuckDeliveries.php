<?php

namespace App\Console\Commands;

use App\Jobs\SendEmailDelivery;
use App\Models\NotificationDelivery;
use Illuminate\Console\Command;

/**
 * Safety net for e-mails that would otherwise never leave:
 *  - "sending" for more than 15 minutes: the worker died while sending -> back to pending
 *  - "pending" for more than 30 minutes: the queue job was lost (queue flushed, worker down) -> dispatched again
 * Dispatching twice is harmless: the job claims the delivery atomically before sending.
 */
class RequeueStuckDeliveries extends Command
{
    protected $signature = 'notifications:requeue-stuck';

    protected $description = 'Re-queue e-mail deliveries that are stuck in pending / sending';

    public function handle(): int
    {
        $reset = NotificationDelivery::where('status', NotificationDelivery::SENDING)
            ->where('updated_at', '<', now()->subMinutes(15))
            ->update(['status' => NotificationDelivery::PENDING]);

        $count = 0;

        NotificationDelivery::where('status', NotificationDelivery::PENDING)
            ->where('updated_at', '<', now()->subMinutes(30))
            ->orderBy('id')
            ->chunkById(200, function ($deliveries) use (&$count) {
                foreach ($deliveries as $delivery) {
                    $delivery->touch();   // so the next run does not dispatch it again right away
                    SendEmailDelivery::dispatch($delivery->id);
                    $count++;
                }
            });

        $this->info("Reset {$reset} stuck 'sending' deliveries; re-queued {$count} pending deliveries.");

        return self::SUCCESS;
    }
}
