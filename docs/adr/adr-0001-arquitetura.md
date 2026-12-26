# ADR 0001: Laravel com Inertia e Vue.js, MySQL, Redis e Docker

| Campo | Valor |
|---|---|
| Data | 25/12/2026 |
| Status | Aceita (as decisões da seção 2.2 ainda são propostas). Complementada pela ADR 0002 |
| Projeto | Controle de Gastos |
| Documentos relacionados | `requisitos-controle-de-gastos.md`, `plano-de-desenvolvimento.md` e `adr-0002-acesso-painel-e-filas.md` |

**Histórico de revisões**

| Revisão | Mudança |
|---|---|
| 1 | Versão inicial: API Laravel e front Vue.js separados |
| 2 | Monorepo passou de proposta a decisão definida |
| 3 | Inertia substitui a API separada; arquitetura preparada para um possível app de celular |
| 4 | Starter kit e classes Action passaram de proposta a decisão definida; plano de entregas alinhado ao documento de requisitos |
| 5 | Categorias passam a ser entregues antes dos gastos |
| 6 | Categorias iniciais antecipadas da Entrega 5 para a Entrega 1 |
| 7 | Definidos: Pest com MySQL de testes, fuso horário, exclusão de conta e entrega do CSV |

As revisões foram feitas neste mesmo arquivo porque o desenvolvimento ainda não começou. Depois do início, mudanças de arquitetura devem gerar uma nova ADR.

A ADR 0002 (26/12/2026) acrescenta verificação de e-mail, dois fatores, o painel com gráfico e a separação das filas. Onde as duas tratam do mesmo tema, vale a ADR 0002.

## 1. Contexto

O sistema permite que cada usuário registre os próprios gastos, organize-os por categoria e consulte relatórios.

Três fatores orientam a decisão:

- **Entrega:** uma pessoa desenvolve o projeto, e manter duas aplicações desde o início atrasaria as primeiras funcionalidades.
- **Aprendizado:** o projeto deve praticar Laravel, Vue.js, filas e contêineres.
- **Futuro:** poderá existir um aplicativo de celular. Ele ainda não é um requisito, mas a arquitetura não deve dificultar sua criação.

## 2. Decisão

### 2.1 Decisões definidas

| Tema | Decisão |
|---|---|
| Aplicação web | Laravel com Inertia e Vue.js, em uma única aplicação |
| Início do projeto | Starter kit oficial do Laravel com Vue, que já traz Inertia, Vite e as telas de cadastro, login e recuperação de senha |
| Login na web | Sessão do Laravel, padrão do starter kit |
| Lógica de negócio | Classes Action, como `CriarGasto`, para que a web e a futura API usem o mesmo código |
| Aplicativo de celular | Fora do escopo atual. Se for aprovado, consumirá uma API criada na mesma aplicação Laravel |
| Banco de dados | MySQL |
| Filas | Redis como driver, com Laravel Horizon para executar e monitorar os workers |
| Ambiente | Todos os serviços executados em Docker, orquestrados com Docker Compose |
| Repositório | Monorepo, com espaço para a aplicação web e o futuro aplicativo |
| Testes | Pest, com um banco MySQL separado para testes, igual ao usado pela aplicação |
| Fuso horário | `America/Fortaleza`, para que datas como a do gasto (RN02) sigam o dia no Brasil, e não o UTC |
| Exclusão de conta | Recurso do starter kit mantido, com uma Action que apaga todos os dados do usuário (RN11) |
| Exportação em CSV | Gerada pela fila, salva em armazenamento privado e entregue em uma tela com status e link válido por 24 horas (RN12) |

### 2.2 Decisões complementares (propostas)

| Tema | Proposta | Motivo |
|---|---|---|
| Login no aplicativo | Token do Laravel Sanctum, somente quando o aplicativo existir | É adequado para apps nativos e convive com a sessão da web |

Vue Router não será usado, pois as rotas ficam no Laravel. Pinia só entra se surgir estado compartilhado que as props do Inertia não resolvam.

### 2.3 Estrutura do monorepo

