# ADR 0002: Verificação de e-mail, dois fatores, painel com gráfico, filas separadas e foto de perfil

| Campo | Valor |
|---|---|
| Data | 26/12/2026 |
| Status | Aceita em 26/12/2026 |
| Projeto | Controle de Gastos |
| Complementa | ADR 0001, revisão 7 |
| Documentos relacionados | `requisitos-controle-de-gastos.md` (versão 1.5) e `plano-de-desenvolvimento.md` (versão 1.2) |

## 1. Contexto

As entregas 0 a 5 foram apresentadas e aprovadas pelo cliente em 26/12/2026. Na apresentação, o cliente pediu:

1. Autenticação em dois fatores.
2. Verificação de e-mail.
3. Um painel com o gráfico dos gastos do mês atual, a lista dos últimos gastos abaixo dele e filtros.
4. Que a rota `/` leve direto à tela de login.
5. Que a fila de exportação fique separada da fila de envio de e-mails.
6. Uma foto de perfil (avatar), exibida no cabeçalho.

Os itens 1 e 2 revertem a decisão D03 do plano, que removeu esses recursos do starter kit (commit `cff8400`). Os itens 3, 5 e 6 trazem decisões técnicas novas: uma biblioteca de gráficos, a divisão das filas no Horizon e o armazenamento e tratamento de imagens enviadas pelo usuário.

A ADR 0001 determina que, depois do início do desenvolvimento, mudanças de arquitetura geram uma nova ADR. Esta ADR não substitui a 0001: as decisões dela continuam valendo, com os acréscimos abaixo.

## 2. Decisão

### 2.1 Verificação de e-mail

| Tema | Decisão |
|---|---|
| Recurso | `Features::emailVerification()` do Fortify, e `User` implementa `MustVerifyEmail` |
| Proteção | As rotas do domínio (painel, gastos, categorias, resumo e exportações) passam a usar o middleware `verified`. Perfil, segurança, exclusão de conta e saída continuam só com `auth`, para que um usuário com o e-mail errado consiga corrigi-lo ou excluir a conta |
| Notificação | `App\Notifications\VerificarEmail`, que estende a `VerifyEmail` do Laravel e implementa `ShouldQueue`, com `afterCommit` e texto em português, no mesmo padrão da `RedefinirSenha` |
| Troca de e-mail | Alterar o e-mail no perfil zera `email_verified_at` e envia um novo link |
| Ponto de partida | As telas e os testes removidos no commit `cff8400` são recuperados com `git show`, traduzidos e ajustados. As passkeys continuam fora |

### 2.2 Autenticação em dois fatores

| Tema | Decisão |
|---|---|
| Recurso | `Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])` do Fortify, com o trait `TwoFactorAuthenticatable` em `User` |
| Método | TOTP com aplicativo autenticador (QR code ou chave manual), mais 8 códigos de recuperação de uso único. Não há SMS nem código por e-mail |
| Adesão | Opcional, ativada pelo usuário na tela de segurança (D10 do plano) |
| Dados | Migration com `two_factor_secret`, `two_factor_recovery_codes` e `two_factor_confirmed_at` em `users`. O Fortify grava o segredo e os códigos criptografados com a `APP_KEY` |
| Limite de tentativas | O limitador `two-factor` do Fortify, de 5 tentativas por minuto por sessão |
| Dados no navegador | `auth.user`, compartilhado pelo `HandleInertiaRequests`, deixa de enviar o model inteiro e passa a enviar só `id`, `name`, `email`, `email_verified_at` e `avatar`. Hoje o model vai inteiro, protegido apenas pelo `#[Hidden]`; com os dois fatores, um esquecimento ali exporia o segredo |

### 2.3 Rota inicial

`/` deixa de renderizar a página `Welcome` e redireciona para `login`. Um usuário autenticado que chega ao login já é enviado pelo middleware `guest` para o `home` do Fortify (`/dashboard`). A página `Welcome.vue` é removida, o que encerra a issue #90.

### 2.4 Painel

| Tema | Decisão |
|---|---|
| Rota | Continua `/dashboard`, com o nome `dashboard`, porque é o `home` do Fortify e já é usada no menu. A tela se chama "Painel" |
| Camadas | `DashboardController` curto, `PainelRequest` para os filtros (`mes` em `aaaa-mm` e `categoria` do usuário) e duas Actions: `GastosPorDia`, com a soma agrupada por `data` feita pelo banco, e `UltimosGastosDoMes`, que reaproveita `FiltrarGastos` |
| Props | Os dias do mês com o total como texto decimal (`"45.90"`), dias sem gastos preenchidos com `"0.00"` no PHP, o total do mês, os 10 últimos gastos (só os campos exibidos) e as categorias para o filtro |
| Gráfico | Barras verticais com o total de cada dia (D12 do plano) |
| Biblioteca | **Chart.js 4** com **vue-chartjs**, registrando só os componentes usados (`BarController`, `BarElement`, `CategoryScale`, `LinearScale` e `Tooltip`) |
| Dinheiro | O valor só é convertido para número na hora de desenhar a barra. Rótulos, tooltip e totais usam o texto decimal e as funções de `lib/formatacao.ts` |
| Acessibilidade | O `<canvas>` recebe um `aria-label` com o resumo do mês, e há uma tabela com os dias e valores para leitores de tela (RNF11) |
| Desempenho | A consulta usa o índice existente em `gastos(user_id, data)`. As páginas do Inertia já são carregadas sob demanda, então o Chart.js só é baixado no painel |

