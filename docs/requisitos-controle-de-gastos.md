# Documento de Requisitos: Controle de Gastos

| Campo | Valor |
|---|---|
| Versão | 1.5 |
| Data | 26/12/2026 |
| Status | Entregas 0 a 5 aprovadas pelo cliente em 26/12/2026. Requisitos da versão 1.5 em validação |
| Tecnologia | Laravel com Inertia e Vue.js, MySQL, Redis e Docker |
| Documentos relacionados | `adr/adr-0001-arquitetura.md`, `adr/adr-0002-acesso-painel-e-filas.md` e `plano-de-desenvolvimento.md` |

**Histórico de versões**

| Versão | Mudança |
|---|---|
| 1.0 | Versão inicial |
| 1.1 | Tecnologia e plano de entregas alinhados à ADR 0001; possível aplicativo de celular registrado como evolução futura |
| 1.2 | Premissas da seção 9 confirmadas; categorias passam a ser entregues antes dos gastos |
| 1.3 | Categorias iniciais (RF07) antecipadas da Entrega 5 para a Entrega 1 |
| 1.4 | Exclusão de conta (RF16, RN11), tela de exportações (RF17, RN12) e fuso horário da RN02 |
| 1.5 | Pedidos do cliente após a apresentação das entregas 0 a 5: verificação de e-mail e autenticação em dois fatores (RF18 a RF20), rota inicial (RF21), painel com gráfico (RF22 a RF24), filas separadas (RNF10) e foto de perfil no cabeçalho (RF25 e RF26) |

## 1. Introdução

### 1.1 Objetivo

Definir o que o sistema de controle de gastos pessoais deve fazer, servindo de base para o desenvolvimento e os testes.

### 1.2 Problema

Quem não registra os gastos tem dificuldade para saber quanto gastou no mês, em que gastou e quando passou do planejado.

### 1.3 Escopo

**Incluído:**

- Cadastro e autenticação de usuários, com verificação de e-mail e autenticação em dois fatores
- Registro, consulta, edição e exclusão de gastos
- Organização por categorias
- Painel com o gráfico dos gastos do mês e os últimos gastos
- Foto de perfil (avatar), exibida no cabeçalho
- Relatórios mensais e por categoria
- Limite mensal por categoria
- Exportação em CSV
- Exclusão da própria conta

**Não incluído nesta versão:**

- Registro de receitas e cálculo de saldo
- Integração com bancos ou cartões
- Gastos parcelados ou recorrentes
- Contas compartilhadas entre usuários
- Aplicativo para celular (possível evolução futura, já considerada na ADR 0001)
- Mais de uma moeda (apenas real, BRL)
- Login sem senha (passkeys) e segundo fator por SMS ou e-mail

### 1.4 Glossário

| Termo | Definição |
|---|---|
| Gasto | Saída de dinheiro registrada pelo usuário, com descrição, valor, data e categoria |
| Categoria | Agrupamento de gastos, como Alimentação ou Transporte |
| Limite | Valor máximo que o usuário planeja gastar em uma categoria por mês |
| Período | Intervalo entre uma data inicial e uma data final, ambas incluídas |
| Painel | Tela inicial após o login, com o gráfico dos gastos do mês e os últimos gastos |
| Segundo fator | Código de 6 dígitos gerado por um aplicativo autenticador (TOTP), pedido após a senha |
| Código de recuperação | Código de uso único que substitui o segundo fator quando o celular não está disponível |
| Avatar | Foto de perfil do usuário, exibida no cabeçalho e no menu do usuário. Sem foto, aparecem as iniciais do nome |

## 2. Atores

| Ator | Descrição |
|---|---|
| Visitante | Pessoa não autenticada. Pode criar conta, entrar e recuperar a senha |
| Usuário não verificado | Pessoa autenticada que ainda não confirmou o e-mail. Pode confirmar o e-mail, pedir um novo link, usar as configurações (perfil, foto, senha e dois fatores), excluir a conta e sair |
| Usuário | Pessoa autenticada com e-mail confirmado. Gerencia os próprios gastos, categorias, limites, exportações e a segurança da conta |

## 3. Requisitos funcionais

Prioridades: **Alta** (essencial), **Média** (importante) e **Baixa** (desejável).

### 3.1 Gastos

| ID | Requisito | Prioridade |
|---|---|---|
| RF01 | O sistema deve permitir cadastrar um gasto com descrição, valor, data e categoria | Alta |
| RF02 | O sistema deve listar os gastos do mais recente para o mais antigo, com 15 itens por página | Alta |
| RF03 | O sistema deve permitir editar um gasto | Alta |
| RF04 | O sistema deve permitir excluir um gasto, após confirmação | Alta |
| RF05 | O sistema deve permitir filtrar os gastos por período e por categoria | Média |