```text
controle-de-gastos/
├── web/                          # Aplicação Laravel
│   ├── app/
│   │   ├── Actions/              # Lógica de negócio reutilizável
│   │   ├── Http/Controllers/     # Controllers das páginas Inertia
│   │   ├── Http/Requests/        # Validação
│   │   ├── Models/
│   │   └── Policies/             # Permissões
│   ├── resources/js/             # Páginas e componentes Vue
│   └── routes/web.php
├── docker/                       # Dockerfiles e configuração do Nginx
├── docs/
│   ├── requisitos-controle-de-gastos.md
│   ├── plano-de-desenvolvimento.md
│   └── adr/
│       └── adr-0001-arquitetura.md
├── .github/workflows/            # Testes automáticos
├── compose.yaml
├── .gitignore
└── README.md
```

A pasta `mobile/` será criada na raiz somente se o aplicativo for aprovado. Há um único repositório Git, na raiz: `web/` não deve ter `.git` próprio.

## 3. Visão geral

As linhas tracejadas representam o que só existirá com o aplicativo.

```mermaid
flowchart LR
    U[Navegador com Vue] -->|Inertia| N[Nginx]
    C[App de celular] -.->|JSON em /api/v1| N
    N --> W[Controllers web]
    N -.-> P[Controllers da API]
    W --> S[Actions e Policies]
    P -.-> S
    S --> M[(MySQL)]
    S -->|envia jobs| R[(Redis)]
    R --> H[Horizon]
    H --> M
```

### 3.1 Como o Inertia funciona aqui

1. O navegador acessa uma rota do Laravel, como `/gastos`.
2. O controller busca os dados e indica a página Vue: `Inertia::render('Gastos/Index', [...])`.
3. A página recebe os dados como props.
4. Nas navegações seguintes, o Inertia troca apenas a página e os dados, sem recarregar tudo.

O front continua em Vue, mas não é preciso criar uma API para ele.

### 3.2 Serviços no Docker Compose

| Serviço | Função | Observação |
|---|---|---|
| `nginx` | Recebe as requisições HTTP | Encaminha para o serviço `app` |
| `app` | Executa o Laravel com PHP-FPM | |
| `vite` | Compila o Vue e atualiza a tela durante o desenvolvimento | Em produção, dá lugar aos arquivos gerados no build |
| `horizon` | Executa `php artisan horizon` | Usa a mesma imagem do `app`, com a extensão `pcntl` |
| `scheduler` | Executa `php artisan schedule:work` | Necessário para as métricas do Horizon (`horizon:snapshot`) |
| `mysql` | Banco de dados | Com volume, para não perder os dados |
| `redis` | Armazena as filas | Com volume, para não perder os jobs pendentes |
| `mailpit` | Captura os e-mails enviados | Somente em desenvolvimento |

### 3.3 Uso das filas

| Job | Requisito | Entrega |
|---|---|---|
| Enviar e-mail de recuperação de senha | RF10 | 3 |
| Gerar o arquivo CSV de gastos | RF15 e RF17 | 5 |

O CRUD de gastos continua síncrono, porque o usuário precisa da resposta imediatamente.

A remoção dos arquivos CSV após 24 horas é uma tarefa agendada, executada pelo serviço `scheduler`.

## 4. Preparação para o aplicativo

### 4.1 O que fazer desde já

1. **Controllers curtos:** recebem a requisição, chamam uma Action e devolvem a resposta.
2. **Regras fora do controller e do Vue:** a lógica fica nas Actions, que não conhecem Inertia nem HTTP.
3. **Permissões em Policies:** a mesma regra protege a web e a futura API (RN05).
4. **Validação no servidor:** as regras ficam em Form Requests, que a API poderá reutilizar.

### 4.2 O que não fazer agora

- Criar rotas em `/api/v1`, API Resources ou tokens sem ninguém para consumi-los.
- Criar a pasta `mobile/` ou escolher a tecnologia do aplicativo.

### 4.3 O que será feito se o aplicativo for aprovado

1. Criar uma nova ADR com a tecnologia do aplicativo.
2. Habilitar o Sanctum com tokens.
3. Criar as rotas `/api/v1` e seus controllers, chamando as Actions existentes.
4. Formatar as respostas com API Resources.
5. Criar a pasta `mobile/`.

A aplicação web continuará usando Inertia e não precisará ser reescrita.

## 5. Regras de implementação

