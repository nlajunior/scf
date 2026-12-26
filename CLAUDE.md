# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Projeto

Controle de Gastos pessoais. A fonte da verdade são os documentos em `docs/`:

- `docs/requisitos-controle-de-gastos.md`: requisitos (RF, RN, RNF), histórias de usuário, modelo de dados e plano de entregas
- `docs/adr/adr-0001-arquitetura.md`: decisões de arquitetura
- `docs/adr/adr-0002-acesso-painel-e-filas.md`: verificação de e-mail, dois fatores, painel com gráfico, filas separadas e foto de perfil (pedidos do cliente após a Fase 5)
- `docs/plano-de-desenvolvimento.md`: fases 0 a 8, com tarefas, critérios de aceite (`CA`), testes automatizados (`T`) e verificações manuais (`M`) numerados por fase

Cada tarefa do plano é uma issue no GitHub, agrupada por milestone (uma por fase), com uma issue de fechamento por fase.

## Comandos

Tudo roda no Docker, a partir da raiz (instalação completa no `README.md`). A aplicação Laravel fica em `web/`, montada em `/var/www/html` nos contêineres `app` e `vite`.

```bash
docker compose up -d                                              # http://localhost:8000, Mailpit em :8025
docker compose exec app php artisan test                          # Pest, no banco scf_testing
docker compose exec app php artisan test --filter=RegistrationTest    # um teste ou uma classe
docker compose exec app composer lint                             # Pint (corrige); lint:check só verifica
docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec vite npm run check                            # formatação e lint do front (vp check)
docker compose exec vite npm run types:check                      # vue-tsc
docker compose exec app php artisan wayfinder:generate --with-form    # após mudar rotas, se o vite não estiver rodando
```

A CI (`.github/workflows/tests.yml`) roda `composer ci:check`: `vp check`, `vue-tsc`, Pint, PHPStan e Pest, com MySQL.

### Particularidades do ambiente

- Os testes rodam em MySQL (`phpunit.xml` aponta para `scf_testing`), não em SQLite. `tests/TestCase.php` aborta a suíte se o banco não terminar em `_testing`. A verificação fica em `setUpTraits()` porque o `Pest.php` aplica o `RefreshDatabase` em cada classe, e o trait sobrescreveria um `beforeRefreshingDatabase()` do `TestCase`.
- Os testes existentes do starter kit são classes PHPUnit (`test_*`), que o Pest executa normalmente.
- O front importa rotas e controllers gerados pelo Wayfinder (`resources/js/routes`, `resources/js/actions`, fora do Git). Remover uma rota quebra os imports no front: rode `npm run types:check`.
- Verificação de e-mail e 2FA estão ativos (ADR 0002, Fase 6); as passkeys continuam fora (D03). As rotas do domínio ficam no grupo `auth` + `verified` de `routes/web.php`; as configurações ficam só com `auth` (D11). Nos testes, `User::factory()` cria contas confirmadas: use `unverified()` e `withTwoFactor()` para os outros casos. A tela `security.edit` exige `password.confirm`: nos testes, `withSession(['auth.password_confirmed_at' => time()])`.
- `auth.user` (props compartilhadas no `HandleInertiaRequests`) tem campos explícitos: `id`, `name`, `email`, `email_verified_at` e `avatar`. Ao precisar de outro campo do usuário no front, acrescente-o ali, nunca o model inteiro.
- Foto de perfil (Fase 7): `users.avatar` guarda o caminho no disco privado `local` (`avatars/{user_id}/{uuid}.webp`), entregue pela rota `avatar.show`, que não recebe id. `User::urlDoAvatar()` monta o endereço com o nome do arquivo como versão. As imagens são tratadas com `intervention/image` 3 (driver `gd`, mais `exif`); depois de mudar o `docker/php/Dockerfile`, rode `docker compose build app vite`. Nos testes, use `Storage::fake('local')`; as imagens de `UploadedFile::fake()->image()` são todas pretas, então gere uma colorida quando precisar distinguir duas fotos.
- Filas: `emails` e `exportacoes`, com nomes em `App\Support\Filas` e um supervisor do Horizon cada. Notificações por e-mail usam `viaQueues(['mail' => Filas::EMAILS])`; jobs novos definem a fila no construtor. O `timeout` de um supervisor fica abaixo do `retry_after` da conexão `redis` (360 s).
- O `horizon` carrega o código e o `.env` ao iniciar: depois de mudar um job, uma notificação, uma tradução ou o `.env`, rode `docker compose restart horizon`.
- No host, o PHPStan estoura o limite padrão de 128 MB de memória: rode no contêiner ou com `--memory-limit=1G`.