### 3.2 Categorias

| ID | Requisito | Prioridade |
|---|---|---|
| RF06 | O sistema deve permitir cadastrar, listar, editar e excluir categorias | Alta |
| RF07 | O sistema deve criar categorias iniciais para cada nova conta: Alimentação, Moradia, Transporte, Saúde, Lazer e Outros | Baixa |

### 3.3 Conta e acesso

| ID | Requisito | Prioridade |
|---|---|---|
| RF08 | O sistema deve permitir criar conta com nome, e-mail e senha | Alta |
| RF09 | O sistema deve permitir entrar e sair da conta | Alta |
| RF10 | O sistema deve permitir recuperar a senha por e-mail | Média |
| RF16 | O sistema deve permitir que o usuário exclua a própria conta, após confirmar a senha | Média |
| RF18 | O sistema deve enviar um link de verificação ao criar a conta e ao alterar o e-mail, e permitir pedir um novo link | Alta |
| RF19 | O sistema deve permitir que o usuário ative e desative a autenticação em dois fatores com um aplicativo autenticador, e veja ou gere novos códigos de recuperação | Média |
| RF20 | Ao entrar em uma conta com dois fatores ativos, o sistema deve pedir, depois da senha, o código do aplicativo ou um código de recuperação | Média |
| RF21 | O endereço inicial (`/`) deve levar o visitante à tela de login, e o usuário autenticado ao painel | Média |
| RF25 | O sistema deve permitir que o usuário envie, troque e remova a foto de perfil na tela de perfil | Média |
| RF26 | O sistema deve exibir a foto de perfil no cabeçalho de todas as telas autenticadas e no menu do usuário, com as iniciais do nome quando não houver foto | Média |

### 3.4 Relatórios e limites

| ID | Requisito | Prioridade |
|---|---|---|
| RF11 | O sistema deve exibir o total gasto no mês selecionado, usando o mês atual como padrão | Alta |
| RF12 | O sistema deve exibir o total por categoria no mês selecionado | Média |
| RF13 | O sistema deve permitir definir um limite mensal por categoria | Baixa |
| RF14 | O sistema deve exibir um aviso quando os gastos do mês atingirem 80% do limite e outro quando o ultrapassarem | Baixa |
| RF15 | O sistema deve exportar em CSV os gastos exibidos no filtro atual | Baixa |
| RF17 | O sistema deve gerar a exportação em segundo plano e exibir uma tela com o status e o link para baixar o arquivo | Baixa |

### 3.5 Painel

| ID | Requisito | Prioridade |
|---|---|---|
| RF22 | O painel deve exibir um gráfico com o total gasto em cada dia do mês, usando o mês atual como padrão | Alta |
| RF23 | Abaixo do gráfico, o painel deve listar os últimos gastos do mês, com acesso à lista completa | Alta |
| RF24 | O painel deve permitir filtrar o gráfico e a lista por mês e por categoria | Média |

## 4. Regras de negócio

| ID | Regra |
|---|---|
| RN01 | O valor do gasto deve ser maior que zero e ter no máximo duas casas decimais |
| RN02 | A data do gasto não pode ser futura, considerando o fuso `America/Fortaleza` |
| RN03 | A descrição é obrigatória e deve ter de 3 a 255 caracteres |
| RN04 | Todo gasto pertence a um único usuário e a uma única categoria |
| RN05 | O usuário só pode acessar os próprios gastos, categorias, limites, exportações, dados do painel e foto de perfil |
| RN06 | Um usuário não pode ter duas categorias com o mesmo nome |
| RN07 | Uma categoria com gastos vinculados não pode ser excluída |
| RN08 | O e-mail deve ser único no sistema |
| RN09 | O limite é opcional, deve ser maior que zero e vale para todos os meses até ser alterado |
| RN10 | Ultrapassar o limite gera um aviso, mas não impede o cadastro do gasto |
| RN11 | A exclusão da conta é definitiva e apaga todos os dados do usuário: gastos, categorias, limites, exportações e foto de perfil |
| RN12 | O arquivo exportado fica disponível por 24 horas e só pode ser baixado pelo usuário que o solicitou |
| RN13 | Sem o e-mail confirmado, o usuário não acessa o painel, os gastos, as categorias, o resumo nem as exportações |
| RN14 | O link de verificação vale por 60 minutos, e o pedido de um novo link é limitado a 6 por minuto |
| RN15 | Os dois fatores são opcionais e só passam a valer depois de confirmados com um código válido. Ativar, desativar e ver os códigos de recuperação exigem confirmar a senha |
| RN16 | Cada código de recuperação pode ser usado uma única vez |
| RN17 | No gráfico do painel, dias sem gastos aparecem com R$ 0,00, e a soma dos dias é igual ao total do mês exibido no resumo |
| RN18 | A foto de perfil deve ser JPG, PNG ou WebP, ter até 2 MB e medir de 100 a 5.000 px de largura e de altura |
| RN19 | A foto é recortada em quadrado pelo centro, reduzida para 256 × 256 px e gravada sem metadados, como a localização registrada pelo celular. Trocar ou remover a foto apaga o arquivo anterior |

