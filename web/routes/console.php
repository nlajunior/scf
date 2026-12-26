<?php

use Illuminate\Support\Facades\Schedule;

// Tarefas executadas pelo serviço scheduler (php artisan schedule:work).

// Grava as métricas de filas e jobs exibidas no painel do Horizon.
Schedule::command('horizon:snapshot')->everyFiveMinutes();

// Remove os CSVs exportados há mais de 24 horas (RN12). O download já
// recusa arquivos vencidos; a limpeza apaga o arquivo do disco.
Schedule::command('exportacoes:limpar')->everyFifteenMinutes()->withoutOverlapping();