1. As props do Inertia ficam visíveis no navegador. Enviar somente os campos necessários, nunca o model inteiro com dados sensíveis.
2. Valores monetários são enviados como texto decimal, por exemplo `"49.90"`, para evitar erros de ponto flutuante (RNF08). A formatação em R$ fica no Vue.
3. Os jobs devem ser idempotentes: executar duas vezes não pode gerar resultado incorreto.
4. Jobs que dependem de dados recém-gravados só são enviados após o commit da transação.
5. O painel do Horizon deve ter acesso restrito fora do ambiente local.
6. Senhas e chaves ficam no `.env`, fora do Git. O repositório contém apenas o `.env.example`.
7. MySQL e Redis não devem ficar expostos à internet em produção.
8. A exclusão de conta apaga gastos, categorias e usuário, nessa ordem e na mesma transação, porque a chave estrangeira impede excluir categorias com gastos. Os arquivos exportados são removidos após o commit.

## 6. Alternativas consideradas

| Alternativa | Vantagem | Por que não foi escolhida |
|---|---|---|
| API Laravel e front Vue separados | A API já estaria pronta para o aplicativo | Exige duas aplicações, CORS e contrato de API antes de haver necessidade |
| Inertia e API completa desde o início | Aplicativo poderia começar a qualquer momento | Dobra rotas e testes para um consumidor que talvez não exista |
| Laravel com Blade | Menos JavaScript | Não pratica Vue.js |
| SQLite | Dispensa servidor de banco | Menos próximo de um ambiente de produção comum |
| Fila no próprio MySQL | Um serviço a menos | O Horizon funciona apenas com Redis |
| Instalação local, sem Docker | Início mais rápido | O ambiente varia entre máquinas |

## 7. Consequências

### Positivas

- Há uma só aplicação para configurar, testar e publicar.
- Login, validação e proteção contra CSRF usam os recursos padrão do Laravel, sem CORS.
- O front usa Vue sem exigir uma API.
- O aplicativo poderá reaproveitar regras, validação e permissões.

### Negativas

- A API para o aplicativo ainda terá de ser criada.
- O front depende do Laravel e não pode ser publicado sozinho.
- O projeto deixa de praticar, por enquanto, a construção e o consumo de uma API.
- Enquanto só existir `web/`, o monorepo traz pouco ganho.
- Horizon, Redis e Docker acrescentam complexidade além do que os requisitos exigem.

### Riscos

| Risco | Como reduzir |
|---|---|
| Regras de negócio nos controllers, dificultando a futura API | Seguir a seção 4.1 e revisar a cada entrega |
| Gastar tempo demais com infraestrutura | Adicionar os serviços aos poucos, conforme a seção 8 |
| Contêiner `vite` falhar por não encontrar o PHP, caso o starter kit gere rotas com o Wayfinder | Usar no `vite` uma imagem com Node e PHP |
| Jobs executando código antigo após uma publicação | Executar `php artisan horizon:terminate` a cada deploy e deixar o Docker reiniciar o contêiner |

## 8. Impacto no plano de entregas

O starter kit antecipa o login. Por isso, categorias e gastos já nascem ligados a um usuário. As categorias vêm antes dos gastos, para que `gastos` seja criada com `categoria_id` obrigatório. O plano detalhado, com as regras de negócio de cada entrega, está na seção 8 do documento de requisitos.

| Entrega | Conteúdo | Serviços novos |
|---|---|---|
| 0 (nova) | Monorepo, Docker e starter kit, com cadastro, login, recuperação de senha e exclusão de conta funcionando (RF08 a RF10, RF16) | `nginx`, `app`, `vite`, `mysql`, `mailpit` |
| 1 | CRUD de categorias por usuário, com Policy, e categorias iniciais (RF06, RF07, RN05) | Nenhum |
| 2 | CRUD de gastos por usuário, vinculados a uma categoria, com Policy (RF01 a RF04, RN05) | Nenhum |
| 3 | Filas, com o e-mail de recuperação de senha como primeiro job, e telas de acesso em português | `redis`, `horizon`, `scheduler` |
| 4 | Filtros e relatórios (RF05, RF11 e RF12) | Nenhum |
| 5 | Limites e exportação em CSV pela fila (RF13 a RF15, RF17) | Nenhum |

## 9. Quando rever esta decisão

- Se o aplicativo de celular for aprovado.
- Se outro sistema precisar acessar os dados, o que também exigirá uma API.
- Se o front precisar ser publicado separadamente do Laravel.
- Se as decisões da seção 2.2 forem alteradas durante a validação.
