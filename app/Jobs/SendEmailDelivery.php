<?php

namespace App\Jobs;

use App\Mail\NotificationMail;
use App\Models\NotificationDelivery;
use App\Models\Suppression;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends ONE e-mail delivery. The worker runs:  php artisan queue:work --queue=notifications
 * (started by Supervisor in the Docker image, see docker/supervisord.conf).
 *
 * Safe to run twice: the delivery is CLAIMED atomically (pending -> sending) before anything is sent, so a retry
 * from the admin screen, a re-dispatch by notifications:requeue-stuck and the queue's own retry can never send the
 * same e-mail twice at the same time.
 */
class SendEmailDelivery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    public function __construct(public int $deliveryId)
    {
        $this->onQueue('notifications');
    }

    /** Seconds to wait before attempt 2, 3, 4. */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(): void
    {
        $claimed = NotificationDelivery::whereKey($this->deliveryId)
            ->where('status', NotificationDelivery::PENDING)
            ->update(['status' => NotificationDelivery::SENDING, 'updated_at' => now()]);

        if ($claimed !== 1) {
            return;   // already sent / being sent / skipped / failed, or deleted
        }

        $delivery = NotificationDelivery::findOrFail($this->deliveryId);

        if (Suppression::where('channel', 'email')->where('address', $delivery->address)->exists()) {
            $delivery->update(['status' => NotificationDelivery::SKIPPED, 'last_error' => 'suppressed']);

            return;
        }

        $delivery->increment('attempts');

        try {
            Mail::to($delivery->address)->send(new NotificationMail((string) $delivery->subject, $delivery->body));
        } catch (Throwable $e) {
            // back to pending so the next attempt (backoff) can claim it again
            $delivery->update(['status' => NotificationDelivery::PENDING, 'last_error' => mb_substr($e->getMessage(), 0, 500)]);

            throw $e;
        }

        $delivery->update(['status' => NotificationDelivery::SENT, 'sent_at' => now(), 'last_error' => null]);
    }

    /** Called after the last attempt failed. */
    public function failed(Throwable $e): void
    {
        NotificationDelivery::whereKey($this->deliveryId)
            ->whereIn('status', [NotificationDelivery::PENDING, NotificationDelivery::SENDING])
            ->update([
                'status' => NotificationDelivery::FAILED,
                'last_error' => mb_substr($e->getMessage(), 0, 500),
            ]);
    }
}
