# Planejamento do cliente web (monitorias-web)

Planejamento das telas do cliente PHP, feito a partir do contrato da API (`monitorias-api`, Swagger em `/docs`)
e do que o plano de execução pede para a entrega final. Versão de 04/12/2026.

## 1. Ponto de partida

O plano de execução pede, na entrega final, um cliente em PHP que consuma a API e que sirva para demonstrar
**GET, POST, PUT e DELETE**. Este planejamento cobre isso e aproveita o resto da API (login, papéis, inscrições,
avaliações).

**Decisões de arquitetura**

- **O cliente não guarda regra de negócio.** Quem valida e decide é a API. O cliente monta a requisição e mostra
  a resposta. Isso mantém as camadas separadas, que é um critério da banca.
- **Todas as chamadas passam pelo `chamarApi()`**, com cURL no servidor PHP. O navegador nunca fala direto com a API.
- **Formulários HTML só enviam GET e POST.** O PHP recebe o POST e chama a API com PUT ou DELETE. Vale explicar
  isso na apresentação.
- **Toda ação usa Post/Redirect/Get.** Depois de um POST que deu certo, o PHP guarda uma mensagem na sessão e
  redireciona. Assim, um F5 não reenvia o formulário.

## 2. Estrutura de arquivos

```
monitorias-web/
├── config.php              (feito) URL da API
├── api.php                 (feito) chamarApi() e e(); ganha as funções da seção 3
├── index.php               (feito, muda) hoje testa a conexão; passa a ir para sessoes.php ou login.php
├── login.php               POST /login
├── sair.php                limpa a sessão do PHP
├── sessoes.php             GET /sessoes (+ inscrever: POST /sessoes/{id}/inscricoes)
├── sessao.php              GET /sessoes/{id} + inscritos + cancelar e concluir
├── nova-sessao.php         POST /sessoes
├── editar-sessao.php       PUT /sessoes/{id}
├── minhas-inscricoes.php   GET /alunos/{id}/inscricoes + DELETE /inscricoes/{id}
├── avaliar.php             POST /inscricoes/{id}/avaliacao
├── monitores.php           GET /monitores + PUT /monitores/{id}
├── novo-monitor.php        GET /alunos + POST /monitores
├── relatorio.php           GET /relatorios/avaliacoes
├── layout/ (cabecalho.php, rodape.php)
└── css/estilo.css
```

## 3. Funções que entram no `api.php`

| Função | O que faz |
|---|---|
| `exigirLogin()` | sem `$_SESSION['token']`, redireciona para `login.php`; chamada no topo de toda página, menos o login |
| `usuarioLogado()` | devolve `$_SESSION['usuario']` (`id`, `nome`, `papel`, `alunoId`, `monitorId`), vindo do login |
| `temPapel(...$papeis)` | segue a mesma regra da API: ADMIN sempre passa e MONITOR passa onde ALUNO passa; usada no menu e para esconder botões |
| `exigirPapel(...$papeis)` | quem não tem o papel recebe uma mensagem e volta para `sessoes.php` |
| Ajuste no `chamarApi()` | se a API responder **401** a uma pessoa logada (token vencido em 8 h), limpa a sessão e manda para o login com o aviso "Sua sessão expirou" |
| `guardarAviso($tipo, $texto)` / `mostrarAvisos()` | mensagem que sobrevive ao redirect; o cabeçalho mostra e apaga |
| `paraApi($valor)` | converte o `datetime-local` do formulário (`2026-12-10T14:00`) para `2026-12-10T14:00:00` |
| `paraTela($valor)` | converte `2026-12-10T14:00:00` para `10/12/2026 14:00` |
| `jaTerminou($fim)` | compara com a hora atual de Pelotas para mostrar ou esconder "Concluir" |
| `erroDoCampo($resposta, $campo)` | procura em `detalhes` o problema de um campo, para mostrar ao lado dele |

## 4. Telas

### 4.1 Login: `login.php` (todos)

- **Chamada:** `POST /login` com `{ email, senha }`.
- **Sucesso (200):** guarda `token` e `usuario` na `$_SESSION`, chama `session_regenerate_id()` e vai para `sessoes.php`.
- **Erros:** `401 LOGIN_INVALIDO` mostra "E-mail ou senha inválidos."; `400` mostra os `detalhes`; status 0 mostra
  que a API está fora do ar.
