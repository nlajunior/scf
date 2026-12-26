# Plano de Desenvolvimento: Controle de Gastos

| Campo | Valor |
|---|---|
| Versão | 1.2 |
| Data | 26/12/2026 |
| Base | `requisitos-controle-de-gastos.md` (versão 1.5), `adr-0001-arquitetura.md` (revisão 7) e `adr-0002-acesso-painel-e-filas.md` |

**Histórico de versões**

| Versão | Mudança |
|---|---|
| 1.1 | Versão usada no desenvolvimento das fases 0 a 5, com a publicação como Fase 6 |
| 1.2 | Fases 0 a 5 concluídas e aprovadas pelo cliente. Novas fases 6 (acesso e filas) e 7 (painel e foto de perfil). A publicação passa da Fase 6 para a Fase 8 |

## 1. Visão geral

As fases 0 a 7 correspondem às entregas 0 a 7 do documento de requisitos. A Fase 8 foi acrescentada neste plano, porque os documentos de base não tratam da publicação.

| Fase | Resultado | Requisitos | Depende de |
|---|---|---|---|
| 0 | Ambiente em Docker com cadastro e login | RF08 a RF10, RF16, RN08 | - |
| 1 | Categorias por usuário | RF06, RF07, RN05, RN06, RN11 | 0 |
| 2 | Gastos por usuário, com categoria | RF01 a RF04, RN01 a RN05, RN07, RN11 | 1 |
| 3 | E-mail pela fila e telas de acesso em português | RF10, RNF05 | 0 |
| 4 | Filtros e relatórios | RF05, RF11, RF12 | 2 |
| 5 | Limites e exportação em CSV | RF13 a RF15, RF17, RN09 a RN12 | 3 e 4 |
| 6 | Rota inicial, filas separadas, verificação de e-mail e dois fatores | RF18 a RF21, RN13 a RN16, RNF10 | 5 |
| 7 | Painel com gráfico, últimos gastos e filtros, e foto de perfil no cabeçalho | RF22 a RF26, RN05, RN11, RN17 a RN19, RNF07, RNF11 | 6 |
| 8 | Sistema publicado | Requisitos não funcionais | 7 |

**Primeira versão utilizável:** ao fim da Fase 2, já é possível registrar e consultar gastos.

**Situação em 26/12/2026:** as fases 0 a 5 estão integradas na `main`, com as tarefas marcadas como concluídas, e foram aprovadas pelo cliente. As fases 6 e 7 vêm dos pedidos feitos na apresentação.

**Por que essa ordem:**

1. **A Fase 6 vem antes do painel.** O painel nasce protegido pela verificação de e-mail e passa a ser o destino da rota inicial. Dentro da fase, as filas são separadas antes da verificação, para que o e-mail novo já nasça na fila `emails`.
2. **A foto de perfil fica na Fase 7.** Ela depende de `auth.user` com campos explícitos, feito na Fase 6 por causa dos dois fatores, e mexe no cabeçalho, que o painel também usa.
3. **A publicação fica por último.** Ela publica o sistema completo, e o serviço real de e-mail passa a ser obrigatório: sem ele, nenhum cadastro novo confirma o e-mail.

## 2. Resultado da análise

A análise encontrou os pontos abaixo. As decisões D01, D02, D04 e D08 foram confirmadas em 26/12/2026 e já constam nos documentos de base. As demais podem ser alteradas até o início da fase indicada. As decisões D10 a D15 vêm dos pedidos do cliente: D10 e D11 devem ser validadas com ele antes da Fase 6, e D12 a D15 antes da Fase 7.

