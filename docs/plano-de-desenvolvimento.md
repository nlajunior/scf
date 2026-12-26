# Plano de Desenvolvimento: Controle de Gastos

| Campo | Valor |
|---|---|
| Versão | 1.1 |
| Data | 25/12/2026 |
| Base | `requisitos-controle-de-gastos.md` (versão 1.4) e `adr-0001-arquitetura.md` (revisão 7) |

## 1. Visão geral

As fases 0 a 5 correspondem às entregas 0 a 5 dos documentos de base. A Fase 6 foi acrescentada neste plano, porque nenhum dos dois documentos trata da publicação.

| Fase | Resultado | Requisitos | Depende de |
|---|---|---|---|
| 0 | Ambiente em Docker com cadastro e login | RF08 a RF10, RF16, RN08 | - |
| 1 | Categorias por usuário | RF06, RF07, RN05, RN06, RN11 | 0 |
| 2 | Gastos por usuário, com categoria | RF01 a RF04, RN01 a RN05, RN07, RN11 | 1 |
| 3 | E-mail pela fila e telas de acesso em português | RF10, RNF05 | 0 |
| 4 | Filtros e relatórios | RF05, RF11, RF12 | 2 |
| 5 | Limites e exportação em CSV | RF13 a RF15, RF17, RN09 a RN12 | 3 e 4 |
| 6 | Sistema publicado | Requisitos não funcionais | 5 |

**Primeira versão utilizável:** ao fim da Fase 2, já é possível registrar e consultar gastos.

## 2. Resultado da análise

A análise encontrou os pontos abaixo. As decisões D01, D02, D04 e D08 foram confirmadas em 26/12/2026 e já constam nos documentos de base. As demais podem ser alteradas até o início da fase indicada.

| ID | Ponto em aberto | Decisão adotada | Fase |
|---|---|---|---|
| D01 | A ADR deixa em aberto a ferramenta de testes | Pest, com um banco MySQL separado para testes | 0 |
| D02 | Com o relógio em UTC, às 21h no Brasil já é o dia seguinte, o que afeta a RN02 | Fuso da aplicação: `America/Fortaleza` | 0 |
| D03 | O starter kit pode trazer recursos fora dos requisitos, como verificação de e-mail e dois fatores | Desativar o que não estiver nos requisitos | 0 |
| D04 | Os requisitos não tratam da exclusão de conta, que o starter kit costuma oferecer | Manter e apagar todos os dados do usuário | 1 e 2 |
| D05 | Não há limite de tamanho para o nome da categoria | De 2 a 50 caracteres | 1 |
| D06 | Não há valor máximo para um gasto | R$ 99.999.999,99, o máximo de `decimal(10,2)` | 2 |
| D07 | Não está definido o aviso quando o gasto é igual ao limite | De 80% a 100%, aviso de proximidade; acima de 100%, limite ultrapassado | 5 |
| D08 | Com o CSV gerado pela fila, falta definir como o usuário recebe o arquivo | Tela de exportações com status e link, disponível por 24 horas | 5 |
| D09 | O ambiente de produção não está definido | Escolher a hospedagem antes da Fase 6 | 6 |

## 3. Regras de trabalho

### 3.1 Fluxo de cada tarefa

1. Criar uma branch a partir da `main`, como `feature/criar-categoria`.
2. Implementar a tarefa e os testes.
3. Abrir um pull request, mesmo trabalhando só, e revisar o próprio código.
4. Integrar à `main` somente com os testes passando.

### 3.2 Definição de pronto

Uma fase só termina quando:

- [ ] Todos os critérios de aceite foram atendidos.
- [ ] Os testes da fase e das fases anteriores passam no GitHub Actions.
- [ ] As telas novas funcionam a partir de 360 px de largura (RNF04).
- [ ] As mensagens de erro das telas novas estão em português, junto ao campo (RNF05).
- [ ] O `README.md` e os documentos refletem o que foi construído.

### 3.3 Tipos de teste

