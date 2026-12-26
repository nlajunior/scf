# Documento de Requisitos: Controle de Gastos

| Campo | Valor |
|---|---|
| Versão | 1.4 |
| Data | 25/12/2026 |
| Status | Premissas confirmadas em 25/12/2026 |
| Tecnologia | Laravel com Inertia e Vue.js, MySQL, Redis e Docker |
| Documento relacionado | `adr-0001-arquitetura.md` |

**Histórico de versões**

| Versão | Mudança |
|---|---|
| 1.0 | Versão inicial |
| 1.1 | Tecnologia e plano de entregas alinhados à ADR 0001; possível aplicativo de celular registrado como evolução futura |
| 1.2 | Premissas da seção 9 confirmadas; categorias passam a ser entregues antes dos gastos |
| 1.3 | Categorias iniciais (RF07) antecipadas da Entrega 5 para a Entrega 1 |
| 1.4 | Exclusão de conta (RF16, RN11), tela de exportações (RF17, RN12) e fuso horário da RN02 |

## 1. Introdução

### 1.1 Objetivo

Definir o que o sistema de controle de gastos pessoais deve fazer, servindo de base para o desenvolvimento e os testes.

### 1.2 Problema

Quem não registra os gastos tem dificuldade para saber quanto gastou no mês, em que gastou e quando passou do planejado.

### 1.3 Escopo

**Incluído:**

- Cadastro e autenticação de usuários
- Registro, consulta, edição e exclusão de gastos
- Organização por categorias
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

### 1.4 Glossário

| Termo | Definição |
|---|---|
| Gasto | Saída de dinheiro registrada pelo usuário, com descrição, valor, data e categoria |
| Categoria | Agrupamento de gastos, como Alimentação ou Transporte |
| Limite | Valor máximo que o usuário planeja gastar em uma categoria por mês |
| Período | Intervalo entre uma data inicial e uma data final, ambas incluídas |

## 2. Atores

| Ator | Descrição |
|---|---|
| Visitante | Pessoa não autenticada. Pode criar conta, entrar e recuperar a senha |
| Usuário | Pessoa autenticada. Gerencia os próprios gastos, categorias e limites |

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

### 3.4 Relatórios e limites

| ID | Requisito | Prioridade |
|---|---|---|
| RF11 | O sistema deve exibir o total gasto no mês selecionado, usando o mês atual como padrão | Alta |
| RF12 | O sistema deve exibir o total por categoria no mês selecionado | Média |
| RF13 | O sistema deve permitir definir um limite mensal por categoria | Baixa |
| RF14 | O sistema deve exibir um aviso quando os gastos do mês atingirem 80% do limite e outro quando o ultrapassarem | Baixa |
| RF15 | O sistema deve exportar em CSV os gastos exibidos no filtro atual | Baixa |
| RF17 | O sistema deve gerar a exportação em segundo plano e exibir uma tela com o status e o link para baixar o arquivo | Baixa |

## 4. Regras de negócio

| ID | Regra |
|---|---|
| RN01 | O valor do gasto deve ser maior que zero e ter no máximo duas casas decimais |
| RN02 | A data do gasto não pode ser futura, considerando o fuso `America/Fortaleza` |
| RN03 | A descrição é obrigatória e deve ter de 3 a 255 caracteres |
| RN04 | Todo gasto pertence a um único usuário e a uma única categoria |
| RN05 | O usuário só pode acessar os próprios gastos, categorias e limites |
| RN06 | Um usuário não pode ter duas categorias com o mesmo nome |
| RN07 | Uma categoria com gastos vinculados não pode ser excluída |
| RN08 | O e-mail deve ser único no sistema |
| RN09 | O limite é opcional, deve ser maior que zero e vale para todos os meses até ser alterado |
| RN10 | Ultrapassar o limite gera um aviso, mas não impede o cadastro do gasto |
| RN11 | A exclusão da conta é definitiva e apaga todos os dados do usuário: gastos, categorias, limites e exportações |
| RN12 | O arquivo exportado fica disponível por 24 horas e só pode ser baixado pelo usuário que o solicitou |

## 5. Requisitos não funcionais

| ID | Categoria | Requisito |
|---|---|---|
| RNF01 | Segurança | As senhas devem ser armazenadas com hash |
| RNF02 | Segurança | Todos os formulários devem ter proteção contra CSRF |
| RNF03 | Segurança | A validação deve ocorrer no servidor, mesmo que também exista no navegador |
| RNF04 | Usabilidade | As telas devem funcionar em larguras a partir de 360 px |
| RNF05 | Usabilidade | As mensagens de erro devem estar em português e aparecer junto ao campo correspondente |
| RNF06 | Usabilidade | Valores devem ser exibidos como R$ 1.234,56 e datas como dd/mm/aaaa |
| RNF07 | Desempenho | A listagem deve carregar em até 2 segundos com 10.000 gastos cadastrados para o usuário |
| RNF08 | Confiabilidade | Valores monetários devem ser armazenados em tipo decimal, nunca em ponto flutuante |
| RNF09 | Manutenção | Os requisitos de prioridade alta devem ter testes automatizados |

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
        string password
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

## 8. Plano de entregas

| Entrega | Conteúdo | Requisitos |
|---|---|---|
| 0 | Monorepo, Docker e starter kit do Laravel, com cadastro, login, recuperação de senha e exclusão de conta | RF08 a RF10, RF16, RN08 |
| 1 | CRUD de categorias por usuário, com validação, isolamento dos dados e categorias iniciais | RF06, RF07, RN05 (categorias), RN06, RN11 (categorias) |
| 2 | CRUD de gastos por usuário, já vinculados a uma categoria | RF01 a RF04, RN01 a RN04, RN05 (gastos), RN07, RN11 (gastos) |
| 3 | Filas com Redis e Horizon, e telas de acesso em português | RF10 (envio do e-mail pela fila), RNF05 |
| 4 | Filtros e relatórios | RF05, RF11, RF12 |
| 5 | Limites e exportação | RF13 a RF15, RF17, RN09, RN10, RN11 (exportações), RN12 |

Os requisitos não funcionais valem para todas as entregas em que se aplicam. A exceção é a tradução das telas de acesso do starter kit (RNF05), concluída na Entrega 3.

As migrations devem ser executadas nesta ordem: `users`, `categorias` e `gastos`. Assim, a tabela `gastos` já é criada com `user_id` e `categoria_id` obrigatórios, sem necessidade de ajustar registros depois.

A regra RN07 fica na Entrega 2 porque só pode ser aplicada e testada quando existirem gastos.

A RN11 é ampliada a cada entrega que cria novos dados do usuário.

## 9. Premissas confirmadas

As decisões abaixo foram confirmadas em 25/12/2026. Alterá-las exige uma nova versão deste documento:

1. Gastos com data futura não são aceitos. Contas a pagar ficam fora desta versão.
2. A exclusão de gastos é definitiva, sem lixeira.
3. O aviso de limite aparece apenas na tela, sem envio de e-mail.
4. O percentual de aviso é fixo em 80%.
5. O sistema registra somente gastos, sem receitas.
6. O aplicativo de celular é uma possibilidade, não um requisito desta versão.