### 2.5 Filas separadas

| Fila | O que executa | Supervisor do Horizon |
|---|---|---|
| `emails` | `RedefinirSenha`, `VerificarEmail` e futuras notificações por e-mail | `supervisor-emails`: filas `emails` e `default`, até 2 processos, `timeout` de 30 s |
| `exportacoes` | `GerarExportacaoCsv` | `supervisor-exportacoes`: fila `exportacoes`, 1 processo, `timeout` de 300 s e 256 MB de memória |
| `default` | Jobs sem fila definida | Atendida pelo `supervisor-emails`, com prioridade menor que `emails` |

- As notificações definem a fila com `viaQueues(['mail' => 'emails'])`, e o job com `onQueue('exportacoes')`. O nome das filas fica em um só lugar (`App\Support\Filas`), para não repetir texto solto.
- O `retry_after` da conexão `redis` passa de 90 s para 360 s (`REDIS_QUEUE_RETRY_AFTER`). Ele precisa ser maior que o maior `timeout`; senão, o Redis libera para outro processo uma exportação que ainda está rodando.
- Os dois supervisores rodam no mesmo contêiner `horizon`. Não há serviço novo no Docker Compose.
- `waits` do Horizon passa a ter um alerta por fila: 30 s para `emails` e 300 s para `exportacoes`.

### 2.6 Foto de perfil

| Tema | Decisão |
|---|---|
| Armazenamento | Disco privado `local`, em `avatars/{user_id}/{uuid}.webp`. A coluna `users.avatar` guarda o caminho. Um nome novo a cada troca evita que o navegador mostre a foto antiga do cache |
| Entrega | Rota `GET /settings/profile/avatar`, com `auth`, que devolve o arquivo do usuário autenticado com `Cache-Control: private, max-age=86400`. Não recebe id, então não há como pedir a foto de outra pessoa (RN05). A URL enviada ao front inclui o nome do arquivo como versão |
| Validação | `AvatarRequest`: `image`, `mimes:jpg,jpeg,png,webp`, `max:2048` e `dimensions` de 100 a 5.000 px (RN18), com mensagens em português. O limite de 5.000 px evita que uma imagem pequena em bytes ocupe centenas de MB de memória ao ser aberta |
| Tratamento | **Intervention Image 3** com o driver **GD**, de forma síncrona: corrige a rotação pela orientação EXIF, recorta em quadrado pelo centro, reduz para 256 × 256 px e grava em WebP com qualidade 85. A nova gravação descarta todos os metadados, inclusive a localização (RN19) |
| Camadas | Actions `AtualizarAvatar` e `RemoverAvatar`, chamadas pelo `ProfileController`. O arquivo anterior é apagado em `DB::afterCommit()` |
| Infraestrutura | A imagem PHP passa a instalar as extensões `gd` (com JPEG, PNG e WebP) e `exif`, e a CI as inclui no `setup-php` |
| Exibição | Um menu do usuário à direita do `AppSidebarHeader`, com o avatar e as opções de configurações e sair. O `UserInfo.vue` do starter kit já mostra `user.avatar` e cai para as iniciais quando ele é nulo |
| Exclusão de conta | `ExcluirConta` apaga a pasta `avatars/{user_id}` após o commit, junto com a de exportações |

## 3. Impacto na ADR 0001

| Seção da ADR 0001 | O que muda |
|---|---|
| 2.1, Início do projeto | O starter kit volta a ter verificação de e-mail e dois fatores. Passkeys continuam removidas |
| 2.3, Estrutura do monorepo | `docs/adr/` passa a ter também `adr-0002-acesso-painel-e-filas.md` |
| 3.2, Serviços | Nenhum serviço novo. O `horizon` passa a ter dois supervisores |
| 3.3, Uso das filas | A tabela ganha a coluna da fila: o e-mail de recuperação e o de verificação vão para `emails`, e o CSV para `exportacoes` |
| 5, regra 1 | Os dados do usuário compartilhados com todas as páginas (`auth.user`) passam a ter campos explícitos |
| 5, regra 8 | A exclusão de conta já apaga exportações, gastos, categorias e usuário, nessa ordem, desde a Entrega 5. As colunas de dois fatores ficam em `users` e saem com o usuário, e a pasta da foto de perfil é removida após o commit |
| 5, novas regras | O nome da fila de cada job ou notificação é definido no código e testado. O `timeout` de um supervisor nunca passa do `retry_after` da conexão |