| Tipo | O que verifica | Exemplo |
|---|---|---|
| Unitário | Uma regra isolada, sem banco | Cálculo da faixa de aviso do limite |
| Funcional | Rota, validação, permissão, banco e página Inertia | Usuário cadastra um gasto |
| Manual | Aparência e comportamento no navegador | Tela em 360 px |

A maior parte dos testes será funcional, porque o sistema é formado principalmente por formulários e consultas.

**Identificação:** `CA` indica critério de aceite, `T` indica teste automatizado e `M` indica verificação manual. O primeiro número é o da fase.

---

## Fase 0: Ambiente e acesso

**Objetivo:** subir o projeto com um comando e permitir cadastro, login e recuperação de senha.

**Requisitos:** RF08, RF09, RF10, RF16, RN08, RNF01, RNF02, RNF03

### Tarefas

- [ ] Criar o repositório e a estrutura do monorepo, com os documentos em `docs/`
- [ ] Criar os serviços `nginx`, `app`, `vite`, `mysql` e `mailpit` no `compose.yaml`
- [ ] Instalar o starter kit do Laravel com Vue em `web/`, sem `.git` próprio
- [ ] Configurar MySQL, Mailpit, fuso horário (D02) e `QUEUE_CONNECTION=sync`
- [ ] Desativar os recursos fora dos requisitos (D03)
- [ ] Configurar o Pest com banco MySQL de testes (D01)
- [ ] Criar o fluxo do GitHub Actions
- [ ] Escrever o `README.md` com os passos de instalação

### Critérios de aceite

| ID | Critério | Origem |
|---|---|---|
| CA0.1 | Em uma máquina com Docker, seguir o `README.md` é suficiente para abrir a tela de login | ADR 2.1 |
| CA0.2 | Os dados continuam no banco após parar e subir os contêineres | ADR 3.2 |
| CA0.3 | Um visitante cria a conta com nome, e-mail e senha e entra no sistema | RF08 |
| CA0.4 | Um e-mail já cadastrado é recusado, com o erro junto ao campo | RN08 |
| CA0.5 | O usuário consegue entrar e sair da conta | RF09 |
| CA0.6 | O e-mail de recuperação chega ao Mailpit e permite trocar a senha | RF10 |
| CA0.7 | O arquivo `.env` não está no Git | ADR 5 |
| CA0.8 | O usuário exclui a própria conta somente ao informar a senha correta | RF16, HU07 |

### Testes automatizados

O starter kit já traz testes de autenticação. Reaproveite-os e complete o que faltar.

| ID | Teste | Resultado esperado |
|---|---|---|
| T0.1 | Cadastrar com dados válidos | Conta criada e usuário autenticado |
| T0.2 | Cadastrar com e-mail existente | Erro em `email` e nenhuma conta nova |
| T0.3 | Consultar a senha gravada | Valor diferente do digitado e validado por `Hash::check` |
| T0.4 | Entrar com senha correta e incorreta | Acesso permitido e negado, respectivamente |
| T0.5 | Sair da conta | Sessão encerrada |
| T0.6 | Solicitar e usar o link de recuperação | Notificação enviada e senha alterada |
| T0.7 | Abrir página protegida sem login | Redirecionamento para o login |
| T0.8 | Excluir a conta com senha correta e incorreta | Conta apagada e mantida, respectivamente |

### Verificação manual

- **M0.1:** alterar um componente Vue e ver a mudança no navegador sem recarregar a página.
- **M0.2:** enviar um formulário sem token CSRF e receber erro 419. O Laravel desativa essa proteção durante os testes automatizados.

---

## Fase 1: Categorias

**Objetivo:** permitir que cada usuário organize as próprias categorias.

**Requisitos:** RF06, RF07, RN05, RN06, RN11 | **Histórias:** HU03 e HU04 (parciais)

### Tarefas

