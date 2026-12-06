# Design do cliente web (monitorias-web)

Regras visuais do cliente PHP, três direções iniciais e uma quarta, mais sóbria, que é a recomendada. Feito com a skill `design-taste-frontend`
(tasteskill 2.5). Versão de 04/12/2026.

## 0. Como a skill se aplica aqui

A skill foi feita para sites de empresa (landing pages). O monitorias-web é um **sistema interno**:
listas, tabelas e formulários atrás de um login. Por isso:

- **Vale** o sistema da skill: tokens, uma cor de acento, um estilo de botão, uma família de raio,
  contraste, foco, formulários, textos e a camada de hover.
- **Não vale** o que é de página de venda: hero de tela cheia, "uma seção por tela", fotografias,
  efeitos, "momentos" animados, rodapé grande.
- **Restrição de prazo:** a apresentação é em 05/12. Tudo cabe no `css/estilo.css` e em pequenos
  ajustes de marcação nos `.php`. Sem framework, sem build, sem JavaScript obrigatório.
- **Os nomes de classe que já existem continuam** (`.topo`, `.marca`, `.aviso.erro`, `.aviso.ok`,
  `.erro-campo`, `.rodape`), para não quebrar as telas que já estão prontas.

## 1. Regras que valem para as três direções

### Cor

1. A interface fica **90 a 95% neutra**. Uma tinta quase preta (nunca `#000`) para texto e linhas.
2. **Um acento só**, usado em: botão primário, links, anel de foco e item ativo do menu. Em nenhum
   outro lugar, fora o que a regra 3 diz.
3. **Status** tem cor própria, mas sempre com o texto junto (nunca só a cor):
   ABERTA (verde), CONCLUIDA (cinza), CANCELADA (vermelho). Inscrição ATIVA e CANCELADA seguem a mesma ideia.
4. Contraste: texto de leitura 7:1 ou mais; texto apagado (datas, rótulos) 4.5:1 ou mais.
5. **Nunca violeta ou lilás.** Sem gradientes, sem sombras pesadas.

### Tipografia

6. Uma família para tudo, mais uma mono opcional para horários, códigos (`ADS101`) e números.
7. Corpo 16px, entrelinha 1.5 a 1.7. **Nada abaixo de 13px.** Rótulos 13 a 14px com peso 500.
8. Títulos com peso 500 a 600, em caixa normal ("Minhas inscrições"), nunca tudo em maiúsculas.
9. `font-variant-numeric: tabular-nums` em horários, vagas, notas e médias, para as colunas alinharem.
10. Linhas de texto com no máximo 62 caracteres em parágrafos e avisos.

### Espaço e forma

11. Espaçamentos só da escala **4, 8, 12, 16, 24, 32, 48, 64**. Nada de 10px, 15px, 20px.
12. Uma família de raio para o sistema inteiro: `--r-sm` (campos), `--r-md` (avisos, painéis),
    `--r-lg` (cartões). Botão usa um valor só.
13. Largura do conteúdo: 1120px em listagens, 560px em formulários. Margens laterais iguais.

### Botões

14. **Um botão primário preenchido por tela**, na ação principal dela (Lista: "Nova sessão";
    Detalhe: "Editar sessão"; Formulário: "Criar sessão"). Todo o resto é secundário (contorno), com um estilo só.
15. Altura 44px, rótulo 16px, 24px de padding lateral; largura total no celular.
16. Rótulo é **verbo + objeto**: "Criar sessão", "Salvar alterações", "Cancelar inscrição",
    "Enviar avaliação". Nunca "OK", "Enviar" sozinho, "Clique aqui" ou "Saiba mais".
17. Ação destrutiva (cancelar sessão, cancelar inscrição, desativar monitor) usa o estilo secundário.
    Na confirmação da própria página, "Sim, cancelar sessão" vira o primário daquela caixa e "Voltar" o secundário.

### Menu (topo)

18. Barra no topo com fundo sólido e uma linha de 1px embaixo. Sem sombra, sem transparência, sem blur.
19. Nome do sistema à esquerda; os itens do papel (seção 5 do `PLANEJAMENTO.md`) no meio ou à direita;
    nome do usuário, papel e "Sair" no fim.
