<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('notifications:prune')->daily();
Schedule::command('notifications:requeue-stuck')->everyTenMinutes()->withoutOverlapping();

foreach (array_keys((array) config('rabbitmq.consumers', [])) as $queue) {
    Schedule::command('rabbitmq:dlq', ['status', $queue])->everyFiveMinutes();
}