- [ ] Criar a migration `categorias`, com índice único em `user_id` e `nome`
- [ ] Criar model, factory, relacionamentos e `CategoriaPolicy`
- [ ] Criar as Actions `CriarCategoria`, `AtualizarCategoria`, `ExcluirCategoria` e `CriarCategoriasIniciais`
- [ ] Chamar `CriarCategoriasIniciais` no cadastro da conta, na mesma transação
- [ ] Criar Form Requests com mensagens em português
- [ ] Criar as páginas Vue de listagem e formulário, com confirmação de exclusão
- [ ] Apagar as categorias ao excluir a conta (D04)

### Critérios de aceite

| ID | Critério | Origem |
|---|---|---|
| CA1.1 | Uma conta nova começa com Alimentação, Moradia, Transporte, Saúde, Lazer e Outros | RF07 |
| CA1.2 | O usuário cadastra, lista, edita e exclui categorias | RF06 |
| CA1.3 | Um nome repetido para o mesmo usuário é recusado, sem diferenciar maiúsculas e minúsculas | RN06 |
| CA1.4 | Dois usuários podem ter categorias com o mesmo nome | RN06 |
| CA1.5 | O usuário não vê nem altera categorias de outra pessoa, mesmo pela URL | RN05, HU03 |
| CA1.6 | Cancelar a exclusão não altera nada | HU04 |
| CA1.7 | Excluir a conta apaga as categorias dela | RN11 |

### Testes automatizados

| ID | Teste | Resultado esperado |
|---|---|---|
| T1.1 | Cadastrar uma conta | Seis categorias iniciais vinculadas a ela |
| T1.2 | Criar, editar e excluir categoria | Banco atualizado em cada operação |
| T1.3 | Criar "lazer" quando já existe "Lazer" | Erro em `nome` |
| T1.4 | Salvar a edição sem mudar o nome | Aceito, sem erro de duplicidade |
| T1.5 | Dois usuários criam "Pets" | Ambas aceitas |
| T1.6 | Listar categorias | Somente as do usuário autenticado |
| T1.7 | Editar e excluir categoria de outro usuário | Resposta 403 e registro inalterado |
| T1.8 | Nome vazio, com 1, 2, 50 e 51 caracteres | Aceitos apenas 2 e 50 |
| T1.9 | Excluir uma conta com categorias | Categorias dela removidas e as de outros usuários mantidas |

### Verificação manual

- **M1.1:** cadastrar, editar e excluir uma categoria em uma tela de 360 px.

---

## Fase 2: Gastos

**Objetivo:** registrar e consultar gastos vinculados a categorias.

**Requisitos:** RF01 a RF04, RN01 a RN05, RN07, RN11, RNF06, RNF08 | **Histórias:** HU01, HU02, HU03 e HU04

### Tarefas

- [ ] Criar a migration `gastos`, com `valor` em `decimal(10,2)` e índice em `user_id` e `data`
- [ ] Configurar a chave estrangeira de `categoria_id` para impedir a exclusão de categorias em uso
- [ ] Criar model, factory, relacionamentos e `GastoPolicy`
- [ ] Criar as Actions `CriarGasto`, `AtualizarGasto` e `ExcluirGasto`
- [ ] Criar Form Requests, verificando se a categoria pertence ao usuário
- [ ] Criar as páginas Vue de listagem paginada e formulário
- [ ] Aceitar valores com vírgula, como `49,90`, e exibir no formato brasileiro
- [ ] Atualizar `ExcluirCategoria` para recusar categorias com gastos
- [ ] Atualizar a exclusão de conta: apagar gastos, categorias e usuário, nessa ordem e na mesma transação

### Critérios de aceite