| ID | Ponto em aberto | Decisão adotada | Fase |
|---|---|---|---|
| D01 | A ADR deixa em aberto a ferramenta de testes | Pest, com um banco MySQL separado para testes | 0 |
| D02 | Com o relógio em UTC, às 21h no Brasil já é o dia seguinte, o que afeta a RN02 | Fuso da aplicação: `America/Fortaleza` | 0 |
| D03 | O starter kit pode trazer recursos fora dos requisitos, como verificação de e-mail e dois fatores | Desativar o que não estiver nos requisitos. **Revista em 26/12/2026:** a verificação de e-mail e os dois fatores voltam na Fase 6 (ADR 0002); as passkeys continuam fora | 0 e 6 |
| D04 | Os requisitos não tratam da exclusão de conta, que o starter kit costuma oferecer | Manter e apagar todos os dados do usuário | 1 e 2 |
| D05 | Não há limite de tamanho para o nome da categoria | De 2 a 50 caracteres | 1 |
| D06 | Não há valor máximo para um gasto | R$ 99.999.999,99, o máximo de `decimal(10,2)` | 2 |
| D07 | Não está definido o aviso quando o gasto é igual ao limite | De 80% a 100%, aviso de proximidade; acima de 100%, limite ultrapassado | 5 |
| D08 | Com o CSV gerado pela fila, falta definir como o usuário recebe o arquivo | Tela de exportações com status e link, disponível por 24 horas | 5 |
| D09 | O ambiente de produção não está definido | Escolher a hospedagem antes da Fase 8 | 8 |
| D10 | O cliente não disse se os dois fatores são obrigatórios | Opcionais, ativados pelo usuário na tela de segurança | 6 |
| D11 | Falta definir o que um usuário sem e-mail confirmado pode fazer | Só confirmar o e-mail, pedir outro link, usar as configurações (perfil, foto, senha e dois fatores), excluir a conta e sair | 6 |
| D12 | O tipo do gráfico do painel não foi definido | Barras com o total de cada dia do mês | 7 |
| D13 | Os filtros do painel não foram definidos | Mês, com o atual como padrão, e categoria, aplicados ao gráfico e à lista | 7 |
| D14 | Não está definido quantos gastos a lista do painel mostra, nem se o painel substitui o resumo | Os 10 últimos do mês, com o link "Ver todos" para a lista de gastos filtrada. O resumo continua, com os totais por categoria e os limites | 7 |
| D15 | O cliente não definiu formatos, tamanho nem onde a foto aparece além do cabeçalho | JPG, PNG ou WebP de até 2 MB, gravada em 256 × 256 px. Aparece no cabeçalho, com um menu do usuário, e continua no rodapé do menu lateral | 7 |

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

### 3.4 Como entram novos pedidos do cliente

Um pedido novo percorre os mesmos documentos e o mesmo fluxo das fases anteriores, nesta ordem:

1. **Requisitos:** registrar o pedido como RF, RN ou RNF, com história de usuário, em uma nova versão do documento de requisitos.
2. **Decisões em aberto:** listar neste plano (seção 2) o que o pedido não define e a decisão proposta. Validar com o cliente antes do início da fase.
3. **Arquitetura:** se o pedido muda uma decisão técnica, registrar em uma nova ADR. A ADR 0001 não é reescrita.
4. **Fases:** encaixar o pedido em uma fase nova ou ainda não iniciada, com tarefas, critérios de aceite, testes e verificações manuais. Fases concluídas não são reabertas.
5. **GitHub:** criar um milestone por fase, uma issue por tarefa e uma issue de fechamento. Renomear os milestones e issues das fases que mudaram de número.
6. **Desenvolvimento:** seguir o fluxo da seção 3.1, com uma branch e um pull request por tarefa.

---

## Fase 0: Ambiente e acesso

**Objetivo:** subir o projeto com um comando e permitir cadastro, login e recuperação de senha.

**Requisitos:** RF08, RF09, RF10, RF16, RN08, RNF01, RNF02, RNF03

### Tarefas

- [x] Criar o repositório e a estrutura do monorepo, com os documentos em `docs/`
- [x] Criar os serviços `nginx`, `app`, `vite`, `mysql` e `mailpit` no `compose.yaml`
- [x] Instalar o starter kit do Laravel com Vue em `web/`, sem `.git` próprio
- [x] Configurar MySQL, Mailpit, fuso horário (D02) e `QUEUE_CONNECTION=sync`
- [x] Desativar os recursos fora dos requisitos (D03)
- [x] Configurar o Pest com banco MySQL de testes (D01)
- [x] Criar o fluxo do GitHub Actions
- [x] Escrever o `README.md` com os passos de instalação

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

- [x] Criar a migration `categorias`, com índice único em `user_id` e `nome`
- [x] Criar model, factory, relacionamentos e `CategoriaPolicy`
- [x] Criar as Actions `CriarCategoria`, `AtualizarCategoria`, `ExcluirCategoria` e `CriarCategoriasIniciais`
- [x] Chamar `CriarCategoriasIniciais` no cadastro da conta, na mesma transação
- [x] Criar Form Requests com mensagens em português
- [x] Criar as páginas Vue de listagem e formulário, com confirmação de exclusão
- [x] Apagar as categorias ao excluir a conta (D04)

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

