<?php

namespace App\Console\Commands;

use App\Support\RabbitMq\RabbitMqConnection;
use Illuminate\Console\Command;

/**
 * Creates the exchanges and EVERY queue of config('rabbitmq.queues') (+ .retry and .dlq) and the audit queue.
 * Not strictly needed: publishers and rabbitmq:consume declare them when they connect. Handy at deploy time,
 * and to create the optional debug queue.
 */
class SetupRabbitMq extends Command
{
    protected $signature = 'rabbitmq:setup';

    protected $description = 'Create the RabbitMQ exchanges, queues and bindings';

    public function handle(RabbitMqConnection $mq): int
    {
        $channel = $mq->channel();

        $this->info('Exchanges ready: '.config('rabbitmq.exchange').', '.config('rabbitmq.retry_exchange'));

        foreach ((array) config('rabbitmq.queues') as $queue => $keys) {
            $this->info("Queues ready: {$queue}, {$queue}.retry, {$queue}.dlq  (binding: ".implode(', ', (array) $keys).')');
        }

        $this->info('Audit queue ready: '.config('rabbitmq.audit_queue'));

        $mq->close();

        return self::SUCCESS;
    }
}