| ID | Critério | Origem |
|---|---|---|
| CA2.1 | Um gasto válido aparece na lista com uma mensagem de sucesso | RF01, HU01 |
| CA2.2 | Valor zero, negativo ou com mais de duas casas decimais é recusado | RN01 |
| CA2.3 | Data futura é recusada, e a data de hoje é aceita | RN02 |
| CA2.4 | Descrição com menos de 3 ou mais de 255 caracteres é recusada | RN03 |
| CA2.5 | Após um erro, os dados digitados continuam no formulário | HU01 |
| CA2.6 | A lista mostra 15 gastos por página, do mais recente para o mais antigo | RF02 |
| CA2.7 | O usuário edita um gasto, com as mesmas validações do cadastro | RF03 |
| CA2.8 | A exclusão exige confirmação e é definitiva | RF04, HU02 |
| CA2.9 | O usuário não acessa gastos nem usa categorias de outra pessoa | RN04, RN05 |
| CA2.10 | Uma categoria com gastos não é excluída, e o motivo é exibido | RN07, HU04 |
| CA2.11 | Valores aparecem como R$ 1.234,56 e datas como dd/mm/aaaa | RNF06 |
| CA2.12 | Excluir a conta apaga todos os gastos e categorias dela | RN11 |

### Testes automatizados

| ID | Teste | Resultado esperado |
|---|---|---|
| T2.1 | Cadastrar gasto válido | Gravado para o usuário autenticado |
| T2.2 | Valores 0, -1, 0,01, 10,999, 99.999.999,99 e 100.000.000,00 | Aceitos apenas 0,01 e 99.999.999,99 |
| T2.3 | Datas de ontem, hoje e amanhã | Recusada apenas a de amanhã |
| T2.4 | Data de amanhã com o relógio fixado às 22h no Brasil | Recusada, comprovando o fuso (D02) |
| T2.5 | Descrições com 2, 3, 255 e 256 caracteres | Aceitas apenas 3 e 255 |
| T2.6 | Cadastrar com categoria de outro usuário | Erro em `categoria_id` |
| T2.7 | Listar 16 gastos | 15 na primeira página, na ordem correta |
| T2.8 | Editar com dados válidos e inválidos | Alterado e recusado, respectivamente |
| T2.9 | Excluir gasto próprio | Registro removido do banco |
| T2.10 | Abrir, editar e excluir gasto de outro usuário | Resposta 403 e registro inalterado |
| T2.11 | Excluir categoria com e sem gastos | Recusada e removida, respectivamente |
| T2.12 | Gravar e ler `49,90` | Valor retornado como `"49.90"` |
| T2.13 | Excluir uma conta com categorias e gastos | Dados dela removidos e os de outros usuários mantidos |

### Verificação manual

- **M2.1:** provocar um erro de validação e conferir se os campos continuam preenchidos.
- **M2.2:** cancelar uma exclusão e conferir se nada mudou.
- **M2.3:** conferir lista e formulário em uma tela de 360 px.

---

## Fase 3: Filas e telas de acesso

**Objetivo:** enviar o e-mail de recuperação em segundo plano e concluir a tradução das telas de acesso.

**Requisitos:** RF10, RNF05

### Tarefas

- [ ] Adicionar os serviços `redis`, `horizon` e `scheduler`
- [ ] Instalar o Horizon e mudar para `QUEUE_CONNECTION=redis`
- [ ] Criar a notificação de recuperação de senha executada pela fila
- [ ] Definir tentativas e intervalo entre elas para os jobs
- [ ] Agendar o comando `horizon:snapshot`
- [ ] Restringir o painel do Horizon a e-mails autorizados
- [ ] Traduzir telas de acesso, mensagens de validação e e-mails

### Critérios de aceite

| ID | Critério | Origem |
|---|---|---|
| CA3.1 | O e-mail de recuperação é processado pelo Horizon e chega ao Mailpit | RF10, ADR 3.3 |
| CA3.2 | Com o Horizon parado, a tela responde normalmente e o e-mail sai quando ele volta | ADR 3.3 |
| CA3.3 | Um job com falha é repetido e, se continuar falhando, aparece no painel | ADR 2.1 |
| CA3.4 | Fora do ambiente local, só pessoas autorizadas abrem o painel do Horizon | ADR 5 |
| CA3.5 | Telas, erros e e-mails de acesso estão em português | RNF05 |

### Testes automatizados