20. Página atual: `aria-current="page"` e uma barra de 2px embaixo da palavra.
21. Abaixo de 1080px, os itens descem para uma segunda linha da barra, com 48px de altura de toque (sem JS).
    O limite é a largura do menu mais cheio (ADMIN, com 6 itens) numa linha só.

### Tabelas e listas

22. Sem zebra e sem grade: linhas separadas por uma linha de 1px. Cabeçalho em 13 a 14px, peso 500, cor apagada.
23. Números alinhados à direita. Vagas escritas como "3 de 10".
24. Linha que leva ao detalhe: a linha inteira responde ao hover, e o link fica no nome da disciplina.
25. **Abaixo de 640px a tabela vira uma pilha de blocos** (cada `<td>` com `data-rotulo` mostrado
    antes do valor). Nunca rolagem lateral.
26. Lista vazia: uma frase e uma ação ("Nenhuma sessão encontrada com esses filtros." + "Limpar filtros").

### Formulários (receita única)

27. Rótulo visível acima de cada campo (`<label for>`). Placeholder nunca substitui o rótulo.
28. Campos com 48px de altura e texto de 16px (no celular o navegador não dá zoom).
29. Erro **embaixo do campo** (`.erro-campo`), dizendo o campo e o que fazer ("Informe um número de vagas maior que zero").
    O campo ganha `aria-invalid="true"` e `aria-describedby` apontando para o erro.
30. O primeiro campo com erro recebe `autofocus` (o PHP sabe qual é, sem JS).
31. Erros de regra de negócio (409, 422) ficam num `.aviso.erro` em cima do formulário, com a mensagem da API.
32. Confirmação só depois do envio de verdade: já é o Post/Redirect/Get, com o aviso guardado na sessão.

### Avisos

33. `.aviso` com `role="alert"` para erro e `role="status"` para sucesso. Fica logo abaixo do `h1`.
34. Sem modal, sem toast que some sozinho.

### Movimento (só a camada de hover)

35. Botão: no hover o fundo escurece um passo e sobe 1px; no clique desce 1px e escala para .985.
    Tempos: 150ms entrando, 120ms saindo, 90ms no clique.
36. Link: sublinhado que se desenha da esquerda para a direita. Linha ou cartão com link: sobe 2px.
37. Campo em foco: borda no acento e um anel suave de 3px.
38. **Nada se move por rolagem**, nada aparece com fade ao rolar, sem animação de entrada nas tabelas.
39. Tudo isso desligado em `@media (prefers-reduced-motion: reduce)`.

### Acessibilidade

40. `lang="pt-BR"` (já está), link "Pular para o conteúdo" como primeiro item do `<body>`.
41. Foco visível: anel de 2px no acento, 2px afastado do controle, sem transição. Nunca `outline: none` sem substituto.
42. Títulos em ordem: um `h1` por página (já vem do cabeçalho), depois `h2`, `h3`.
43. Todo controle clicável com pelo menos 44px de altura fora de texto corrido.

### Textos

44. Títulos são substantivos: "Sessões de monitoria", "Avaliações por monitor".
45. Sem ponto de exclamação, sem gíria, sem "Ops!".
46. Datas na tela no formato "qua, 10/12 · 14:00–15:30" (o `paraTela()` pode montar isso).

### Larguras para conferir

47. Testar em 1440, 1024, 768 e 390. Nada pode passar da tela em 320.

## 2. Três direções

As paletas e fontes saíram do sorteio da skill (`start.mjs deal --page software`). As três passam
nos contrastes da regra 4 (acento sobre o fundo: 6.7:1, 8.4:1 e 6.1:1).

---

### Direção A: "Caderno e caneta azul"

Papel branco, tinta preta, azul de caneta. Parece uma agenda de faculdade bem organizada.
É a mais próxima do CSS de hoje e a mais rápida de fazer.