## 5. Requisitos não funcionais

| ID | Categoria | Requisito |
|---|---|---|
| RNF01 | Segurança | As senhas devem ser armazenadas com hash |
| RNF02 | Segurança | Todos os formulários devem ter proteção contra CSRF |
| RNF03 | Segurança | A validação deve ocorrer no servidor, mesmo que também exista no navegador |
| RNF04 | Usabilidade | As telas devem funcionar em larguras a partir de 360 px |
| RNF05 | Usabilidade | As mensagens de erro devem estar em português e aparecer junto ao campo correspondente |
| RNF06 | Usabilidade | Valores devem ser exibidos como R$ 1.234,56 e datas como dd/mm/aaaa |
| RNF07 | Desempenho | A listagem e o painel devem carregar em até 2 segundos com 10.000 gastos cadastrados para o usuário |
| RNF08 | Confiabilidade | Valores monetários devem ser armazenados em tipo decimal, nunca em ponto flutuante |
| RNF09 | Manutenção | Os requisitos de prioridade alta devem ter testes automatizados |
| RNF10 | Confiabilidade | O envio de e-mails e a geração de exportações devem usar filas separadas, para que exportações demoradas não atrasem e-mails |
| RNF11 | Usabilidade | O gráfico deve mostrar os valores em R$ e ter uma alternativa em texto para leitores de tela |

## 6. Histórias de usuário e critérios de aceitação

### HU01: Cadastrar gasto (RF01)

**Como** usuário, **quero** registrar um gasto **para** saber em que usei meu dinheiro.

- **Dado** que preenchi todos os campos corretamente, **quando** eu salvar, **então** o gasto aparece na lista com uma mensagem de sucesso.
- **Dado** que informei valor zero ou negativo, **quando** eu salvar, **então** o gasto não é gravado e vejo o erro no campo valor.
- **Dado** que informei uma data futura, **quando** eu salvar, **então** o gasto não é gravado e vejo o erro no campo data.
- **Dado** que houve erro de validação, **quando** o formulário reaparecer, **então** os dados digitados são mantidos.

### HU02: Excluir gasto (RF04)

**Como** usuário, **quero** excluir um gasto **para** corrigir um registro indevido.

- **Dado** que cliquei em excluir, **quando** eu confirmar, **então** o gasto sai da lista e dos totais.
- **Dado** que cliquei em excluir, **quando** eu cancelar, **então** nada é alterado.

### HU03: Proteger meus dados (RN05)

**Como** usuário, **quero** que só eu veja meus gastos **para** manter minha privacidade.

- **Dado** que estou autenticado, **quando** eu tentar abrir pela URL o gasto de outra pessoa, **então** o acesso é negado.
- **Dado** que não estou autenticado, **quando** eu tentar abrir a lista de gastos, **então** sou levado à tela de login.

### HU04: Excluir categoria (RF06)

**Como** usuário, **quero** excluir uma categoria **para** manter minha lista organizada.

- **Dado** que a categoria não tem gastos, **quando** eu confirmar a exclusão, **então** ela é removida.
- **Dado** que a categoria tem gastos, **quando** eu tentar excluí-la, **então** ela é mantida e vejo o motivo.

### HU05: Ver resumo do mês (RF11 e RF12)

**Como** usuário, **quero** ver o total do mês e de cada categoria **para** entender para onde vai meu dinheiro.

- **Dado** que há gastos no mês, **quando** eu abrir o resumo, **então** a soma das categorias é igual ao total do mês.
- **Dado** que não há gastos no mês, **quando** eu abrir o resumo, **então** vejo o total de R$ 0,00 e uma mensagem informativa.

### HU06: Receber aviso de limite (RF13 e RF14)

**Como** usuário, **quero** ser avisado quando me aproximar do limite **para** controlar meus gastos a tempo.

- **Dado** um limite de R$ 500,00, **quando** o total da categoria chegar a R$ 400,00, **então** vejo um aviso de proximidade.
- **Dado** um limite de R$ 500,00, **quando** o total passar de R$ 500,00, **então** vejo um aviso de limite ultrapassado.