| ID | Teste | Resultado esperado |
|---|---|---|
| T3.1 | Solicitar recuperação com `Notification::fake` | Notificação enviada ao usuário e configurada para fila |
| T3.2 | Abrir o painel, fora do ambiente local, com e sem autorização | Acesso permitido e resposta 403, respectivamente |
| T3.3 | Enviar o login vazio | Mensagens de erro em português |

### Verificação manual

- **M3.1:** parar o contêiner `horizon`, pedir a recuperação, religá-lo e conferir o Mailpit.
- **M3.2:** conferir se o painel mostra métricas após alguns minutos.
- **M3.3:** percorrer cadastro, login e recuperação procurando textos em inglês.

---

## Fase 4: Filtros e relatórios

**Objetivo:** mostrar quanto foi gasto e em quê.

**Requisitos:** RF05, RF11, RF12, RNF07 | **História:** HU05

### Tarefas

- [ ] Criar os filtros por período e categoria, mantidos na URL e na paginação
- [ ] Criar a consulta do resumo mensal, com as somas feitas pelo banco
- [ ] Criar a página de resumo com seletor de mês
- [ ] Criar um seeder com 10.000 gastos para um usuário
- [ ] Medir a listagem e ajustar os índices, se necessário

### Critérios de aceite

| ID | Critério | Origem |
|---|---|---|
| CA4.1 | O filtro por período inclui a data inicial e a final | RF05, glossário |
| CA4.2 | Período e categoria podem ser usados juntos ou separados | RF05 |
| CA4.3 | Data final anterior à inicial é recusada com uma mensagem | RF05 |
| CA4.4 | Mudar de página mantém o filtro | RF02, RF05 |
| CA4.5 | O resumo abre no mês atual e permite escolher outro mês | RF11 |
| CA4.6 | A soma das categorias é igual ao total do mês | RF12, HU05 |
| CA4.7 | Um mês sem gastos mostra R$ 0,00 e uma mensagem informativa | HU05 |
| CA4.8 | A listagem carrega em até 2 segundos com 10.000 gastos | RNF07 |

### Testes automatizados

| ID | Teste | Resultado esperado |
|---|---|---|
| T4.1 | Filtrar com gastos nas datas-limite e fora delas | Limites incluídos e demais excluídos |
| T4.2 | Filtrar por categoria e pelos dois critérios | Somente gastos correspondentes |
| T4.3 | Filtrar com período invertido | Erro de validação |
| T4.4 | Filtrar com categoria de outro usuário | Nenhum dado de outra pessoa exibido |
| T4.5 | Resumo com gastos no primeiro e no último dia do mês | Ambos somados e meses vizinhos ignorados |
| T4.6 | Somar 0,10 e 0,20 | Total exato de `"0.30"` |
| T4.7 | Comparar total do mês e soma das categorias | Valores iguais |
| T4.8 | Resumo sem gastos | Total `"0.00"` |
| T4.9 | Resumo com gastos de dois usuários | Somente os do usuário autenticado |

### Verificação manual

- **M4.1:** com 10.000 gastos, medir a listagem com e sem filtro na aba Rede do navegador.

---

## Fase 5: Limites e exportação

**Objetivo:** avisar sobre gastos altos e permitir levar os dados para uma planilha.

**Requisitos:** RF13 a RF15, RF17, RN09 a RN12 | **Histórias:** HU06, HU07 (parcial) e HU08

### Tarefas

- [ ] Criar a migration que adiciona `limite_mensal`, opcional, em `categorias`
- [ ] Permitir definir, alterar e remover o limite na tela de categorias
- [ ] Criar a regra que calcula a faixa de aviso (D07)
- [ ] Exibir os avisos no resumo do mês e após salvar um gasto
- [ ] Criar a tabela `exportacoes`, com usuário, filtros, status e caminho do arquivo
- [ ] Criar o job que gera o CSV em armazenamento privado
- [ ] Criar a tela de exportações, com status e link (D08)
- [ ] Agendar a remoção dos arquivos após 24 horas
- [ ] Incluir registros e arquivos exportados na exclusão de conta

### Critérios de aceite