| Token | Valor |
|---|---|
| Fundo | `#ffffff` |
| Superfície (cabeçalho da tabela, painéis) | `#f4f4f4` |
| Tinta | `#111111` |
| Apagado | `#5b6470` |
| Linha | `rgba(17,17,17,.12)` |
| Acento | `#1a4be0` |
| Fonte | Host Grotesk + JetBrains Mono (horários e códigos) |
| Raio | `sharp`: 4 / 6 / 8 |
| Botão | sólido, raio 6 |

**Tela de sessões:** tabela aberta, sem caixa em volta. O horário fica em mono na primeira coluna.
O status é uma pílula pequena com um ponto colorido. Os filtros ficam numa linha só, acima da tabela.

```
Monitorias Acadêmicas      Sessões  Minhas inscrições        Diego · Aluno  Sair
──────────────────────────────────────────────────────────────────────────────
Sessões de monitoria                                            [ Nova sessão ]

Disciplina [Todas ▾]  Status [Aberta ▾]  Data [__/__/____]  (Filtrar)

Quando              Disciplina              Monitor     Local        Vagas   Status
qua 10/12 14:00     ADS101 Algoritmos       Ana Souza   Sala 204     3 de 10 ● Aberta
qui 11/12 09:30     ADS205 Banco de dados   Bruno Lima  Lab 3        0 de 8  ● Aberta
```

**Esforço:** baixo (só CSS e alguns `data-rotulo`). **Risco:** fica correto, mas discreto.

---

### Direção B: "Quadro de horários"

O problema do trabalho é a divulgação por cartaz e WhatsApp. Esta direção troca o cartaz por um
quadro de horários: as sessões aparecem **agrupadas por dia**, como uma agenda, em vez de uma tabela única.

| Token | Valor |
|---|---|
| Fundo | `#f7f9f8` |
| Superfície (cartões) | `#ffffff`, com linha de 1px |
| Faixa do dia | `#ebf0ee` |
| Tinta | `#0f2a2e` |
| Apagado | `#4f6266` |
| Acento | `#06525c` (verde-azulado) |
| Fonte | Red Hat Display / Red Hat Text + IBM Plex Mono (a skill indica para escolas) |
| Raio | `soft`: 8 / 12 / 20 |
| Botão | sólido, raio 8 |

**Tela de sessões:** um título de dia ("Quarta, 10 de dezembro") e, embaixo, uma linha por sessão:
horário grande em mono à esquerda, disciplina e monitor no meio, local e uma barrinha de vagas à
direita ("3 de 10 vagas"), e o botão "Inscrever-se" no fim. O Detalhe e o Relatório continuam em tabela.

```
Sessões de monitoria                                            [ Nova sessão ]
Disciplina [Todas ▾]  Status [Aberta ▾]  Data [__/__/____]  (Filtrar)

Quarta, 10 de dezembro
┌────────────────────────────────────────────────────────────────────────────┐
│ 14:00   ADS101 Algoritmos            Sala 204, Bloco C   ███░░░░ 3 de 10   │
│ 15:30   com Ana Souza · ● Aberta                            (Inscrever-se) │
└────────────────────────────────────────────────────────────────────────────┘
Quinta, 11 de dezembro
┌────────────────────────────────────────────────────────────────────────────┐
│ 09:30   ADS205 Banco de dados        Lab 3               ░░░░░░░ Lotada    │
└────────────────────────────────────────────────────────────────────────────┘
```

**Esforço:** médio (agrupar por dia no `sessoes.php`, que é um `foreach` com quebra quando a data
muda, e um CSS de cartão). **Ganho:** conta a história do problema na demonstração.

---

### Direção C: "Secretaria" (menu lateral)

Um sistema de gestão sóbrio: menu fixo à esquerda com os itens do papel, conteúdo à direita.
Combina com as telas da coordenação (monitores, relatório), que são as mais densas.

