# Controle de Gastos

Sistema web para registrar gastos pessoais, organizá-los por categoria e consultar relatórios mensais.

Feito com Laravel, Inertia e Vue.js, MySQL e Docker. As decisões de arquitetura estão em [`docs/adr/adr-0001-arquitetura.md`](docs/adr/adr-0001-arquitetura.md) e [`docs/adr/adr-0002-acesso-painel-e-filas.md`](docs/adr/adr-0002-acesso-painel-e-filas.md), os requisitos em [`docs/requisitos-controle-de-gastos.md`](docs/requisitos-controle-de-gastos.md) e as fases de desenvolvimento em [`docs/plano-de-desenvolvimento.md`](docs/plano-de-desenvolvimento.md).

## Requisitos

- [Docker](https://docs.docker.com/get-docker/) com o Docker Compose v2 (`docker compose`)
- Git

Não é preciso ter PHP, Composer nem Node instalados: tudo roda nos contêineres.

## Instalação

1. Clone o repositório e entre na pasta:

   ```bash
   git clone https://github.com/nlajunior/scf.git
   cd scf
   ```

2. Crie o arquivo de configuração da aplicação:

   ```bash
   cp web/.env.example web/.env
   ```

3. **Linux:** se o seu usuário não tiver UID e GID 1000 (confira com `id -u` e `id -g`), informe-os em um `.env` na raiz, para que os arquivos criados nos contêineres pertençam a você:

   ```bash
   printf "UID=%s\nGID=%s\n" "$(id -u)" "$(id -g)" > .env
   ```

4. Construa as imagens e instale as dependências:

   ```bash
   docker compose build
   docker compose run --rm app composer install
   docker compose run --rm vite npm install
   docker compose run --rm app php artisan key:generate
   ```

5. Suba os serviços e crie as tabelas:

   ```bash
   docker compose up -d
   docker compose exec app php artisan migrate
   ```

6. Abra <http://localhost:8000> e crie uma conta. O link de confirmação do e-mail chega ao Mailpit (<http://localhost:8025>); sem confirmá-lo, só as configurações da conta ficam disponíveis.

## Endereços

| Serviço | Endereço |
|---|---|
| Aplicação | <http://localhost:8000> |
| Mailpit (e-mails enviados: confirmação de e-mail e recuperação de senha) | <http://localhost:8025> |
| Horizon (filas e jobs) | <http://localhost:8000/horizon> |
| MySQL (para um cliente de banco) | `127.0.0.1:3306`, usuário `scf`, senha `secret`, banco `scf` |

Se alguma porta já estiver em uso, mude-a no `.env` da raiz com `APP_PORT`, `MAILPIT_UI_PORT`, `FORWARD_DB_PORT` ou `VITE_PORT`.

O serviço `vite` recompila o front a cada alteração e atualiza a página no navegador. O `redis` guarda as filas e não fica exposto fora do Docker. O `horizon` executa os jobs e o `scheduler` executa as tarefas agendadas em `routes/console.php`.

O `horizon` tem dois supervisores, um para cada fila (`web/app/Support/Filas.php`), para que uma exportação demorada não atrase os e-mails:

| Supervisor | Filas | Processos | Tempo limite |
|---|---|---|---|
| `supervisor-emails` | `emails` (confirmação e recuperação de senha) e `default` | até 2 | 30 s |
| `supervisor-exportacoes` | `exportacoes` (arquivos CSV) | 1 | 300 s |

O `retry_after` da conexão `redis` é de 360 s: precisa ficar acima do maior tempo limite, ou um job ainda em execução seria entregue de novo a outro processo. Para pausar só as exportações, use `docker compose exec horizon php artisan horizon:pause-supervisor <nome>`, com o nome que `horizon:supervisors` mostra.

As exportações em CSV são geradas pelo `horizon` e gravadas em `web/storage/app/private/exportacoes`, fora da pasta pública. O `scheduler` roda `exportacoes:limpar` a cada 15 minutos e apaga os arquivos com mais de 24 horas.

No ambiente local, o painel do Horizon é livre. Nos demais ambientes, só pessoas logadas com um e-mail listado em `HORIZON_EMAILS` (no `web/.env`, separados por vírgula) o abrem; as outras recebem 403.

O `horizon` carrega o código e o `.env` ao iniciar. Depois de mudar um job, uma notificação, uma tradução ou o `.env`, reinicie-o com `docker compose restart horizon`.

## Acesso

- **Página inicial:** `/` leva ao login; quem já entrou vai para o painel.
- **Confirmação de e-mail:** a conta criada recebe um link válido por 60 minutos. Até confirmar, painel, gastos, categorias, resumo e exportações levam à tela de confirmação; perfil, segurança, exclusão da conta e saída continuam disponíveis. Trocar o e-mail no perfil exige confirmar de novo.
- **Dois fatores:** opcionais, ativados em Configurações > Segurança com um aplicativo autenticador (Google Authenticator, Microsoft Authenticator, 2FAS). A tela pede a senha antes de abrir. Depois de ativos, o login pede o código do aplicativo ou um dos 8 códigos de recuperação, que valem uma vez cada.
- **`APP_KEY`:** o segredo dos dois fatores é gravado criptografado com ela. Trocar a chave invalida os dois fatores de todas as contas.

## Painel e foto de perfil

- **Painel:** depois do login aparece o total do mês, um gráfico de barras com os gastos de cada dia e os 10 últimos gastos. Os filtros de mês e de categoria ficam na URL (`/dashboard?mes=2026-11&categoria=3`). "Ver todos" abre a lista de gastos com o mesmo período e a mesma categoria. Tocar numa barra mostra o valor do dia, e uma tabela oculta descreve o gráfico para leitores de tela.
- **Foto de perfil:** enviada em Configurações > Perfil. Aceita JPG, PNG ou WebP de até 2 MB e de 100 a 5.000 px. A foto é girada conforme a EXIF, recortada no centro e gravada em WebP de 256 × 256 px, sem os metadados da original. Ela aparece no cabeçalho e no menu do usuário; sem foto, aparecem as iniciais.
- **Onde as fotos ficam:** em `web/storage/app/private/avatars/{id do usuário}`, fora da pasta pública. Só o próprio usuário, logado, abre a foto, pela rota `/settings/profile/avatar`. Inclua `web/storage/app/private` no backup: lá também ficam as exportações.
- **Extensões do PHP:** a foto precisa do `gd` (com JPEG, PNG e WebP) e do `exif`, instalados pela imagem do Docker e pela CI.

## Comandos do dia a dia

```bash
docker compose up -d            # subir os serviços
docker compose down             # parar (os dados do MySQL ficam no volume)
docker compose logs -f horizon  # acompanhar os logs de um serviço

docker compose exec app php artisan migrate                      # rodar migrations
docker compose exec app php artisan test                         # rodar todos os testes
docker compose exec app php artisan test --filter=RegistrationTest   # rodar um teste ou uma classe
docker compose exec app composer lint                            # corrigir a formatação do PHP (Pint)
docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G   # análise estática do PHP
docker compose exec vite npm run check                           # formatação e lint do front
docker compose exec vite npm run types:check                     # checagem de tipos do Vue/TypeScript
```

Os testes usam o banco `scf_testing`, separado do banco de desenvolvimento, e se recusam a rodar em um banco cujo nome não termine em `_testing`.

O GitHub Actions roda formatação, lint, tipos, Pint, PHPStan e testes em cada pull request.

### Dados para testar o desempenho

```bash
docker compose exec app php artisan db:seed --class=DesempenhoSeeder
```

Cria o usuário `desempenho@example.test` (senha `password`, e-mail já confirmado) com 10.000 gastos espalhados pelos últimos três anos, para medir a listagem (RNF07). Rodar de novo recria os gastos desse usuário. O seeder não roda em produção.

O painel e a listagem usam o índice `gastos(user_id, data)`. Medição de dezembro de 2026, no ambiente Docker local, com 10.000 gastos (mediana de 5 carregamentos):

| Cenário | Resposta do servidor | Página completa | Troca de categoria |
| --- | --- | --- | --- |
| Gastos espalhados em três anos (224 no mês) | 60 ms | 175 ms | 70 ms |
| Todos os 10.000 no mês atual (pior caso) | 71 ms | 172 ms | 64 ms |

O limite do RNF07 é 2 segundos.

Se essa conta tiver dois fatores ativos, use outra conta para medir. Os dois fatores ficam ativos mesmo quando o seeder roda de novo.

## Problemas comuns

**Os testes dizem que o banco `scf_testing` não existe.** O MySQL só cria esse banco quando o volume é criado pela primeira vez. Para criá-lo sem perder dados:

```bash
docker compose exec -T mysql mysql -uroot -psecret < docker/mysql/init.sql
```

**Erro `GD PHP extension must be installed` ou `exif_read_data` indefinida.** A imagem do Docker foi criada antes da Fase 7. Reconstrua-a e recrie os contêineres:

```bash
docker compose build app vite
docker compose up -d
```

**Quero começar com o banco vazio.** `docker compose down -v` apaga o volume do MySQL. Depois, repita o passo 5 da instalação.