| ID | Critério | Origem |
|---|---|---|
| CA5.1 | O limite é opcional e, quando informado, deve ser maior que zero | RF13, RN09 |
| CA5.2 | O limite vale para todos os meses até ser alterado | RN09 |
| CA5.3 | Com limite de R$ 500,00, o total de R$ 400,00 gera aviso de proximidade | RF14, HU06 |
| CA5.4 | Com limite de R$ 500,00, o total de R$ 500,01 gera aviso de limite ultrapassado | RF14, HU06 |
| CA5.5 | Ultrapassar o limite não impede salvar o gasto | RN10 |
| CA5.6 | O CSV contém todos os gastos do filtro atual, e não só os da página aberta | RF15 |
| CA5.7 | O CSV abre com acentos e colunas corretos em um programa de planilhas | RF15 |
| CA5.8 | O usuário só baixa os próprios arquivos | RN05, RN12 |
| CA5.9 | A tela de exportações mostra o status: em processamento, concluída ou com falha | RF17, HU08 |
| CA5.10 | O arquivo deixa de estar disponível após 24 horas | RN12 |
| CA5.11 | Excluir a conta apaga as exportações e os arquivos dela | RN11 |

### Testes automatizados

| ID | Teste | Resultado esperado |
|---|---|---|
| T5.1 | Limite vazio, 0, -1 e 500 | Aceitos apenas vazio e 500 |
| T5.2 | Totais de 399,99, 400,00, 500,00 e 500,01 para limite de 500,00 | Sem aviso, proximidade, proximidade e ultrapassado |
| T5.3 | Categoria sem limite | Nenhum aviso |
| T5.4 | Gastos de outro mês | Não contam para o aviso |
| T5.5 | Salvar gasto que ultrapassa o limite | Gasto gravado e aviso exibido |
| T5.6 | Solicitar exportação com `Queue::fake` | Job enviado com os filtros corretos |
| T5.7 | Executar o job com 20 gastos no filtro | Arquivo com cabeçalho e 20 linhas |
| T5.8 | Executar o mesmo job duas vezes | Um único arquivo, sem linhas repetidas |
| T5.9 | Exportar descrição iniciada por `=` | Conteúdo tratado como texto, e não como fórmula |
| T5.10 | Baixar arquivo de outro usuário | Resposta 403 |
| T5.11 | Executar a limpeza após 24 horas | Arquivo removido e link indisponível |
| T5.12 | Concluir uma exportação e simular a falha de outra | Status "concluída" e "com falha", respectivamente |
| T5.13 | Excluir uma conta com exportações | Registros e arquivos removidos |

### Verificação manual

- **M5.1:** abrir o CSV no Excel ou LibreOffice e conferir acentos, datas e valores.
- **M5.2:** acompanhar o job de exportação no painel do Horizon.

---

## Fase 6: Publicação

**Objetivo:** colocar o sistema no ar com segurança.

**Requisitos:** RNF01 a RNF09

**Antes de começar:** definir a hospedagem (D09), o domínio e o serviço de e-mail.

### Tarefas

- [ ] Criar as imagens de produção, com o front já compilado e sem o serviço `vite`
- [ ] Configurar HTTPS, `APP_ENV=production` e `APP_DEBUG=false`
- [ ] Manter MySQL e Redis fora do acesso público
- [ ] Configurar um serviço real de envio de e-mail
- [ ] Configurar o backup do MySQL e testar a restauração
- [ ] Documentar a publicação, incluindo migrations e `php artisan horizon:terminate`
- [ ] Documentar como voltar à versão anterior

### Critérios de aceite

| ID | Critério | Origem |
|---|---|---|
| CA6.1 | O sistema abre somente por HTTPS | RNF01 a RNF03 (reforço) |
| CA6.2 | Um erro inesperado não mostra detalhes internos ao usuário | Boa prática |
| CA6.3 | As portas do MySQL e do Redis não respondem pela internet | ADR 5 |
| CA6.4 | O e-mail de recuperação chega a uma caixa de entrada real | RF10 |
| CA6.5 | Um backup foi restaurado com sucesso em outro banco | Boa prática |
| CA6.6 | Após uma publicação, os jobs usam o código novo | ADR 7 |

