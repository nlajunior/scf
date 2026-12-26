<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\Features;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Os testes usam RefreshDatabase, que apaga todas as tabelas. Esta
     * verificação roda antes dos traits e impede que isso aconteça no banco
     * de desenvolvimento. Ela não pode ficar em beforeRefreshingDatabase():
     * o Pest aplica o trait em cada classe de teste, e o método vazio do
     * trait substituiria o desta classe.
     *
     * @return array<class-string, class-string>
     */
    protected function setUpTraits()
    {
        $database = DB::connection()->getDatabaseName();

        if (! Str::endsWith($database, '_testing')) {
            throw new RuntimeException("Os testes só rodam em um banco terminado em _testing. Banco atual: [{$database}].");
        }

        return parent::setUpTraits();
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
