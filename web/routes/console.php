<?php

use Illuminate\Support\Facades\Schedule;

// Tarefas executadas pelo serviço scheduler (php artisan schedule:work).

// Grava as métricas de filas e jobs exibidas no painel do Horizon.
Schedule::command('horizon:snapshot')->everyFiveMinutes();