### HU07: Excluir minha conta (RF16 e RN11)

**Como** usuário, **quero** excluir minha conta **para** que meus dados não fiquem no sistema.

- **Dado** que informei a senha correta, **quando** eu confirmar, **então** a conta e todos os meus dados são apagados e a sessão é encerrada.
- **Dado** que informei a senha incorreta, **quando** eu confirmar, **então** nada é apagado e vejo o erro.

### HU08: Exportar gastos (RF15, RF17 e RN12)

**Como** usuário, **quero** exportar meus gastos **para** analisá-los em uma planilha.

- **Dado** que solicitei uma exportação, **quando** eu abrir a tela de exportações, **então** vejo se ela está em processamento, concluída ou com falha.
- **Dado** que a exportação foi concluída há menos de 24 horas, **quando** eu clicar no link, **então** o arquivo CSV é baixado.
- **Dado** que se passaram 24 horas, **quando** eu abrir a tela, **então** o arquivo não está mais disponível.

### HU09: Confirmar meu e-mail (RF18, RN13 e RN14)

**Como** usuário, **quero** confirmar meu e-mail **para** garantir que consigo recuperar o acesso à conta.

- **Dado** que acabei de criar a conta, **quando** eu abrir minha caixa de entrada, **então** encontro um e-mail em português com o link de verificação.
- **Dado** que ainda não confirmei o e-mail, **quando** eu tentar abrir os gastos, **então** vejo um aviso com a opção de pedir um novo link.
- **Dado** que cliquei no link em até 60 minutos, **quando** a página abrir, **então** o e-mail fica confirmado e passo a usar o sistema.
- **Dado** que alterei meu e-mail no perfil, **quando** eu salvar, **então** preciso confirmar o novo endereço.

### HU10: Proteger minha conta com dois fatores (RF19, RN15 e RN16)

**Como** usuário, **quero** ativar um segundo fator **para** que só a senha não baste para entrar na minha conta.

- **Dado** que confirmei a senha e li o QR code com o aplicativo autenticador, **quando** eu informar um código válido, **então** os dois fatores ficam ativos e vejo os códigos de recuperação.
- **Dado** que informei um código inválido na ativação, **quando** eu confirmar, **então** os dois fatores continuam desativados e vejo o erro.
- **Dado** que os dois fatores estão ativos, **quando** eu desativá-los após confirmar a senha, **então** volto a entrar só com a senha.

### HU11: Entrar com dois fatores (RF20 e RN16)

**Como** usuário com dois fatores, **quero** informar o código após a senha **para** entrar com segurança.

- **Dado** que informei a senha correta, **quando** eu digitar o código do aplicativo, **então** entro no sistema.
- **Dado** que informei um código errado, **quando** eu confirmar, **então** não entro e vejo o erro.
- **Dado** que estou sem o celular, **quando** eu usar um código de recuperação, **então** entro, e esse código deixa de valer.

### HU12: Acompanhar o mês no painel (RF21 a RF24 e RN17)

**Como** usuário, **quero** ver um gráfico e os últimos gastos do mês ao entrar **para** acompanhar meus gastos sem procurar.

- **Dado** que entrei no sistema, **quando** o painel abrir, **então** vejo o gráfico do mês atual e, abaixo dele, os últimos gastos.
- **Dado** que escolhi outro mês ou uma categoria, **quando** o filtro for aplicado, **então** o gráfico e a lista mostram apenas esses gastos.
- **Dado** que não há gastos no mês filtrado, **quando** o painel abrir, **então** vejo o total de R$ 0,00 e uma mensagem informativa.

### HU13: Usar minha foto de perfil (RF25, RF26, RN18 e RN19)

**Como** usuário, **quero** colocar uma foto no perfil **para** reconhecer rapidamente que estou na minha conta.

- **Dado** que escolhi uma foto JPG, PNG ou WebP de até 2 MB, **quando** eu salvar, **então** ela aparece no cabeçalho e no menu do usuário.
- **Dado** que escolhi um arquivo de outro tipo ou maior que 2 MB, **quando** eu salvar, **então** a foto não é trocada e vejo o erro junto ao campo.
- **Dado** que tenho uma foto, **quando** eu removê-la, **então** o cabeçalho volta a mostrar as iniciais do meu nome.
- **Dado** que não estou autenticado, **quando** eu abrir o endereço da foto, **então** sou levado à tela de login. O endereço sempre mostra a foto de quem está autenticado, então não há como ver a foto de outra pessoa.

## 7. Modelo de dados