O idioma da aplicação é `pt_BR`: as mensagens padrão de validação, autenticação e e-mails ficam em `web/lang/pt_BR` e `web/lang/pt_BR.json`.

Documentação, nomes de domínio (`Gasto`, `Categoria`, `Exportacao`, `CriarGasto`) e mensagens ao usuário são em português.

## Arquitetura decidida (ADR 0001)

- Uma única aplicação **Laravel + Inertia + Vue.js**, criada a partir do starter kit oficial com Vue. Não há API separada, Vue Router nem Pinia, a menos que surja necessidade. As rotas ficam em `routes/web.php`, e os controllers chamam `Inertia::render('Gastos/Index', [...])`.
- **Monorepo**: a aplicação Laravel fica em `web/` (sem `.git` próprio). Dockerfiles e Nginx ficam em `docker/` e `compose.yaml` na raiz. `mobile/` só será criada se o app de celular for aprovado, o que exige uma nova ADR.
- **MySQL**, **Redis + Horizon** para filas, tudo em **Docker Compose**. Serviços: `nginx`, `app`, `vite`, `mysql`, `mailpit`, `redis`, `horizon` e `scheduler`. Em desenvolvimento a fila é `redis`; nos testes, `sync` (`phpunit.xml`).
- **Testes com Pest** usando um banco MySQL de testes separado (não SQLite). A CI roda no GitHub Actions.
- Fuso horário da aplicação: `America/Fortaleza`. A RN02 (data do gasto não pode ser futura) depende disso.

### Camadas (preparação para uma futura API mobile)

- **Controllers curtos**: recebem a requisição, chamam uma Action e devolvem a resposta Inertia.
- **Actions** (`app/Actions/`, por exemplo `CriarGasto` e `CriarCategoriasIniciais`) contêm a lógica de negócio e não conhecem Inertia nem HTTP.
- **Policies** garantem o isolamento por usuário (RN05). **Form Requests** fazem a validação, com mensagens em português.
- Não crie agora rotas `/api/v1`, API Resources nem tokens Sanctum.

## Regras de implementação

- Consultas sempre partem do relacionamento do usuário (`$user->gastos()`), e os testes cobrem o caso de dois usuários. Acesso a registros de outra pessoa retorna 403.
- Props do Inertia são públicas no navegador: envie somente os campos necessários, nunca o model inteiro.
- Dinheiro: `decimal(10,2)` no banco e texto decimal (`"49.90"`) nas props. A formatação em R$ 1.234,56 e dd/mm/aaaa fica no Vue. O formulário aceita vírgula (`49,90`). Somas são feitas pelo banco.
- `gastos.categoria_id` é obrigatório, e a chave estrangeira impede excluir uma categoria com gastos (RN07). A combinação `categorias(user_id, nome)` é única, sem diferenciar maiúsculas de minúsculas (RN06).
- A exclusão de conta (RN11) apaga, na mesma transação e nesta ordem, exportações, gastos, categorias e usuário. As pastas `exportacoes/{user_id}` e `avatars/{user_id}` são removidas após o commit. Amplie essa Action a cada fase que criar novos dados do usuário.
- Jobs são idempotentes e enviados somente após o commit da transação. Exportação CSV: job na fila, armazenamento privado, tela de status, link válido por 24 h e limpeza agendada pelo `scheduler`. Células iniciadas por `=` são tratadas como texto.
- O painel do Horizon tem acesso restrito fora do ambiente local, aos e-mails de `HORIZON_EMAILS` (gate `viewHorizon` no `HorizonServiceProvider`). Faça `php artisan horizon:terminate` a cada deploy.
- O contêiner `vite` precisa de uma imagem com Node e PHP, caso o starter kit use Wayfinder.
- Recursos do starter kit fora dos requisitos ficam desativados. Hoje, só as passkeys (D03); verificação de e-mail e 2FA voltaram pela ADR 0002.

## Fluxo de trabalho (plano, seção 3)

- Crie uma branch a partir da `main` (`feature/<nome>`) e abra um PR mesmo trabalhando sozinho. Integre somente com os testes passando.
- Uma fase só termina quando os critérios de aceite dela são atendidos, os testes da fase e das anteriores passam na CI, as telas funcionam a partir de 360 px, os erros aparecem em português junto ao campo e o README e os documentos estão atualizados.
- Mudanças de arquitetura depois do início do desenvolvimento geram uma nova ADR, em vez de revisar a ADR 0001.