| Token | Valor |
|---|---|
| Fundo | `#f8f8f8` |
| Menu lateral | `#ffffff` com linha de 1px à direita |
| Superfície | `#eeeeee` |
| Tinta | `#0a0a0a` |
| Apagado | `#5a5a5a` |
| Acento | `#1f6b3a` (verde) |
| Status ABERTA | o verde do acento vira o verde de status também, então CONCLUIDA fica em azul-acinzentado `#3d5a80` para não confundir |
| Fonte | Urbanist + DM Mono |
| Raio | `soft`: 8 / 12 / 20 |
| Botão | tonal no secundário (fundo `#eeeeee`), sólido no primário |

**Tela de sessões:** igual à Direção A, mas dentro do layout de duas colunas. No Relatório, a média
de cada monitor ganha uma barra horizontal de 0 a 5 ao lado do número (CSS puro, `width` em
porcentagem). Abaixo de 1024px o menu lateral sobe para o topo.

```
┌──────────────────┬───────────────────────────────────────────────────────────┐
│ Monitorias       │ Avaliações por monitor                                    │
│                  │                                                           │
│ Sessões          │ Monitor      Disciplina         Média        Avaliações   │
│ Monitores        │ Ana Souza    ADS101 Algoritmos  4,6 ████████▊      12    │
│ ▌Relatório       │ Bruno Lima   ADS205 Banco       3,9 ███████▏        7    │
│                  │                                                           │
│ Carla · Coord.   │                                                           │
│ Sair             │                                                           │
└──────────────────┴───────────────────────────────────────────────────────────┘
```

**Esforço:** médio-alto (muda o `cabecalho.php` e o `rodape.php` para o layout de duas colunas).
**Risco:** mais coisa para ajustar em 768 e 390 antes de amanhã.

---

### Direção D: "Sóbria" (pedida depois das três primeiras)

Um sistema institucional, de secretaria acadêmica: quase tudo em cinza e preto, um petróleo (azul-esverdeado) fechado
como único acento, cantos arredondados de leve, nenhum enfeite. A cor só aparece onde informa alguma coisa.

| Token | Valor | Contraste |
|---|---|---|
| Fundo | `#ffffff` | |
| Superfície (filtros, ficha, hover da linha) | `#f2f6f6` | |
| Tinta | `#142224` | 16:1 |
| Apagado | `#56676a` | 5.9:1 |
| Linha | `#dfe7e7` (linhas da tabela) e `#c3cfcf` (bordas de campo) | |
| Acento | `#0f5257` (petróleo; escolhido no lugar do azul-marinho, que ficou genérico) | 8.6:1 |
| Status | bolinha de 8px: Aberta `#2f6b45`, Concluída `#56676a`, Cancelada `#9b2c2c`; o texto do status fica na cor da tinta | |
| Fonte | IBM Plex Sans (400 no texto, 500 em rótulos e botões, 600 nos títulos), com reserva `system-ui, "Segoe UI", sans-serif` | |
| Números | `tabular-nums` na própria Plex Sans, sem fonte mono | |
| Raio | 8px em campos, botões e notas; 12px em avisos, filtros, ficha e confirmação; 16px na caixa de login | |
| Botão | primário sólido em petróleo; secundário com contorno cinza `#839396` de 1px (fica na cor da tinta no hover) e fundo branco | |

**O que muda em relação às regras gerais (seção 1):**

- Sem pílulas coloridas: o status é uma bolinha de cor e a palavra ao lado.
- Sem barras de vagas, sem gráficos no relatório: só números ("3 de 10", "4,6").
- O hover da linha da tabela é só o fundo `#f2f6f6`, sem subir 2px. Os botões mantêm o passo de 1px
  e o clique, e os links o sublinhado desenhado.
- Títulos pequenos: `h1` 28px, `h2` 20px, `h3` 16px, todos com peso 600 e tracking normal.
- Avisos em caixa arredondada com fundo bem leve e borda de 1px no mesmo tom: erro `#fbf4f3` / `#efd6d3`,
  sucesso `#f2f7f4` / `#d3e5d9`, neutro `#f2f6f6` / `#dfe7e7`. O texto fica na cor da tinta.