## 4. Alternativas consideradas

| Alternativa | Vantagem | Por que não foi escolhida |
|---|---|---|
| Implementar verificação e dois fatores sem o Fortify | Controle total das telas e regras | O Fortify já está instalado, é mantido pelo Laravel e o starter kit traz telas e testes prontos |
| Dois fatores obrigatórios para todos | Mais segurança | Aumenta o atrito no cadastro de um sistema pessoal. Pode ser revisto com o cliente (D10) |
| Segundo fator por e-mail ou SMS | Não exige aplicativo | SMS tem custo e é menos seguro. O código por e-mail depende da mesma caixa usada na recuperação de senha |
| Gráfico em SVG próprio | Nenhuma dependência nova | Tooltip, escala, responsividade e acessibilidade teriam de ser escritos e testados à mão |
| Componentes de gráfico do shadcn-vue (Unovis) | Mesmo visual do starter kit | Menos documentação e comunidade que o Chart.js, e mais pacotes para um único gráfico |
| ApexCharts ou ECharts | Muitos tipos de gráfico prontos | Pacotes bem maiores que o Chart.js, para um gráfico de barras |
| Um contêiner do Horizon por fila | Isolamento total entre os workers | Mais serviços para manter. Os supervisores do Horizon já separam processos, tentativas e tempo limite |
| Só dar prioridade à fila `emails` em um supervisor | Configuração menor | Um job de exportação demorado ainda ocuparia o único processo, e o e-mail esperaria o fim dele |
| Foto no disco público, com `storage:link` | Servida direto pelo Nginx, sem passar pelo PHP | Qualquer pessoa com o endereço veria a foto, o que contraria a RN05 |
| Gravatar | Nenhum upload nem arquivo para guardar | Envia o hash do e-mail a um serviço externo e não deixa o usuário escolher a foto aqui |
| Spatie Media Library | Conversões e coleções prontas | Uma tabela e um pacote grandes para uma única imagem por usuário |
| Foto como blob no MySQL | Backup junto com os dados | Aumenta o banco e cada página carregaria a imagem pelo PHP sem cache de arquivo |
| Tratar a foto na fila | Resposta do upload mais rápida | Uma imagem de 256 px é processada em fração de segundo, e o usuário espera ver a foto ao salvar |

## 5. Consequências

### Positivas

- A recuperação de senha passa a depender de um e-mail confirmado.
- Uma senha vazada não basta para entrar em contas com dois fatores.
- O usuário vê o andamento do mês logo após entrar.
- Uma exportação demorada não atrasa o e-mail de verificação nem o de recuperação.
- O usuário reconhece a própria conta pela foto, sem que ela fique pública ou carregue a localização de onde foi tirada.

### Negativas

- O sistema passa a depender do envio de e-mails para liberar o uso: um problema no serviço de e-mail impede novos cadastros de usar o sistema.
- Uma dependência nova no front (Chart.js e vue-chartjs) e outra no back (Intervention Image), além de duas extensões PHP.
- As fotos passam a ocupar o armazenamento privado, que precisa entrar no backup da publicação.
- Mais telas de acesso para traduzir e testar.

### Riscos

| Risco | Como reduzir |
|---|---|
| Trocar ou perder a `APP_KEY` invalida os segredos de dois fatores | Guardar a `APP_KEY` junto ao backup e documentar na publicação que ela não pode ser trocada sem desativar os dois fatores |
| Usuário perde o celular e os códigos de recuperação | Sem suporte automático nesta versão. Documentar o procedimento manual, que limpa as colunas de dois fatores pelo terminal após confirmar a identidade |
| E-mail de verificação cai no spam | Na publicação, configurar SPF, DKIM e DMARC no serviço de e-mail |
| `retry_after` menor que o `timeout` gera exportações em dobro | O job já é idempotente (Entrega 5), e um teste confere a configuração |
| Arquivo enviado disfarçado de imagem | A regra `image` confere o conteúdo, e a foto é decodificada e gravada de novo em WebP: o arquivo original nunca é guardado nem servido |
| Fotos perdidas em um problema no servidor | Incluir `storage/app/private` no backup da Fase 8 |
| Contas de desenvolvimento ficam bloqueadas ao ativar a verificação | O sistema ainda não foi publicado. As factories criam usuários verificados, e as contas de desenvolvimento podem ser verificadas pelo Mailpit |

## 6. Quando rever esta decisão

- Se o cliente exigir os dois fatores para todos os usuários.
- Se o painel precisar de outros tipos de gráfico, o que pode justificar outra biblioteca.
- Se surgir um terceiro tipo de job demorado, o que pode pedir outro supervisor.
- Se o aplicativo de celular for aprovado: a API precisará tratar a verificação de e-mail e os dois fatores no login por token.
