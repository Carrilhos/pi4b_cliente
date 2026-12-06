# Cliente web de Monitorias Acadêmicas

Cliente em PHP da API de monitorias (UCPel - ADS). Não acessa o banco: todas as telas buscam e enviam
os dados pela API REST (`monitorias-api`), com cURL.

## Requisitos

- PHP 8.0 ou superior, com a extensão **curl** ativada
- A API de monitorias rodando (por padrão em `http://localhost:3000`)

No Windows, o jeito mais rápido de instalar o PHP é `winget install PHP.PHP.8.3`. Depois, no `php.ini`
(se não existir, copie o `php.ini-development` para `php.ini` na pasta do PHP), tire o `;` do começo das linhas
`extension_dir = "ext"` e `extension=curl`. Para conferir: `php -m` precisa listar `curl`.

## Configuração

O endereço da API vem da variável de ambiente `API_URL`. Sem ela, o cliente usa `http://localhost:3000`
(veja `config.php`).

```bash
# Linux/macOS
API_URL=https://api.exemplo.com php -S localhost:8000

# Windows (PowerShell)
$env:API_URL = "https://api.exemplo.com"; php -S localhost:8000
```

No deploy, defina `API_URL` no painel do provedor (ou no ambiente do servidor). No Apache, use
`SetEnv API_URL https://api.exemplo.com` no VirtualHost ou no `.htaccess`. No Nginx com PHP-FPM, use
`fastcgi_param API_URL https://api.exemplo.com;` (ou `env[API_URL] = ...` no pool do FPM, com `clear_env = no`).

## Como rodar

Com a API já rodando, dentro desta pasta:

```bash
php -S localhost:8000
```

Abra `http://localhost:8000` e entre com um usuário de teste (senha `senha123`): `ana.souza@exemplo.edu.br`
(monitora), `diego.rocha@exemplo.edu.br` (aluno), `coordenacao@exemplo.edu.br` (coordenação) ou `admin@exemplo.edu.br`.
Se a API estiver desligada, a tela mostra uma mensagem em vez de um erro do PHP.

## Deploy no Render (grátis)

O cliente roda no Render como container (Docker), a partir do `Dockerfile` e do `Caddyfile`. O build é feito
nos servidores do Render, então não precisa ter Docker na máquina.

1. No [Render](https://render.com), **New → Web Service** e escolha este repositório.
2. Em **Language**, escolha **Docker** e o plano **Free**.
3. Em **Environment Variables**, crie `API_URL` com o endereço público da API (sem barra no final).
4. Clique em **Deploy Web Service**. Cada push na branch principal faz um deploy novo.

No plano grátis, o serviço dorme depois de 15 minutos sem acesso e o próximo acesso leva até um minuto.
Quando ele dorme ou reinicia, quem estava logado precisa entrar de novo (a sessão do PHP fica em arquivo,
dentro do container).

## Estrutura

Cada página tem duas partes: a **lógica** (na raiz) e a **tela** (em `telas/`). Assim o visual pode ser trocado
(`telas/`, `layout/` e `css/`) sem mexer no que conversa com a API.

```
monitorias-web/
├── config.php              # URL da API (variável API_URL), tempos de espera e fuso horário
├── api.php                 # chamarApi() com cURL, login e papéis, avisos, datas e e()
├── index.php               # manda para as sessões (logado) ou para o login
├── login.php, sair.php
├── sessoes.php, sessao.php, nova-sessao.php, editar-sessao.php
├── minhas-inscricoes.php, avaliar.php
├── alunos.php, novo-aluno.php
├── monitores.php, novo-monitor.php   # novo-monitor.php?monitor=ID edita as disciplinas do monitor
├── disciplinas.php, nova-disciplina.php, editar-disciplina.php
├── relatorio.php
├── telas/                  # o HTML de cada página (mesmo nome do arquivo da lógica)
├── layout/
│   ├── cabecalho.php       # início do HTML, menu do papel, título e avisos
│   ├── rodape.php          # fim do HTML
│   └── formatar.php        # datas, status e números do jeito que aparecem na tela
├── css/estilo.css          # visual (regras no DESIGN.md)
├── Dockerfile              # imagem do deploy (PHP 8.4 + FrankenPHP)
└── Caddyfile               # servidor web do container; bloqueia layout/, telas/, config.php e api.php
```

## Como fazer uma tela nova

**1. A lógica** (`exemplo.php`): chama a API, trata o formulário, decide o que pode aparecer. Não escreve HTML.

```php
<?php
require_once __DIR__ . '/api.php';
exigirLogin();

$resposta = chamarApi('GET', '/sessoes?' . http_build_query(['status' => 'ABERTA']));

$erro = null;
$sessoes = [];
if ($resposta['status'] === 200) {
    $sessoes = $resposta['dados'];
} else {
    // vale também para a API fora do ar (status 0): a mensagem vem no mesmo formato
    $erro = $resposta['dados']['mensagem'];
}

$titulo = 'Sessões';
require __DIR__ . '/telas/exemplo.php';
```

**2. A tela** (`telas/exemplo.php`): só desenha o que a lógica preparou. Não chama a API nem lê `$_GET`/`$_POST`.

```php
<?php
// recebe da lógica: $erro, $sessoes
require __DIR__ . '/../layout/cabecalho.php';
?>
<?php if ($erro): ?>
    <div class="aviso erro" role="alert"><?= e($erro) ?></div>
<?php else: ?>
    <!-- tabela com $sessoes, sempre passando os textos por e() -->
<?php endif; ?>
<?php require __DIR__ . '/../layout/rodape.php'; ?>
```

- `chamarApi($metodo, $caminho, $corpo)` devolve `['status' => ..., 'dados' => ...]`. `dados` é o JSON da API
  já convertido em array. Nos erros, ele traz `erro`, `mensagem` e, no `400`, `detalhes` (use `errosDosCampos()`).
- Se o usuário já fez login, o token guardado em `$_SESSION['token']` vai junto em toda chamada. Se a API responder
  401 (token vencido), o `chamarApi()` manda a pessoa para o login com o aviso "Sua sessão expirou".
- O `exigirLogin()` (e o `exigirPapel()`, que chama ele) relê o usuário com `GET /me` uma vez por página e atualiza
  `$_SESSION['usuario']`: quem virou monitor (ou deixou de ser) vê o menu certo sem entrar de novo. Se a API estiver
  fora do ar ou der outro erro, fica o usuário que já estava na sessão.
- Leia o formulário e o endereço com `textoPost('campo')` / `textoGet('campo')` (texto, sem trim) e os ids com
  `idPost('campo')` / `idGet('id')` (só dígitos; o resto vira 0), nunca direto em `$_POST`/`$_GET`. Um pedido forjado
  pode mandar o campo como lista (`?id[]=1`): assim ele vira `''` ou `0` em vez de erro fatal, "Array" ou o id 1.
  Campo que é lista de verdade (checkboxes `nome[]`): `listaPost('nome')`.
- Depois de um POST que deu certo: `guardarAviso('ok', '...')` e `redirecionar(...)`. O cabeçalho mostra o aviso
  na próxima página, e um F5 não reenvia o formulário.
- O menu de cada papel é montado em `montarMenu()`, no `api.php`.
