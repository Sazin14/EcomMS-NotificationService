<?php

namespace App\Services\Events;

use App\Services\NotificationRouter;
use App\Support\RabbitMq\EventHandler;

class NotificationEventHandler implements EventHandler
{
    public function __construct(private NotificationRouter $router) {}

    public function handle(array $envelope): void
    {
        $this->router->route($envelope);
    }
}