- **`sair.php`:** `session_destroy()` e volta ao login. A API não tem logout; o cliente só descarta o token, como diz
  o README da API.

### 4.2 Lista de sessões: `sessoes.php` (todos)

- **Chamadas:** `GET /disciplinas` (para o select do filtro) e `GET /sessoes?disciplina=&status=&data=`.
- **Filtros:** formulário GET com select de disciplina, select de status (ABERTA, CANCELADA, CONCLUIDA) e
  `<input type="date">`. Os filtros vazios saem da query (`array_filter`) antes do `http_build_query`.
- **Tabela:** disciplina, monitor, data e horário (`paraTela`), local, vagas disponíveis/vagas e status. A linha leva
  a `sessao.php?id=`.
- **Botão "Inscrever-se"** (ALUNO e MONITOR): aparece quando a sessão está ABERTA, ainda não terminou, tem vaga e
  não é do próprio monitor. Faz `POST /sessoes/{id}/inscricoes` sem corpo.
  - Erros: `409 JA_INSCRITO`, `409 SEM_VAGAS`, `422 MONITOR_NA_PROPRIA_SESSAO` e `422 SESSAO_NAO_ABERTA` mostram a
    mensagem da API.
- **Lista vazia:** "Nenhuma sessão encontrada com esses filtros."
- **Botão "Nova sessão"** só para MONITOR e ADMIN.

### 4.3 Detalhe da sessão: `sessao.php?id=` (todos)

- **Chamada:** `GET /sessoes/{id}`. Um `404 SESSAO_NAO_ENCONTRADA` mostra a mensagem e um link de volta.
- **Ações** (dono = MONITOR com `monitorId` igual ao da sessão, ou ADMIN):

  | Botão | Quem vê | Quando aparece | Chamada |
  |---|---|---|---|
  | Editar | dono | ABERTA e ainda não terminou | link para `editar-sessao.php` |
  | Cancelar | dono e COORDENADOR | ABERTA e ainda não terminou | `DELETE /sessoes/{id}` |
  | Concluir | dono e COORDENADOR | ABERTA e já terminou | `PUT /sessoes/{id}/concluir` |

  O Cancelar pede confirmação **na própria página**: o primeiro clique mostra
  "Tem certeza? [Sim, cancelar] [Voltar]".
- **Inscritos:** para o dono e o COORDENADOR, `GET /sessoes/{id}/inscricoes` mostra uma tabela com nome, matrícula e
  status.
- **Erros:** `422 SESSAO_NAO_ABERTA`, `422 SESSAO_JA_TERMINOU`, `422 SESSAO_NAO_TERMINOU` e `403` mostram a mensagem
  da API.

### 4.4 Nova sessão: `nova-sessao.php` (MONITOR e ADMIN)

- **Chamadas:** `GET /disciplinas` e `POST /sessoes`. Só para o ADMIN, `GET /monitores?ativo=true` preenche um select
  de monitor.
- **Campos:** disciplina (select), início e fim (`datetime-local`), local (texto, até 100 caracteres) e vagas
  (número ≥ 1).
- **Disciplinas do monitor:** convém mostrar só as que ele atende. `GET /monitores/{monitorId}` devolve
  `disciplinas: [ids]`, e o cliente filtra a lista. Mesmo assim a API confere a RN1.
- **Corpo enviado:** `{ disciplinaId: (int), inicio: paraApi(), fim: paraApi(), local, vagas: (int) }`. O MONITOR
  não manda `monitorId`, porque a API usa o monitor logado.
- **Sucesso (201):** aviso "Sessão criada." e redirect para `sessao.php?id=` com o id da resposta.
- **Erros:**
  - `400`: o problema aparece ao lado de cada campo (`erroDoCampo`), e o formulário volta preenchido.
  - Em cima do formulário: `409 CONFLITO_DE_HORARIO`, `422 HORARIO_NO_PASSADO`,
    `422 MONITOR_NAO_ATENDE_DISCIPLINA` e `422 MONITOR_INATIVO`.

### 4.5 Editar sessão: `editar-sessao.php?id=` (dono)