### Testes

- **T6.1:** todos os testes automatizados passam no GitHub Actions antes da publicação.
- **M6.1:** em produção, percorrer cadastro, login, categoria, gasto, resumo, exportação e exclusão da conta de teste.
- **M6.2:** verificar de fora do servidor se apenas as portas necessárias respondem.

---

## 4. Rastreabilidade

### 4.1 Requisitos funcionais

| Requisito | Fase | Critérios | Testes |
|---|---|---|---|
| RF01 | 2 | CA2.1 a CA2.5 | T2.1 a T2.6 |
| RF02 | 2 | CA2.6 | T2.7 |
| RF03 | 2 | CA2.7 | T2.8 |
| RF04 | 2 | CA2.8 | T2.9, M2.2 |
| RF05 | 4 | CA4.1 a CA4.4 | T4.1 a T4.4 |
| RF06 | 1 | CA1.2 | T1.2, T1.8 |
| RF07 | 1 | CA1.1 | T1.1 |
| RF08 | 0 | CA0.3 | T0.1 |
| RF09 | 0 | CA0.5 | T0.4, T0.5 |
| RF10 | 0, 3 e 6 | CA0.6, CA3.1, CA6.4 | T0.6, T3.1 |
| RF11 | 4 | CA4.5, CA4.7 | T4.5, T4.8 |
| RF12 | 4 | CA4.6 | T4.7 |
| RF13 | 5 | CA5.1 | T5.1 |
| RF14 | 5 | CA5.3, CA5.4 | T5.2 a T5.4 |
| RF15 | 5 | CA5.6, CA5.7 | T5.6 a T5.9 |
| RF16 | 0 | CA0.8 | T0.8 |
| RF17 | 5 | CA5.9 | T5.6, T5.12 |

### 4.2 Regras de negócio

| Regra | Fase | Testes |
|---|---|---|
| RN01 | 2 | T2.2 |
| RN02 | 2 | T2.3, T2.4 |
| RN03 | 2 | T2.5 |
| RN04 | 2 | T2.1, T2.6 |
| RN05 | 1, 2, 4 e 5 | T1.6, T1.7, T2.10, T4.4, T4.9, T5.10 |
| RN06 | 1 | T1.3 a T1.5 |
| RN07 | 2 | T2.11 |
| RN08 | 0 | T0.2 |
| RN09 | 5 | T5.1 |
| RN10 | 5 | T5.5 |
| RN11 | 1, 2 e 5 | T1.9, T2.13, T5.13 |
| RN12 | 5 | T5.10, T5.11 |

### 4.3 Requisitos não funcionais

| Requisito | Como é verificado |
|---|---|
| RNF01 | T0.3 |
| RNF02 | M0.2 |
| RNF03 | Testes funcionais de validação, que não passam pelo navegador |
| RNF04 | Definição de pronto, M1.1, M2.3 |
| RNF05 | Definição de pronto, T3.3, M3.3 |
| RNF06 | CA2.11, na revisão das telas |
| RNF07 | M4.1 |
| RNF08 | T2.12, T4.6 |
| RNF09 | T6.1 e tabela 4.1 |

## 5. Riscos

| Risco | Fase | Como reduzir |
|---|---|---|
| Demorar demais na configuração do Docker | 0 | Subir um serviço por vez e testar antes de adicionar o próximo |
| Contêiner `vite` não encontrar o PHP | 0 | Usar uma imagem com Node e PHP, como previsto na ADR |
| Esquecer o filtro por usuário em uma consulta | 1 a 5 | Partir sempre do relacionamento, como `$user->gastos()`, e testar com dois usuários |
| Lógica de negócio voltar para os controllers | 1 a 5 | Revisar no pull request se o controller apenas chama uma Action |
| Começar uma fase com a anterior incompleta | Todas | Aplicar a definição de pronto |
