# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado atual

O projeto (Controle de Gastos pessoais) ainda está na fase de planejamento: não há código, `compose.yaml` nem comandos de build ou teste. A fonte da verdade são os documentos em `docs/`:

- `docs/requisitos-controle-de-gastos.md`: requisitos (RF, RN, RNF), histórias de usuário, modelo de dados e plano de entregas
- `docs/adr-0001-arquitetura.md`: decisões de arquitetura
- `docs/plano-de-desenvolvimento.md`: fases 0 a 6, com tarefas, critérios de aceite (`CA`), testes automatizados (`T`) e verificações manuais (`M`) numerados por fase

A estrutura prevista na ADR coloca a própria ADR em `docs/adr/`, mas por enquanto ela fica na raiz de `docs/`. Ao criar código, atualize esta seção com os comandos reais (subir o Docker, rodar o Pest, rodar um único teste e o lint).

Documentação, nomes de domínio (`Gasto`, `Categoria`, `Exportacao`, `CriarGasto`) e mensagens ao usuário são em português.

## Arquitetura decidida (ADR 0001)

- Uma única aplicação **Laravel + Inertia + Vue.js**, criada a partir do starter kit oficial com Vue. Não há API separada, Vue Router nem Pinia, a menos que surja necessidade. As rotas ficam em `routes/web.php`, e os controllers chamam `Inertia::render('Gastos/Index', [...])`.
- **Monorepo**: a aplicação Laravel fica em `web/` (sem `.git` próprio). Dockerfiles e Nginx ficam em `docker/` e `compose.yaml` na raiz. `mobile/` só será criada se o app de celular for aprovado, o que exige uma nova ADR.
- **MySQL**, **Redis + Horizon** para filas, tudo em **Docker Compose**. Os serviços entram aos poucos: `nginx`, `app`, `vite`, `mysql` e `mailpit` na Fase 0; `redis`, `horizon` e `scheduler` na Fase 3. Até a Fase 3, use `QUEUE_CONNECTION=sync`.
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
- A exclusão de conta (RN11) apaga, na mesma transação e nesta ordem, exportações, gastos, categorias e usuário. Os arquivos CSV são removidos após o commit. Amplie essa Action a cada fase que criar novos dados do usuário.
- Jobs são idempotentes e enviados somente após o commit da transação. Exportação CSV: job na fila, armazenamento privado, tela de status, link válido por 24 h e limpeza agendada pelo `scheduler`. Células iniciadas por `=` são tratadas como texto.
- O painel do Horizon tem acesso restrito fora do ambiente local. Faça `php artisan horizon:terminate` a cada deploy.
- O contêiner `vite` precisa de uma imagem com Node e PHP, caso o starter kit use Wayfinder.
- Recursos do starter kit fora dos requisitos (verificação de e-mail, 2FA) devem ser desativados.

## Fluxo de trabalho (plano, seção 3)

- Crie uma branch a partir da `main` (`feature/<nome>`) e abra um PR mesmo trabalhando sozinho. Integre somente com os testes passando.
- Uma fase só termina quando os critérios de aceite dela são atendidos, os testes da fase e das anteriores passam na CI, as telas funcionam a partir de 360 px, os erros aparecem em português junto ao campo e o README e os documentos estão atualizados.
- Mudanças de arquitetura depois do início do desenvolvimento geram uma nova ADR, em vez de revisar a ADR 0001.