- **Chamadas:** `GET /sessoes/{id}` para preencher o formulário e `PUT /sessoes/{id}` para salvar.
- **Campos editáveis:** início, fim, local e vagas. A disciplina aparece só como texto, porque não pode ser trocada;
  ela vai no corpo com o valor original.
- **Erros:** os mesmos da tela de nova sessão, mais `422 VAGAS_MENOR_QUE_INSCRITOS`, `422 SESSAO_JA_TERMINOU` e
  `422 CAMPO_NAO_ALTERAVEL`.
- **Sucesso (200):** aviso e redirect para `sessao.php?id=`.

### 4.6 Minhas inscrições: `minhas-inscricoes.php` (ALUNO e MONITOR)

- **Chamada:** `GET /alunos/{alunoId}/inscricoes`, com o `alunoId` do usuário logado.
- **Tabela:** disciplina, monitor, data e horário, local, status da sessão e status da inscrição.
- **Ações por linha:**

  | Botão | Quando aparece | Chamada ou destino |
  |---|---|---|
  | Cancelar inscrição | inscrição ATIVA e sessão ABERTA | `DELETE /inscricoes/{id}` (erro: `422 INSCRICAO_JA_CANCELADA`) |
  | Avaliar | inscrição ATIVA e sessão CONCLUIDA | `avaliar.php?inscricao=` |

  A API não informa se a inscrição já foi avaliada. Por isso o botão "Avaliar" sempre aparece nesse caso, e o
  `409 JA_AVALIADA` é mostrado como mensagem.
- **Lista vazia:** "Você ainda não se inscreveu em nenhuma sessão."

### 4.7 Avaliar: `avaliar.php?inscricao=` (ALUNO e MONITOR)

- **Chamada:** `POST /inscricoes/{id}/avaliacao` com `{ nota: (int), comentario }`.
- **Campos:** nota de 1 a 5 (radio) e comentário opcional (`textarea`, até 500 caracteres). Se o comentário vier
  vazio, não vai no corpo.
- **Sucesso (201):** aviso "Avaliação registrada." e volta para minhas inscrições.
- **Erros:** `409 JA_AVALIADA`, `422 SESSAO_NAO_CONCLUIDA`, `422 INSCRICAO_JA_CANCELADA` e `403`.

### 4.8 Monitores: `monitores.php` (COORDENADOR)

- **Chamadas:** `GET /disciplinas` (para mostrar o nome em vez do id), `GET /monitores?ativo=true|false` e
  `GET /monitores?disciplina=`.
- **Tabela:** nome, disciplinas (os ids traduzidos em nomes) e situação (ativo ou inativo).
- **Ação:** botão "Desativar" ou "Ativar" chama `PUT /monitores/{id}` com `{ ativo: false|true }`.
- **Link** para "Novo monitor".

### 4.9 Novo monitor: `novo-monitor.php` (COORDENADOR)

- **Chamadas:** `GET /alunos`, `GET /disciplinas` e `POST /monitores` com `{ alunoId, disciplinaIds: [...] }`.
- **Campos:** select de aluno e checkboxes de disciplinas (`name="disciplinaIds[]"`, cada um convertido para int).
- **Erros:** `409 ALUNO_JA_E_MONITOR`, `404 ALUNO_NAO_ENCONTRADO`, `404 DISCIPLINA_NAO_ENCONTRADA` e `400` com
  `detalhes`.

### 4.10 Relatório: `relatorio.php` (COORDENADOR)

- **Chamada:** `GET /relatorios/avaliacoes`.
- **Tabela:** monitor, disciplina, média (`number_format($media, 1, ',', '')`) e quantidade.
- **Lista vazia:** "Ainda não há avaliações."

## 5. Menu por papel

| Item | ALUNO | MONITOR | COORDENADOR | ADMIN |
|---|:-:|:-:|:-:|:-:|
| Sessões | ✓ | ✓ | ✓ | ✓ |
| Nova sessão | | ✓ | | ✓ |
| Minhas inscrições | ✓ | ✓ | | |
| Monitores | | | ✓ | ✓ |
| Relatório | | | ✓ | ✓ |
| Nome do usuário, papel e "Sair" | ✓ | ✓ | ✓ | ✓ |

O ADMIN fica sem "Minhas inscrições" porque não é aluno.