```mermaid
erDiagram
    USERS ||--o{ CATEGORIAS : possui
    USERS ||--o{ GASTOS : registra
    CATEGORIAS ||--o{ GASTOS : agrupa
    USERS ||--o{ EXPORTACOES : solicita

    USERS {
        bigint id PK
        string name
        string email UK
        datetime email_verified_at "opcional"
        string password
        text two_factor_secret "opcional, criptografado"
        text two_factor_recovery_codes "opcional, criptografado"
        datetime two_factor_confirmed_at "opcional"
        string avatar "opcional, caminho no armazenamento privado"
    }
    CATEGORIAS {
        bigint id PK
        bigint user_id FK
        string nome
        decimal limite_mensal "opcional"
    }
    GASTOS {
        bigint id PK
        bigint user_id FK
        bigint categoria_id FK
        string descricao
        decimal valor
        date data
    }
    EXPORTACOES {
        bigint id PK
        bigint user_id FK
        json filtros
        string status
        string caminho "opcional"
        datetime expira_em "opcional"
    }
```

Todas as tabelas também têm `created_at` e `updated_at`. A combinação de `user_id` e `nome` em `categorias` deve ser única (RN06).

O painel não tem tabela própria: o gráfico e a lista são consultas sobre `gastos`.

A foto de perfil é um arquivo no armazenamento privado, e `users.avatar` guarda apenas o caminho dele.

## 8. Plano de entregas

| Entrega | Conteúdo | Requisitos |
|---|---|---|
| 0 | Monorepo, Docker e starter kit do Laravel, com cadastro, login, recuperação de senha e exclusão de conta | RF08 a RF10, RF16, RN08 |
| 1 | CRUD de categorias por usuário, com validação, isolamento dos dados e categorias iniciais | RF06, RF07, RN05 (categorias), RN06, RN11 (categorias) |
| 2 | CRUD de gastos por usuário, já vinculados a uma categoria | RF01 a RF04, RN01 a RN04, RN05 (gastos), RN07, RN11 (gastos) |
| 3 | Filas com Redis e Horizon, e telas de acesso em português | RF10 (envio do e-mail pela fila), RNF05 |
| 4 | Filtros e relatórios | RF05, RF11, RF12 |
| 5 | Limites e exportação | RF13 a RF15, RF17, RN09, RN10, RN11 (exportações), RN12 |
| 6 | Rota inicial, filas separadas, verificação de e-mail e dois fatores | RF18 a RF21, RN13 a RN16, RNF10 |
| 7 | Painel com gráfico, últimos gastos e filtros, e foto de perfil no cabeçalho | RF22 a RF26, RN05 (painel e foto), RN11 (foto), RN17 a RN19, RNF07 (painel), RNF11 |

Os requisitos não funcionais valem para todas as entregas em que se aplicam. A exceção é a tradução das telas de acesso do starter kit (RNF05), concluída na Entrega 3.

As migrations devem ser executadas nesta ordem: `users`, `categorias` e `gastos`. Assim, a tabela `gastos` já é criada com `user_id` e `categoria_id` obrigatórios, sem necessidade de ajustar registros depois.

A regra RN07 fica na Entrega 2 porque só pode ser aplicada e testada quando existirem gastos.

A RN11 é ampliada a cada entrega que cria novos dados do usuário. As colunas de verificação e de dois fatores ficam na própria tabela `users` e são apagadas com ela. O arquivo da foto de perfil é removido após o commit, como os arquivos exportados.

A Entrega 6 vem antes do painel porque o painel nasce protegido pela verificação de e-mail (RN13) e passa a ser o destino da rota inicial (RF21). A publicação, tratada apenas no plano de desenvolvimento, fica depois da Entrega 7.

## 9. Premissas confirmadas

As decisões abaixo foram confirmadas em 25/12/2026. Alterá-las exige uma nova versão deste documento:

1. Gastos com data futura não são aceitos. Contas a pagar ficam fora desta versão.
2. A exclusão de gastos é definitiva, sem lixeira.
3. O aviso de limite aparece apenas na tela, sem envio de e-mail.
4. O percentual de aviso é fixo em 80%.
5. O sistema registra somente gastos, sem receitas.
6. O aplicativo de celular é uma possibilidade, não um requisito desta versão.

Em 26/12/2026, o cliente pediu os recursos da versão 1.5. As escolhas ainda abertas sobre eles (se os dois fatores são obrigatórios, o tipo do gráfico, os filtros do painel e os limites da foto de perfil) estão nas decisões D10 a D15 do plano de desenvolvimento e devem ser validadas com o cliente antes do início da fase correspondente.