- [x] Criar a migration `gastos`, com `valor` em `decimal(10,2)` e índice em `user_id` e `data`
- [x] Configurar a chave estrangeira de `categoria_id` para impedir a exclusão de categorias em uso
- [x] Criar model, factory, relacionamentos e `GastoPolicy`
- [x] Criar as Actions `CriarGasto`, `AtualizarGasto` e `ExcluirGasto`
- [x] Criar Form Requests, verificando se a categoria pertence ao usuário
- [x] Criar as páginas Vue de listagem paginada e formulário
- [x] Aceitar valores com vírgula, como `49,90`, e exibir no formato brasileiro
- [x] Atualizar `ExcluirCategoria` para recusar categorias com gastos
- [x] Atualizar a exclusão de conta: apagar gastos, categorias e usuário, nessa ordem e na mesma transação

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

- [x] Adicionar os serviços `redis`, `horizon` e `scheduler`
- [x] Instalar o Horizon e mudar para `QUEUE_CONNECTION=redis`
- [x] Criar a notificação de recuperação de senha executada pela fila
- [x] Definir tentativas e intervalo entre elas para os jobs
- [x] Agendar o comando `horizon:snapshot`
- [x] Restringir o painel do Horizon a e-mails autorizados
- [x] Traduzir telas de acesso, mensagens de validação e e-mails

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

- [x] Criar os filtros por período e categoria, mantidos na URL e na paginação
- [x] Criar a consulta do resumo mensal, com as somas feitas pelo banco
- [x] Criar a página de resumo com seletor de mês
- [x] Criar um seeder com 10.000 gastos para um usuário
- [x] Medir a listagem e ajustar os índices, se necessário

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

- [x] Criar a migration que adiciona `limite_mensal`, opcional, em `categorias`
- [x] Permitir definir, alterar e remover o limite na tela de categorias
- [x] Criar a regra que calcula a faixa de aviso (D07)
- [x] Exibir os avisos no resumo do mês e após salvar um gasto
- [x] Criar a tabela `exportacoes`, com usuário, filtros, status e caminho do arquivo
- [x] Criar o job que gera o CSV em armazenamento privado
- [x] Criar a tela de exportações, com status e link (D08)
- [x] Agendar a remoção dos arquivos após 24 horas
- [x] Incluir registros e arquivos exportados na exclusão de conta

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

## Fase 6: Acesso e filas

**Objetivo:** proteger melhor as contas, levar o visitante direto ao login e impedir que exportações atrasem e-mails.

**Requisitos:** RF18 a RF21, RN13 a RN16, RNF05, RNF10 | **Histórias:** HU09, HU10 e HU11

**Antes de começar:** validar com o cliente as decisões D10 e D11.

### Tarefas

As tarefas seguem esta ordem, cada uma em uma branch:

