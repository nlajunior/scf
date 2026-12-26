<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

test('as métricas do Horizon são gravadas a cada cinco minutos', function () {
    $eventos = collect(app(Schedule::class)->events())
        ->filter(fn (Event $evento) => str_contains((string) $evento->command, 'horizon:snapshot'));

    expect($eventos)->toHaveCount(1)
        ->and($eventos->first()->expression)->toBe('*/5 * * * *');
});
