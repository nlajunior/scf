<?php

namespace App\Console\Commands;

use App\Actions\Exportacoes\LimparExportacoesVencidas;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('exportacoes:limpar')]
#[Description('Remove os arquivos CSV exportados há mais de 24 horas (RN12)')]
class LimparExportacoes extends Command
{
    public function handle(LimparExportacoesVencidas $limpar): int
    {
        $limpas = $limpar->handle();

        $this->info($limpas === 1 ? '1 exportação vencida foi limpa.' : "{$limpas} exportações vencidas foram limpas.");

        return self::SUCCESS;
    }
}