- [ ] Direcionar a rota `/` para o login e remover a página `Welcome` (encerra a issue #90)
- [ ] Separar as filas `emails` e `exportacoes`: supervisores do Horizon, fila de cada notificação e job, `retry_after` e `waits`
- [ ] Reativar a verificação de e-mail: Fortify, `MustVerifyEmail`, middleware `verified` nas rotas do domínio, tela traduzida e notificação `VerificarEmail` na fila `emails`
- [ ] Exigir nova verificação ao alterar o e-mail no perfil
- [ ] Enviar `auth.user` com campos explícitos (`id`, `name`, `email`, `email_verified_at`), em vez do model inteiro
- [ ] Reativar os dois fatores: migration, trait no `User`, tela de ativação com QR code e códigos de recuperação, e desafio no login
- [ ] Atualizar o `README.md` e o `CLAUDE.md`: D03 revista, filas novas e como verificar contas de desenvolvimento pelo Mailpit

As telas e os testes removidos no commit `cff8400` servem de ponto de partida (ADR 0002, seção 2.1).

### Critérios de aceite

| ID | Critério | Origem |
|---|---|---|
| CA6.1 | Um visitante que abre `/` vai para o login, e um usuário autenticado vai para o painel | RF21 |
| CA6.2 | Os e-mails saem pela fila `emails`, e as exportações pela fila `exportacoes` | RNF10 |
| CA6.3 | Com a fila de exportações parada ou ocupada, o e-mail de recuperação chega normalmente | RNF10 |
| CA6.4 | Ao criar a conta, o usuário recebe um e-mail de verificação em português | RF18, HU09 |
| CA6.5 | Sem confirmar o e-mail, o usuário vê um aviso ao tentar abrir painel, gastos, categorias, resumo ou exportações, mas ainda usa as configurações, exclui a conta e sai | RN13, D11 |
| CA6.6 | O link confirma o e-mail em até 60 minutos. Um link alterado ou vencido é recusado | RF18, RN14 |
| CA6.7 | Alterar o e-mail no perfil exige confirmar o novo endereço | RF18, HU09 |
| CA6.8 | Os dois fatores só ficam ativos depois de um código válido do aplicativo | RF19, RN15 |
| CA6.9 | Com os dois fatores ativos, o login pede o código; um código errado é recusado; um código de recuperação funciona uma única vez | RF20, RN16, HU11 |
| CA6.10 | Ativar, desativar e ver os códigos de recuperação exigem confirmar a senha | RN15 |
| CA6.11 | Excluir uma conta com dois fatores ativos continua apagando todos os dados | RN11 |
| CA6.12 | O navegador não recebe senha, token nem segredo de dois fatores nos dados do usuário | ADR 0001, seção 5, regra 1 |

### Testes automatizados

| ID | Teste | Resultado esperado |
|---|---|---|
| T6.1 | Abrir `/` como visitante e autenticado | Redirecionamento para o login e para o painel, respectivamente |
| T6.2 | Solicitar exportação com `Queue::fake` | `GerarExportacaoCsv` enviado na fila `exportacoes` |
| T6.3 | Conferir a fila de `RedefinirSenha` e `VerificarEmail` | `mail` na fila `emails` |
| T6.4 | Conferir a configuração do Horizon e da conexão `redis` | Cada fila atendida por um supervisor e `retry_after` maior que todos os `timeout` |
| T6.5 | Cadastrar uma conta com `Notification::fake` | `VerificarEmail` enviada e conta ainda não verificada |
| T6.6 | Abrir painel, gastos, categorias, resumo e exportações sem e-mail confirmado | Redirecionamento para o aviso de verificação |
| T6.7 | Abrir perfil e segurança, excluir a conta e sair sem e-mail confirmado | Permitido |
| T6.8 | Usar o link assinado válido, com hash errado e vencido | Confirmado, recusado e recusado, respectivamente |
| T6.9 | Pedir um novo link 7 vezes em um minuto, e com o e-mail já confirmado | A sétima recusada; nenhum envio para quem já confirmou |
| T6.10 | Alterar o e-mail e alterar só o nome no perfil | Verificação zerada com novo link, e mantida, respectivamente |
| T6.11 | Ativar os dois fatores sem confirmar a senha, com código inválido e com código válido | Recusado, não confirmado e confirmado, respectivamente |
| T6.12 | Entrar com dois fatores: código válido, inválido e código de recuperação usado duas vezes | Entra, recusado, e entra só na primeira vez |
| T6.13 | Entrar sem dois fatores | Entra direto, sem desafio |
| T6.14 | Excluir uma conta com dois fatores ativos | Conta e dados removidos |
| T6.15 | Conferir `auth.user` nas props de uma página, com os dois fatores ativos | Somente `id`, `name`, `email` e `email_verified_at` |

### Verificação manual

- **M6.1:** ativar os dois fatores com um aplicativo autenticador real no celular, sair e entrar com o código.
- **M6.2:** pausar o supervisor de exportações (`php artisan horizon:pause-supervisor`), pedir uma exportação e a recuperação de senha, e conferir que o e-mail chega ao Mailpit enquanto a exportação espera.
- **M6.3:** percorrer cadastro, verificação, ativação dos dois fatores e login com código em uma tela de 360 px, procurando textos em inglês.

---

## Fase 7: Painel e foto de perfil

**Objetivo:** mostrar o andamento do mês logo após o login e permitir que o usuário use uma foto de perfil, exibida no cabeçalho.

**Requisitos:** RF22 a RF26, RN05, RN11, RN17 a RN19, RNF06, RNF07, RNF11 | **Histórias:** HU12 e HU13

**Antes de começar:** validar com o cliente as decisões D12 a D15.

### Tarefas

- [ ] Criar as consultas do painel: `GastosPorDia`, com a soma feita pelo banco, e `UltimosGastosDoMes`, com os filtros de mês e categoria em um `PainelRequest`
- [ ] Instalar o Chart.js e o vue-chartjs e criar o componente de gráfico de barras, com alternativa em texto
- [ ] Criar a página do painel: filtros na URL, total do mês, gráfico, lista dos últimos gastos com "Ver todos" e mensagem para mês sem gastos
- [ ] Trocar o título "Dashboard" por "Painel" no menu e na página
- [ ] Medir o painel com os 10.000 gastos do `DesempenhoSeeder`
- [ ] Instalar as extensões `gd` e `exif` na imagem PHP e na CI, e o pacote Intervention Image
- [ ] Criar o envio, a troca e a remoção da foto na tela de perfil: migration de `users.avatar`, `AvatarRequest`, Actions `AtualizarAvatar` e `RemoverAvatar` e rota privada que serve o arquivo
- [ ] Exibir a foto no cabeçalho, com um menu do usuário, e no menu lateral, com as iniciais quando não houver foto
- [ ] Apagar a pasta da foto ao excluir a conta

### Critérios de aceite

| ID | Critério | Origem |
|---|---|---|
| CA7.1 | O painel abre no mês atual, com o total e um gráfico de barras com o total de cada dia | RF22, HU12 |
| CA7.2 | Dias sem gastos aparecem com R$ 0,00, e a soma dos dias é igual ao total do resumo | RN17 |
| CA7.3 | Abaixo do gráfico aparecem os 10 últimos gastos do mês, do mais recente para o mais antigo | RF23, D14 |
| CA7.4 | Os filtros de mês e categoria valem para o gráfico e para a lista, e ficam na URL | RF24, D13 |
| CA7.5 | "Ver todos" abre a lista de gastos com o mesmo período e a mesma categoria | RF23 |
| CA7.6 | Um mês sem gastos mostra R$ 0,00 e uma mensagem informativa | HU12 |
| CA7.7 | O gráfico é legível a partir de 360 px, mostra os valores em R$ e tem alternativa em texto | RNF04, RNF06, RNF11 |
| CA7.8 | O usuário só vê os próprios dados no painel | RN05 |
| CA7.9 | O painel carrega em até 2 segundos com 10.000 gastos | RNF07 |
| CA7.10 | O usuário envia, troca e remove a foto na tela de perfil | RF25, HU13 |
| CA7.11 | A foto aparece no cabeçalho de todas as telas autenticadas e no menu do usuário; sem foto, aparecem as iniciais | RF26 |
| CA7.12 | Arquivos de outro tipo, maiores que 2 MB ou fora das dimensões são recusados, com o erro em português junto ao campo | RN18, RNF05 |
| CA7.13 | A foto gravada tem 256 × 256 px e não guarda os metadados da original | RN19 |
| CA7.14 | Só o próprio usuário, autenticado, abre a foto | RN05 |
| CA7.15 | Trocar ou remover a foto apaga o arquivo anterior, e excluir a conta apaga a foto | RN11, RN19 |

### Testes automatizados

| ID | Teste | Resultado esperado |
|---|---|---|
| T7.1 | Gastos no primeiro e no último dia do mês, e nos meses vizinhos | Os dois dias somados e os meses vizinhos ignorados |
| T7.2 | Mês com dias sem gastos, incluindo fevereiro de 2028 | Um item por dia do mês (29 em fevereiro de 2028), com `"0.00"` nos dias vazios |
| T7.3 | Comparar a soma dos dias com o total de `ResumoDoMes` | Valores iguais, como texto decimal |
| T7.4 | Filtrar por categoria | Gráfico e lista só com a categoria escolhida |
| T7.5 | Filtrar com categoria de outro usuário e com mês inválido | Erro de validação |
| T7.6 | 12 gastos no mês e 1 no mês anterior | Lista com os 10 mais recentes do mês, na ordem correta |
| T7.7 | Painel com gastos de dois usuários | Somente os do usuário autenticado |
| T7.8 | Conferir as props do painel | Apenas os campos exibidos, sem models inteiros |
| T7.9 | Painel sem gastos no mês | Total `"0.00"` e lista vazia |
| T7.10 | Enviar foto JPG, PNG e WebP válidas, com `Storage::fake` | Aceitas e gravadas como WebP de 256 × 256 px |
| T7.11 | Enviar PDF, GIF, imagem de 2,1 MB, de 99 × 99 px e de 5.001 px de largura | Todos recusados com erro em `avatar` |
| T7.12 | Enviar uma foto com dados EXIF de localização | Arquivo gravado sem EXIF |
| T7.13 | Trocar e remover a foto | Arquivo anterior apagado e `avatar` atualizado ou nulo |
| T7.14 | Abrir a rota da foto sem login, sem foto e com foto | Login, 404 e imagem do próprio usuário, respectivamente |
| T7.15 | Conferir `auth.user.avatar` nas props | URL da rota da foto com a versão, ou nulo sem foto |
| T7.16 | Excluir uma conta com foto | Pasta da foto removida e a foto de outro usuário mantida |
| T7.17 | Falhar a transação ao trocar a foto | Foto anterior mantida no disco |

### Verificação manual

- **M7.1:** conferir o painel em uma tela de 360 px, tocando nas barras para ver o valor do dia.
- **M7.2:** com 10.000 gastos, medir o painel com e sem filtro na aba Rede do navegador.
- **M7.3:** enviar uma foto tirada com o celular na vertical e conferir se ela aparece em pé no cabeçalho, a 360 px e no tema escuro.
- **M7.4:** trocar a foto e conferir se o cabeçalho mostra a nova sem recarregar o navegador com o cache limpo.

---

## Fase 8: Publicação

**Objetivo:** colocar o sistema no ar com segurança.

**Requisitos:** RNF01 a RNF11

**Antes de começar:** definir a hospedagem (D09), o domínio e o serviço de e-mail.

### Tarefas

- [ ] Criar as imagens de produção, com o front já compilado e sem o serviço `vite`
- [ ] Configurar HTTPS, `APP_ENV=production` e `APP_DEBUG=false`
- [ ] Manter MySQL e Redis fora do acesso público
- [ ] Configurar um serviço real de envio de e-mail, com SPF, DKIM e DMARC
- [ ] Configurar o backup do MySQL e de `storage/app/private` (fotos de perfil) e testar a restauração, guardando a `APP_KEY` junto ao backup
- [ ] Documentar a publicação, incluindo migrations e `php artisan horizon:terminate`
- [ ] Documentar como voltar à versão anterior e como desativar os dois fatores de um usuário que perdeu o acesso

### Critérios de aceite

| ID | Critério | Origem |
|---|---|---|
| CA8.1 | O sistema abre somente por HTTPS | RNF01 a RNF03 (reforço) |
| CA8.2 | Um erro inesperado não mostra detalhes internos ao usuário | Boa prática |
| CA8.3 | As portas do MySQL e do Redis não respondem pela internet | ADR 0001, seção 5 |
| CA8.4 | Os e-mails de verificação e de recuperação chegam a uma caixa de entrada real, fora do spam | RF10, RF18 |
| CA8.5 | Um backup foi restaurado com sucesso em outro banco, e os dois fatores continuam funcionando com a `APP_KEY` guardada | Boa prática, ADR 0002 |
| CA8.6 | Após uma publicação, os jobs das duas filas usam o código novo | ADR 0001, seção 7 |

### Testes

- **T8.1:** todos os testes automatizados passam no GitHub Actions antes da publicação.
- **M8.1:** em produção, percorrer cadastro, confirmação do e-mail, ativação dos dois fatores, login com código, envio da foto de perfil, categoria, gasto, painel, resumo, exportação e exclusão da conta de teste.
- **M8.2:** verificar de fora do servidor se apenas as portas necessárias respondem.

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
| RF10 | 0, 3 e 8 | CA0.6, CA3.1, CA8.4 | T0.6, T3.1 |
| RF11 | 4 | CA4.5, CA4.7 | T4.5, T4.8 |
| RF12 | 4 | CA4.6 | T4.7 |
| RF13 | 5 | CA5.1 | T5.1 |
| RF14 | 5 | CA5.3, CA5.4 | T5.2 a T5.4 |
| RF15 | 5 | CA5.6, CA5.7 | T5.6 a T5.9 |
| RF16 | 0 | CA0.8 | T0.8 |
| RF17 | 5 | CA5.9 | T5.6, T5.12 |
| RF18 | 6 | CA6.4 a CA6.7 | T6.5 a T6.10 |
| RF19 | 6 | CA6.8, CA6.10 | T6.11, M6.1 |
| RF20 | 6 | CA6.9 | T6.12, T6.13 |
| RF21 | 6 | CA6.1 | T6.1 |
| RF22 | 7 | CA7.1, CA7.2 | T7.1 a T7.3 |
| RF23 | 7 | CA7.3, CA7.5 | T7.6 |
| RF24 | 7 | CA7.4 | T7.4, T7.5 |
| RF25 | 7 | CA7.10 | T7.10, T7.13 |
| RF26 | 7 | CA7.11 | T7.15, M7.3, M7.4 |

### 4.2 Regras de negócio

| Regra | Fase | Testes |
|---|---|---|
| RN01 | 2 | T2.2 |
| RN02 | 2 | T2.3, T2.4 |
| RN03 | 2 | T2.5 |
| RN04 | 2 | T2.1, T2.6 |
| RN05 | 1, 2, 4, 5 e 7 | T1.6, T1.7, T2.10, T4.4, T4.9, T5.10, T7.5, T7.7, T7.14 |
| RN06 | 1 | T1.3 a T1.5 |
| RN07 | 2 | T2.11 |
| RN08 | 0 | T0.2 |
| RN09 | 5 | T5.1 |
| RN10 | 5 | T5.5 |
| RN11 | 1, 2, 5, 6 e 7 | T1.9, T2.13, T5.13, T6.14, T7.16 |
| RN12 | 5 | T5.10, T5.11 |
| RN13 | 6 | T6.6, T6.7 |
| RN14 | 6 | T6.8, T6.9 |
| RN15 | 6 | T6.11 |
| RN16 | 6 | T6.12 |
| RN17 | 7 | T7.2, T7.3 |
| RN18 | 7 | T7.11 |
| RN19 | 7 | T7.10, T7.12, T7.13, T7.17 |

### 4.3 Requisitos não funcionais

| Requisito | Como é verificado |
|---|---|
| RNF01 | T0.3 |
| RNF02 | M0.2 |
| RNF03 | Testes funcionais de validação, que não passam pelo navegador |
| RNF04 | Definição de pronto, M1.1, M2.3 |
| RNF05 | Definição de pronto, T3.3, M3.3 |
| RNF06 | CA2.11, na revisão das telas |
| RNF07 | M4.1, M7.2 |
| RNF08 | T2.12, T4.6 |
| RNF09 | T8.1 e tabela 4.1 |
| RNF10 | T6.2 a T6.4, M6.2 |
| RNF11 | CA7.7, M7.1 |

## 5. Riscos

| Risco | Fase | Como reduzir |
|---|---|---|
| Demorar demais na configuração do Docker | 0 | Subir um serviço por vez e testar antes de adicionar o próximo |
| Contêiner `vite` não encontrar o PHP | 0 | Usar uma imagem com Node e PHP, como previsto na ADR |
| Esquecer o filtro por usuário em uma consulta | 1 a 5 | Partir sempre do relacionamento, como `$user->gastos()`, e testar com dois usuários |
| Lógica de negócio voltar para os controllers | 1 a 5 | Revisar no pull request se o controller apenas chama uma Action |
| Começar uma fase com a anterior incompleta | Todas | Aplicar a definição de pronto |
| Rotas novas esquecerem o middleware `verified` | 6 e 7 | Agrupar as rotas do domínio em um único grupo `auth` e `verified`, coberto por T6.6 |
| Perder a `APP_KEY` e invalidar os dois fatores | 6 e 8 | Guardar a chave junto ao backup (CA8.5) |
| Fila de exportações liberar um job ainda em execução | 6 | `retry_after` maior que o `timeout`, conferido por T6.4 |
| Converter dinheiro para número e somar no front | 7 | Somas no banco; o número só é usado para desenhar a barra (ADR 0002) |
| Expor dados sensíveis do usuário em todas as páginas | 6 e 7 | `auth.user` com campos explícitos, coberto por T6.15 e T7.15 |
| Imagem enviada esgotar a memória do PHP | 7 | Limite de 5.000 px por lado na validação (RN18) |