## 6. Cobertura da API

| Método | Endpoints usados pelo cliente |
|---|---|
| **GET** | `/disciplinas`, `/alunos`, `/monitores`, `/monitores/{id}`, `/sessoes`, `/sessoes/{id}`, `/sessoes/{id}/inscricoes`, `/alunos/{id}/inscricoes`, `/relatorios/avaliacoes` |
| **POST** | `/login`, `/sessoes`, `/monitores`, `/sessoes/{id}/inscricoes`, `/inscricoes/{id}/avaliacao` |
| **PUT** | `/sessoes/{id}`, `/sessoes/{id}/concluir`, `/monitores/{id}` |
| **DELETE** | `/sessoes/{id}`, `/inscricoes/{id}` |

As telas usam os 19 endpoints da API.

## 7. Cuidados técnicos

1. **Tipos:** o formulário entrega texto (`"10"`), e a API exige inteiro. Converta com `(int)` antes de enviar
   `vagas`, `disciplinaId`, `alunoId`, `nota` e `disciplinaIds`.
2. **Booleano na query:** `http_build_query(['ativo' => true])` vira `ativo=1`. Mande a string `'true'` ou `'false'`.
3. **Filtros vazios:** não mande `disciplina=` vazio, porque a API responde 400. Use `array_filter($filtros)`.
4. **Corpo vazio:** no `POST /sessoes/{id}/inscricoes`, chame `chamarApi('POST', ..., null)`. Um `[]` vazio vira o
   JSON `[]`, que é uma lista e não um objeto.
5. **Escape:** todo texto vindo da API passa por `e()`.
6. **Ids na URL:** converta `$_GET['id']` com `(int)` antes de montar o caminho. Assim ninguém injeta `../` no
   caminho da API.
7. **Horário:** a API trabalha na hora de Pelotas sem fuso. No PHP, `date_default_timezone_set('America/Sao_Paulo')`
   no `config.php`.

## 8. Ordem de implementação

A apresentação é em 05/12. A ordem abaixo põe primeiro o que vale nota.

| Fase | Telas | Por quê |
|---|---|---|
| **1. Essencial** | funções do `api.php` → login e sair → `sessoes.php` → `sessao.php` (cancelar e concluir) → `nova-sessao.php` → `editar-sessao.php` | cobre GET, POST, PUT e DELETE só com sessões, que é o fluxo principal |
| **2. Aluno** | inscrever (dentro de `sessoes.php`) → `minhas-inscricoes.php` → `avaliar.php` | mostra o problema do cenário resolvido: o aluno encontra a monitoria e avalia |
| **3. Coordenação** | `relatorio.php` → `monitores.php` → `novo-monitor.php` | os dados que a coordenação não tinha |

## 9. Roteiro da demonstração e preparação dos dados

**O problema:** a API não deixa criar uma sessão no passado (`HORARIO_NO_PASSADO`) nem concluir uma que ainda não
terminou. Então, ao vivo, não dá para criar uma sessão e concluí-la em seguida. Para mostrar "Concluir" e "Avaliar",
o banco precisa ter antes da apresentação:

- uma sessão **ABERTA que já terminou**, com o Diego inscrito (inscrição ATIVA), para concluir e avaliar;
- uma sessão **futura com vagas**, para o Diego se inscrever ao vivo.

Isso pede um script SQL (por exemplo `database/dados_apresentacao.sql`), no estilo do `usuarios_teste.sql`, que
possa rodar de novo sem erro.

**Roteiro sugerido (cerca de 6 minutos):**

| Quem entra | O que faz | Método demonstrado |
|---|---|---|
| Ana (monitora) | lista as sessões com filtro | GET |
| Ana | cria uma sessão | POST |
| Ana | tenta criar uma sessão em horário que conflita e mostra o 409 | regra de negócio |
| Ana | edita a sessão | PUT |
| Ana | cancela a sessão | DELETE |
| Diego (aluno) | inscreve-se em uma sessão e vê a vaga diminuir | POST |
| Diego | cancela a inscrição | DELETE |
| Coordenação | conclui a sessão já terminada | PUT |
| Diego | avalia a sessão | POST |
| Coordenação | abre o relatório | GET |
| — | desliga a API e mostra o aviso de "fora do ar" | — |