- A ficha do detalhe fica numa caixa `#f2f6f6` arredondada, e a confirmação de cancelamento usa a caixa do aviso de erro.
- Cabeçalho branco com linha de 1px, nome do sistema em 600, itens do menu em 15px. Rodapé em uma linha cinza.

```
Monitorias Acadêmicas      Sessões   Minhas inscrições          Diego Alves (Aluno)   Sair
─────────────────────────────────────────────────────────────────────────────────────────────

Sessões de monitoria                                                        [ Nova sessão ]

┌ Disciplina [Todas      ▾]   Status [Aberta ▾]   Data [__/__/____]   ( Filtrar ) ─────────┐
└───────────────────────────────────────────────────────────────────────────────────────────┘

Data e horário        Disciplina                  Monitor      Local            Vagas   Status
─────────────────────────────────────────────────────────────────────────────────────────────
10/12 14:00–15:30     ADS101 · Algoritmos         Ana Souza    Sala 204, Bl. C  3 de 10  ▪ Aberta
11/12 09:30–11:00     ADS205 · Banco de dados     Bruno Lima   Lab 3            0 de 8   ▪ Aberta
08/12 16:00–17:00     ADS101 · Algoritmos         Ana Souza    Sala 204, Bl. C  —        ▪ Concluída
```

**Esforço:** baixo, igual ao da Direção A (só CSS e alguns `data-rotulo` para o celular).

## 3. Recomendação

**Direção D (Sóbria)**, escolhida depois do pedido por algo mais sóbrio. É só CSS, não arrisca as telas
que já funcionam e combina com um sistema acadêmico apresentado para uma banca. Se a sala não tiver
internet, a reserva `system-ui` (Segoe UI no Windows) mantém o mesmo tom.

## 4. Aplicado (Direção D)

- `css/estilo.css` já está na Direção D com a paleta Petróleo. Os cinzas puxam para o tom do acento, e é isso que
  tira o ar genérico. As outras paletas testadas foram Verde-lousa `#1e4d3a`, Bordô `#7a2333` e Grafite e ocre.
- Todas as cores ficam em variáveis no `:root` do `estilo.css`: trocar a paleta é trocar só esse bloco. `layout/cabecalho.php` aceita `$subtitulo`, `$voltar` e `$acao`
  (o botão principal ao lado do título) e mostra nome, papel e "Sair" quando há `$_SESSION['usuario']`.
- **Classes para usar nas telas:**

| Classe | Uso |
|---|---|
| `.btn .btn-primario` / `.btn .btn-secundario` | os dois únicos estilos de botão; `.btn-compacto` dentro de tabela |
| `.acoes` | fila de botões no fim de formulário ou ficha |
| `.form-inline` | `<form>` de um botão só (Inscrever-se, Cancelar inscrição, Desativar monitor) |
| `.campo`, `.linha-campos`, `.dica`, `.erro-campo`, `.valor-fixo`, `.rotulo` | formulários |
| `.opcoes` + `.opcao` / `.notas` + `.nota` | checkboxes de disciplinas / nota de 1 a 5 |
| `.filtros` | caixa de filtros em cima das listagens |
| `td[data-rotulo]`, `td.numero`, `td.acoes-linha`, `.sub` | tabelas (o `data-rotulo` aparece no celular) |
| `.status.aberta` / `.concluida` / `.cancelada` / `.ativa` / `.ativo` / `.inativo` | status com a bolinha |
| `.ficha` (`<dl>`), `.confirmacao`, `.vazio` | detalhe, confirmação de cancelamento, lista vazia |
| `.aviso`, `.aviso.erro`, `.aviso.ok` | mensagens da API |
| `.estreito`, `.caixa-login`, `.apagado`, `.oculto` | largura de formulário, login, texto cinza, texto só para leitor de tela |

## 5. Fontes sem internet

Se a sala da apresentação não tiver internet, o Google Fonts não carrega. Duas saídas:
baixar os `.woff2` para `css/fontes/` e usar `@font-face`, ou declarar a fonte com uma reserva do sistema
(`font-family: "Host Grotesk", system-ui, "Segoe UI", sans-serif`) para a tela não quebrar.
