# Planejamento do cliente web (monitorias-web)

Planejamento das telas do cliente PHP, feito a partir do contrato da API (`monitorias-api`, Swagger em `/docs`)
e do que o plano de execução pede para a entrega final. Versão de 05/12/2026.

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
├── config.php              URL da API
├── api.php                 chamarApi(), e() e as funções da seção 3
├── index.php               vai para sessoes.php (logado) ou login.php
├── login.php               POST /login
├── sair.php                limpa a sessão do PHP
├── sessoes.php             GET /sessoes (+ inscrever: POST /sessoes/{id}/inscricoes)
├── sessao.php              GET /sessoes/{id} + inscritos + cancelar e concluir
├── nova-sessao.php         POST /sessoes
├── editar-sessao.php       PUT /sessoes/{id}
├── minhas-inscricoes.php   GET /alunos/{id}/inscricoes + DELETE /inscricoes/{id}
├── avaliar.php             POST /inscricoes/{id}/avaliacao
├── alunos.php              GET /alunos + POST e DELETE /alunos/{id}/monitor
├── novo-aluno.php          POST /alunos
├── monitores.php           GET /monitores + PUT /monitores/{id}
├── novo-monitor.php        GET /monitores?semDisciplinas=true ou GET /monitores/{id} + PUT /monitores/{id}/disciplinas
├── disciplinas.php         GET /disciplinas + DELETE /disciplinas/{id}
├── nova-disciplina.php     POST /disciplinas
├── editar-disciplina.php   GET /disciplinas + PUT /disciplinas/{id}
├── relatorio.php           GET /relatorios/avaliacoes
├── telas/                  o HTML de cada página (mesmo nome do arquivo da lógica)
├── layout/ (cabecalho.php, rodape.php, formatar.php)
└── css/estilo.css
```

## 3. Funções que entram no `api.php`

| Função | O que faz |
|---|---|
| `exigirLogin()` | sem `$_SESSION['token']`, redireciona para `login.php`; chamada no topo de toda página, menos o login; depois chama `atualizarUsuarioLogado()` |
| `atualizarUsuarioLogado()` | `GET /me` uma vez por página (flag `static`) e guarda o resultado em `$_SESSION['usuario']`; assim quem virou monitor (ou deixou de ser) vê o menu certo sem logar de novo. Com a API fora do ar ou outro erro, fica o usuário que já estava na sessão; o 401 vai para o login |
| `usuarioLogado()` | devolve `$_SESSION['usuario']` (`id`, `nome`, `papel`, `alunoId`, `monitorId`), vindo do login e atualizado a cada página pelo `GET /me` |
| `temPapel(...$papeis)` | segue a mesma regra da API: ADMIN sempre passa e MONITOR passa onde ALUNO passa; usada no menu e para esconder botões |
| `exigirPapel(...$papeis)` | quem não tem o papel recebe uma mensagem e volta para `sessoes.php` |
| Ajuste no `chamarApi()` | se a API responder **401** a uma pessoa logada (token vencido em 8 h), limpa a sessão e manda para o login com o aviso "Sua sessão expirou" |
| `guardarAviso($tipo, $texto)` / `pegarAvisos()` | mensagem que sobrevive ao redirect; o cabeçalho pega, mostra e apaga |
| `redirecionar($endereco)` | manda o navegador para outra página (o "Redirect" do Post/Redirect/Get) |
| `paraApi($valor)` | converte o `datetime-local` do formulário (`2026-12-10T14:00`) para `2026-12-10T14:00:00` |
| `paraFormulario($valor)` | o caminho contrário, para preencher o `datetime-local` na edição |
| `jaTerminou($fim)` | compara com a hora atual de Pelotas para mostrar ou esconder "Concluir", "Cancelar inscrição" etc. |
| `errosDosCampos($resposta)` | transforma os `detalhes` de um `400` em `['campo' => 'problema']`, para mostrar cada um ao lado do seu campo |
| `textoPost()`, `textoGet()`, `idPost()`, `idGet()`, `listaPost()` | as páginas leem `$_POST`/`$_GET` só por elas: um campo que chega como lista vira `''`, e um id que não é só dígitos vira `0`. O texto vem sem trim (quem precisa chama `trim()`); o `listaPost()` é para checkboxes `nome[]` e só fica com os itens que são texto |
| `inteiroOuTexto($texto)` | número do formulário para o corpo da API: só dígitos vira inteiro; o resto (`"2.5"`, `"abc"`, vazio) vai como texto e a API responde `400` no campo (usada na nova sessão e na edição de sessão) |

As datas na tela (`dataCurta`, `dataCompleta`, `horario`) e os nomes de status e papel ficam em `layout/formatar.php`,
porque só mudam a aparência.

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
- **Tabela:** data e horário (`dataCurta` e `horario`, de `layout/formatar.php`), disciplina (o nome leva a
  `sessao.php?id=`, com o código embaixo), monitor, local, vagas livres ("3 de 10", "Lotada", ou "—" se a sessão não
  está ABERTA) e status.
- **Coluna de ações** (só para quem tem `alunoId`, ou seja, ALUNO e MONITOR): um único
  `GET /alunos/{alunoId}/inscricoes` marca as sessões em que o aluno tem inscrição ATIVA. Cada linha mostra no máximo
  uma destas opções:

  | O que aparece | Quando | Chamada |
  |---|---|---|
  | Botão "Cancelar inscrição" | inscrição ATIVA, sessão ABERTA e que ainda não terminou | `DELETE /inscricoes/{id}` |
  | Texto "Inscrito" (sem botão) | inscrição ATIVA, mas a sessão já terminou ou não está mais ABERTA (a API recusaria o cancelamento) | nenhuma |
  | Botão "Inscrever-se" | sem inscrição ATIVA, sessão ABERTA, que ainda não terminou, com vaga e que não é do próprio monitor | `POST /sessoes/{id}/inscricoes` sem corpo |

  Os dois botões são formulários POST para a própria lista (campo `acao` = `inscrever` ou `cancelar`); o PHP chama a
  API e volta para a lista **com os mesmos filtros**, com o aviso "Inscrição feita. A sessão já aparece em Minhas
  inscrições." ou "Inscrição cancelada. A vaga voltou para a sessão.". Se a leitura das inscrições falhar, a lista
  sai sem essas marcas, e um "Inscrever-se" repetido recebe o `409 JA_INSCRITO` da API.
  - Erros ao inscrever: `409 JA_INSCRITO`, `409 SEM_VAGAS`, `422 MONITOR_NA_PROPRIA_SESSAO`, `422 SESSAO_NAO_ABERTA`
    e `422 SESSAO_JA_TERMINOU`. Ao cancelar: `422 INSCRICAO_JA_CANCELADA`, `422 SESSAO_NAO_ABERTA` e
    `422 SESSAO_JA_TERMINOU` (a API não deixa cancelar depois do horário de fim). Todos mostram a mensagem da API.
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
  | Inscrever-se | aluno (não o monitor da sessão) | ABERTA, ainda não terminou, com vaga e sem inscrição ativa | `POST /sessoes/{id}/inscricoes` |
  | Cancelar inscrição | aluno inscrito | ABERTA e ainda não terminou (senão aparece "Inscrito") | `DELETE /inscricoes/{id}` |

  O Cancelar pede confirmação **na própria página**: o primeiro clique mostra
  "Tem certeza? [Sim, cancelar] [Voltar]".
- **Inscritos:** para o dono e o COORDENADOR, `GET /sessoes/{id}/inscricoes` mostra uma tabela com nome, matrícula e
  status.
- **Erros:** `422 SESSAO_NAO_ABERTA`, `422 SESSAO_JA_TERMINOU`, `422 SESSAO_NAO_TERMINOU`, `409 JA_INSCRITO`,
  `409 SEM_VAGAS`, `422 INSCRICAO_JA_CANCELADA` e `403` mostram a mensagem da API.

### 4.4 Nova sessão: `nova-sessao.php` (MONITOR e ADMIN)

- **Chamadas:** `GET /monitores/{id}`, `GET /disciplinas` e `POST /sessoes`. Só para o ADMIN,
  `GET /monitores?ativo=true` preenche o select de monitor.
- **ADMIN: o monitor vem primeiro.** Sem JavaScript, o select de disciplina não muda quando outro monitor é escolhido;
  por isso a tela tem duas etapas:
  1. `nova-sessao.php`: só o select de monitor (os ativos; quem não atende nenhuma disciplina aparece com
     "· sem disciplinas") e o botão "Continuar", um formulário GET que leva para `nova-sessao.php?monitor=ID`.
     Continuar sem escolher mostra "Escolha o monitor." embaixo do select.
  2. `nova-sessao.php?monitor=ID`: `GET /monitores/{ID}`; o nome aparece como valor fixo, com o link "Trocar monitor",
     e o select de disciplina traz só as que ele atende. O formulário faz POST para o mesmo endereço, então depois de
     um erro a tela volta com o mesmo monitor e os campos preenchidos.
  - Monitor inexistente ou id inválido no endereço (`404`/`400` da API): "Monitor não encontrado. Escolha um monitor
    da lista." e volta para a etapa 1. Monitor inativo: "Nome está inativo e não pode criar sessões." e volta para a
    etapa 1 (a API também barra com `422 MONITOR_INATIVO`).
- **MONITOR:** não escolhe monitor; vê direto o formulário com as disciplinas dele (`GET /monitores/{monitorId}` do
  login). Se essa leitura falhar, fica a lista inteira.
- **Monitor sem disciplinas:** no lugar do formulário aparece um aviso. Para o MONITOR: "Você ainda não atende
  nenhuma disciplina. Peça à coordenação para vincular." Para o ADMIN: "Nome ainda não atende nenhuma disciplina.",
  com links para `monitores.php` e "Trocar monitor".
- **MONITOR inativo:** se o `GET /monitores/{monitorId}` trouxer `ativo: false`, no lugar do formulário aparece
  "Seu cadastro de monitor está inativo. Fale com a coordenação." com o link "Voltar para sessões" (esse aviso vem
  antes do de sem disciplinas). Se a leitura falhar, o formulário aparece e a API barra com `422 MONITOR_INATIVO`.
- **Campos:** disciplina (select), início (`datetime-local`), duração (select: 30 min, 1 h, 1 h 30, 2 h, 2 h 30, 3 h,
  3 h 30 e 4 h; começa marcado em 1 h), local (texto, até 100 caracteres) e vagas (número ≥ 1). Não há campo de fim: a API calcula
  início + duração.
- **Disciplinas do monitor:** `GET /monitores/{id}` devolve `disciplinas: [ids]`, e o cliente filtra a lista de
  `GET /disciplinas`. É só para ajudar: quem garante a RN1 é a API (`422 MONITOR_NAO_ATENDE_DISCIPLINA`).
- **Corpo enviado:** `{ disciplinaId, inicio: paraApi(), duracaoMinutos, local, vagas }`, com os números passando por
  `inteiroOuTexto()` (seção 7). O MONITOR não manda `monitorId`, porque a API usa o monitor logado; o ADMIN manda o
  `monitorId` do monitor escolhido na etapa 1.
- **Sucesso (201):** aviso "Sessão criada." e redirect para `sessao.php?id=` com o id da resposta.
- **Erros:**
  - `400`: o problema aparece ao lado de cada campo (`errosDosCampos`), e o formulário volta preenchido.
  - Em cima do formulário: `409 CONFLITO_DE_HORARIO`, `422 HORARIO_NO_PASSADO`,
    `422 MONITOR_NAO_ATENDE_DISCIPLINA` e `422 MONITOR_INATIVO`.

### 4.5 Editar sessão: `editar-sessao.php?id=` (dono)

- **Chamadas:** `GET /sessoes/{id}` para preencher o formulário e `PUT /sessoes/{id}` para salvar.
- **Campos editáveis:** início, duração, local e vagas. A disciplina aparece só como texto, porque não pode ser trocada;
  ela vai no corpo com o valor original. A duração vem marcada com o `duracaoMinutos` da sessão; se for uma sessão
  antiga com duração fora da lista (ex.: 1 h 59), nenhuma opção vem marcada, uma dica mostra a duração atual e é
  preciso escolher uma das opções para salvar (sem escolher, a API devolve `400` em `duracaoMinutos`).
- **Erros:** os mesmos da tela de nova sessão, mais `422 VAGAS_MENOR_QUE_INSCRITOS`, `422 SESSAO_JA_TERMINOU` e
  `422 CAMPO_NAO_ALTERAVEL`.
- **Sucesso (200):** aviso e redirect para `sessao.php?id=`.

### 4.6 Minhas inscrições: `minhas-inscricoes.php` (ALUNO e MONITOR)

- **Chamadas:** `GET /alunos/{alunoId}/inscricoes`, com o `alunoId` do usuário logado, e `GET /disciplinas` (só
  para mostrar o código da disciplina; se falhar, a tabela sai sem ele).
- **Tabela:** disciplina, monitor, data e horário, local, status da sessão e status da inscrição.
- **Ações por linha:**

  | Botão | Quando aparece | Chamada ou destino |
  |---|---|---|
  | Cancelar inscrição | inscrição ATIVA e sessão ABERTA que ainda não terminou | `DELETE /inscricoes/{id}` (erros: `422 INSCRICAO_JA_CANCELADA` e `422 SESSAO_JA_TERMINOU`) |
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
- **Ações por linha:** link "Editar" (`novo-monitor.php?monitor=ID`, as disciplinas do monitor) e botão "Desativar"
  ou "Ativar", que chama `PUT /monitores/{id}` com `{ ativo: false|true }`.
- **Coluna Disciplinas:** "Nenhuma" quando o monitor ainda não tem disciplinas.
- **Link** para "Vincular disciplinas" (`novo-monitor.php`). Com a lista vazia (sem filtro), o link vai para
  `alunos.php`, onde se torna um aluno monitor.

### 4.9 Vincular e editar disciplinas: `novo-monitor.php` (COORDENADOR)

O monitor já existe (criado em `novo-aluno.php` ou no "Tornar monitor" de `alunos.php`, sempre sem disciplinas);
esta tela só define as disciplinas que ele atende. A mesma tela tem dois modos:

- **Cadastro** (`novo-monitor.php`, link "Vincular disciplinas" do topo de monitores): título "Vincular disciplinas",
  select só com os monitores **sem disciplinas** (`GET /monitores?semDisciplinas=true`; os inativos com
  "· inativo") e checkboxes desmarcados. Botão "Vincular disciplinas". Sem monitor escolhido, a tela chama
  `/monitores/0/disciplinas`; o `400` vem no campo `id` (o id do caminho) e aparece embaixo do select como
  "Escolha o monitor.". Se não há nenhum monitor sem disciplinas, o select fica desabilitado com a única opção
  "Nenhum monitor sem disciplinas" (texto escolhido pelo usuário), não há checkboxes nem botão de enviar, e a tela
  oferece "Tornar um aluno monitor" (`alunos.php`) e "Voltar para monitores".
- **Edição** (`novo-monitor.php?monitor=ID`, botão "Editar" de cada linha de monitores): título "Editar
  disciplinas", o nome do monitor fixo (sem select), checkboxes já marcados com as disciplinas atuais
  (`GET /monitores/{id}`) e botão "Salvar disciplinas". Nenhuma marcada deixa o monitor sem disciplinas (ele volta
  a aparecer no cadastro). Monitor inexistente: a mensagem da API e o link "Voltar para a lista de monitores".
- **Chamadas:** `GET /disciplinas` e `PUT /monitores/{id}/disciplinas` com `{ disciplinaIds: [...] }`
  (`name="disciplinaIds[]"`, cada um convertido para int). As marcadas substituem as que o monitor já atende.
- **Sucesso (200):** aviso "Disciplinas vinculadas: nome." (cadastro), "Disciplinas salvas: nome." (edição) ou
  "Monitor sem disciplinas: nome." (nenhuma marcada) e volta para monitores.
- **Erros:** `422 DISCIPLINA_COM_SESSAO_ABERTA` (desmarcou disciplina em que o monitor ainda tem sessão aberta; a
  mensagem da API diz quais e que é preciso cancelar ou concluir as sessões antes), `404 MONITOR_NAO_ENCONTRADO`,
  `404 DISCIPLINA_NAO_ENCONTRADA` e `400` com `detalhes`. Em qualquer erro o formulário volta com o que a pessoa
  marcou. A regra fica na API; a tela só mostra a mensagem.

### 4.10 Relatório: `relatorio.php` (COORDENADOR)

- **Chamadas:** `GET /relatorios/avaliacoes` e `GET /disciplinas` (só para mostrar o código da disciplina).
- **Tabela:** monitor, disciplina, média (`number_format($media, 1, ',', '')`) e quantidade.
- **Lista vazia:** "Ainda não há avaliações."

### 4.11 Alunos: `alunos.php` (COORDENADOR)

- **Chamada:** `GET /alunos` (cada aluno vem com `monitorId`, `null` se não é monitor).
- **Tabela:** nome (com a matrícula embaixo), curso e situação (Monitor ou Aluno).
- **Ações por linha:**

  | Botão | Quando aparece | Chamada |
  |---|---|---|
  | Tornar monitor | `monitorId` é `null` | `POST /alunos/{id}/monitor` sem corpo (o monitor nasce ativo e sem disciplinas) |
  | Voltar a ser aluno | `monitorId` preenchido | primeiro clique abre a confirmação (`alunos.php?confirmar=id`); o "Sim" chama `DELETE /alunos/{id}/monitor` |

- **Erros:** `409 ALUNO_JA_E_MONITOR`, `404 ALUNO_NAO_E_MONITOR` e `422 MONITOR_TEM_SESSOES` (o monitor já tem sessões,
  de qualquer status) aparecem como aviso, com a mensagem da API.
- **Link** para "Novo aluno".

### 4.12 Novo aluno: `novo-aluno.php` (COORDENADOR)

- **Chamada:** `POST /alunos` com `{ nome, email, matricula, curso, senha, monitor: true|false }`. Cria também o login
  da pessoa; como monitor, ela começa sem disciplinas.
- **Campos:** nome, e-mail, matrícula, curso, senha e o radio "Cadastrar como" (Aluno ou Monitor). A senha nunca
  volta preenchida.
- **Erros:** `400` com `detalhes` embaixo de cada campo; `409 EMAIL_JA_CADASTRADO` e `409 MATRICULA_JA_CADASTRADA`
  em cima do formulário.

### 4.13 Disciplinas: `disciplinas.php` (COORDENADOR)

- **Chamada:** `GET /disciplinas` (a API já manda ordenadas pelo código).
- **Tabela:** código e nome.
- **Ações por linha:**

  | Botão | Chamada |
  |---|---|
  | Editar | abre `editar-disciplina.php?id=` |
  | Excluir | primeiro clique abre a confirmação (`disciplinas.php?confirmar=id`); o "Sim" chama `DELETE /disciplinas/{id}` |

- **Erros:** `422 DISCIPLINA_EM_USO` (algum monitor atende a disciplina ou ela tem sessões, de qualquer status) e
  `404 DISCIPLINA_NAO_ENCONTRADA` aparecem como aviso, com a mensagem da API.
- **Lista vazia:** "Ainda não há disciplinas." + "Cadastrar disciplina".
- **Link** para "Nova disciplina".

### 4.14 Nova disciplina: `nova-disciplina.php` (COORDENADOR)

- **Chamada:** `POST /disciplinas` com `{ codigo, nome }`. A API tira os espaços em volta e guarda o código em
  maiúsculas; a tela manda o que foi digitado.
- **Campos:** código (com a dica "Como ADS105 ou ADS-105. Letras sem acento e números, com hífen só entre eles...") e nome. Os dois campos ficam
  em `telas/campos-disciplina.php`, usado também na edição.
- **Erros:** `400` com `detalhes` embaixo de cada campo (foco no primeiro); `409 DISCIPLINA_JA_CADASTRADA` em cima
  do formulário. Deu certo: volta para `disciplinas.php` com o aviso "Disciplina cadastrada: ADS105 · Nome.".

### 4.15 Editar disciplina: `editar-disciplina.php?id=` (COORDENADOR)

- **Chamadas:** `GET /disciplinas` (não existe `GET /disciplinas/{id}`; a disciplina sai da lista) e
  `PUT /disciplinas/{id}` com `{ codigo, nome }`.
- **Campos:** os mesmos da nova disciplina, já preenchidos.
- **Erros:** `400` embaixo de cada campo; `409 DISCIPLINA_JA_CADASTRADA` em cima do formulário. Disciplina que não
  existe (ou foi excluída enquanto a tela estava aberta, `404`): volta para a lista com aviso de erro. Deu certo: volta
  para `disciplinas.php` com o aviso "Disciplina alterada: ADS105 · Nome.".

## 5. Menu por papel

| Item | ALUNO | MONITOR | COORDENADOR | ADMIN |
|---|:-:|:-:|:-:|:-:|
| Sessões | ✓ | ✓ | ✓ | ✓ |
| Nova sessão | | ✓ | | ✓ |
| Minhas inscrições | ✓ | ✓ | | |
| Alunos | | | ✓ | ✓ |
| Monitores | | | ✓ | ✓ |
| Disciplinas | | | ✓ | ✓ |
| Relatório | | | ✓ | ✓ |
| Nome do usuário, papel e "Sair" | ✓ | ✓ | ✓ | ✓ |

O ADMIN fica sem "Minhas inscrições" porque não é aluno.

## 6. Cobertura da API

| Método | Endpoints usados pelo cliente |
|---|---|
| **GET** | `/me`, `/disciplinas`, `/alunos`, `/monitores`, `/monitores/{id}`, `/sessoes`, `/sessoes/{id}`, `/sessoes/{id}/inscricoes`, `/alunos/{id}/inscricoes`, `/relatorios/avaliacoes` |
| **POST** | `/login`, `/sessoes`, `/disciplinas`, `/alunos`, `/alunos/{id}/monitor`, `/sessoes/{id}/inscricoes`, `/inscricoes/{id}/avaliacao` |
| **PUT** | `/sessoes/{id}`, `/sessoes/{id}/concluir`, `/monitores/{id}`, `/monitores/{id}/disciplinas`, `/disciplinas/{id}` |
| **DELETE** | `/sessoes/{id}`, `/inscricoes/{id}`, `/alunos/{id}/monitor`, `/disciplinas/{id}` |

As telas usam 26 dos 27 endpoints da API. Só `POST /monitores` (aluno vira monitor já com disciplinas) fica de
fora: na tela, o monitor é criado sem disciplinas e elas são vinculadas depois.

## 7. Cuidados técnicos

1. **Tipos:** o formulário entrega texto (`"10"`), e a API exige inteiro. Converta com `(int)` antes de enviar
   `alunoId`, `nota` e `disciplinaIds`. Nos números da sessão (`vagas`, `duracaoMinutos`, `disciplinaId`)
   use `inteiroOuTexto()` (em `api.php`): só dígitos vira inteiro e o resto (`"2.5"`, `"abc"`, vazio) vai como texto, para a API
   responder `400` no campo. O `(int)` transformava `"2.5"` em 2 e `"abc"` em 0 sem avisar.
2. **Booleano na query:** `http_build_query(['ativo' => true])` vira `ativo=1`. Mande a string `'true'` ou `'false'`.
3. **Filtros vazios:** não mande `disciplina=` vazio, porque a API responde 400. Use `array_filter($filtros)`.
4. **Corpo vazio:** no `POST /sessoes/{id}/inscricoes`, chame `chamarApi('POST', ..., null)`. Um `[]` vazio vira o
   JSON `[]`, que é uma lista e não um objeto.
5. **Escape:** todo texto vindo da API passa por `e()`.
6. **Ids na URL:** leia o id com `idGet('id')` (ou `idPost`) antes de montar o caminho: só dígitos vira inteiro, o
   resto vira `0` (e a API responde `400`/`404`). Assim ninguém injeta `../` no caminho da API.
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

Isso pediria um script SQL (por exemplo `database/dados_apresentacao.sql`), no estilo do `usuarios_teste.sql`, que
possa rodar de novo sem erro. Esse script não foi feito; a alternativa usada no `ROTEIRO_APRESENTACAO.md` é a pasta
"06 - Avaliação" da coleção do Insomnia: as duas primeiras requisições criam uma sessão do Bruno que começa em
10 segundos e inscrevem o Diego. Como a menor duração aceita é 30 minutos, isso precisa ser feito **pelo menos
30 minutos antes** da demonstração (e o Diego não consegue mais cancelar essa inscrição depois do fim, o que não
atrapalha o roteiro).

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
