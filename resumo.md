# Resumo da branch `biblia_alexandre`

Atualizado em 01/12/2026.

## Estrutura atual

- `public/` é a raiz web e contém as páginas públicas, recursos CSS/imagens e
  rotas administrativas protegidas.
- `src/` contém conexão, modelos, serviços, helpers e o bootstrap administrativo.
- `vendor/`, `logs/`, `composer.json` e os arquivos SQL ficam fora da raiz web.
- O servidor local deve ser iniciado com document root em `public/`.

## Funcionalidades

- A página inicial consulta os livros da Bíblia e apresenta navegação e cards
  responsivos.
- Cadastro público, login, logout com CSRF e área administrativa com verificação
  de perfil.
- Anotações pessoais limitadas ao usuário autenticado.
- Leitura bíblica pública por livro e capítulo, com leitura em voz alta opcional
  via `SpeechSynthesis` do navegador. Há controles para ouvir, pausar, continuar
  e parar; o áudio não inicia automaticamente. A leitura acompanha o versículo
  atual e avança para o próximo capítulo ou livro quando termina.
- Formulário público de contato enviado pelo Formspree, configurado pela
  variável `FORMSPREE_FORM_ID` no `.env`.
- `LogServico` direciona registros PHP para `logs/erros.log`.

## Alterações realizadas em 24/11/2026

- A branch `main` foi atualizada localmente; o pull não encontrou novos commits.
- As páginas, estilos e imagens do site foram organizados em `public/`; os
  caminhos do autoload foram atualizados. O bootstrap de administração foi
  mantido fora da raiz web em `src/Bootstrap/admin.php`.
- O overflow dos cards principais em telas estreitas foi corrigido limitando
  sua largura ao contêiner.
- A leitura bíblica passou a oferecer voz nativa do navegador, mediante ação
  explícita do usuário.
- Foram adicionados atalhos de teclado para o conteúdo, hierarquia de títulos
  na página inicial, foco mais visível, contraste reforçado nos cards e
  semântica de grupo nos controles de áudio.
- Na página de leitura, o rótulo foi simplificado para “BÍBLIA” e o rodapé
  passou a exibir “Portal Bíblico”.

## Alterações realizadas em 26/11/2026

- Dumps SQL reorganizados em `database/`; scripts de inicialização do Docker
  passaram a ser versionáveis, enquanto `.env` e credenciais seguem ignorados.
- Conexão MySQL passou a carregar configurações do `.env`; a tabela
  `favoritos_biblicos` foi criada no banco local.
- Formulários de contato e colaboração migrados para Formspree. O CA do PHP foi
  configurado para validar TLS; o envio foi testado com sucesso.
- Removida a duplicação de erros fatais no log.

## Comandos executados e verificações

Sincronização de `main`:

```powershell
git fetch origin
git switch main
git pull --ff-only origin main
```

Servidor local e verificações:

```powershell
php -S 127.0.0.1:8005 -t public
Get-ChildItem -Recurse -Path .\public -Filter *.php | ForEach-Object { php -l $_.FullName }
git diff --check
```

- Páginas públicas independentes do banco e recursos CSS/imagem responderam com
  HTTP 200 no servidor local.
- A página de leitura carregou um capítulo e apresentou os controles de áudio
  sem iniciar a fala automaticamente.
- O navegador confirmou o suporte à API de voz sem iniciar fala durante o teste.
- O link para pular ao conteúdo recebeu foco por teclado e moveu o foco para o
  elemento `<main>`.
- A sintaxe PHP e `git diff --check` passaram.

## Atualizações realizadas em 30/11/2026

- A busca da página inicial foi ajustada para validar o testamento e focar os
  resultados da pesquisa.
- Foram adicionadas dicas de ajuda acessíveis no cadastro e no contato, com
  suporte a mouse e toque, fechamento pelo botão, clique externo e temporizador.
- A leitura em voz alta passou a preparar e enfileirar o próximo capítulo antes
  do término do atual, atualizando o conteúdo e a URL durante a transição.
  Também mantém o destaque creme no versículo em leitura.
- Corrigidos no banco local 86 textos com `etersrcnte` para `eternamente`,
  além de `llhes` para `lhes` em João 10:28 e o acento em “disse à mulher” em
  Gênesis 3:1. Gênesis 3:22 agora termina corretamente em “viva eternamente”.
- As mesmas correções foram aplicadas aos arquivos de dados
  `database/dumps/biblia_versiculos.sql.sql` e
  `database/init/03-biblia-versiculos.sql`, para manter dumps e inicialização
  do Docker alinhados.
- As passagens foram conferidas com a [Bíblia Ave Maria online, Gênesis 3](https://www.bibliacatolica.com.br/biblia-ave-maria/genesis/3/)
  e [São João 10](https://www.bibliacatolica.com.br/biblia-ave-maria/sao-joao/10/).

## Comandos e verificações em 30/11/2026

```powershell
php -S 127.0.0.1:8010 -t public
php -l public\leitura.php
git diff --check
rg -n -i 'etersrcnte|Eu llhes dou|Ela disse a mulher' database
```

- A atualização do banco foi executada por PHP CLI/PDO; o `à` de Gênesis 3:1
  foi enviado como parâmetro UTF-8 (`hex2bin('C3A0')`).
- No banco, foram substituídos 86 registros com `etersrcnte` e corrigido o
  texto de João 10:28.
- O servidor local foi encerrado após os testes.
- O teste automatizado no Chrome confirmou que a próxima fala estava na fila
  antes do término da atual e que a página avançou para o capítulo seguinte.
  Esse teste verifica a fila e a atualização da página, não a qualidade acústica
  no dispositivo do usuário.
- A consulta ao banco confirmou zero ocorrências restantes de
  `etersrcnte`, `Eu llhes dou` e `Ela disse a mulher`.

## Atualizações realizadas em 01/12/2026

- Cadastro e login passaram a remover espaços nas extremidades e normalizar o
  e-mail para minúsculas antes de validar, salvar ou autenticar.
- A conexão ao banco local funcionava, mas faltava a tabela
  `recuperacao_conta`, necessária ao cadastro. A tabela foi criada no banco
  configurado sem apagar dados; os scripts SQL do projeto já contêm seu esquema.
- Na leitura bíblica, clicar em um versículo inicia a narração a partir dele e
  continua pelos versículos restantes e capítulos. O botão “Ouvir capítulo”,
  o destaque e os controles de áudio existentes foram preservados.
- Foi adicionado acesso direto a “Favoritos bíblicos”. A tela dedicada exibe
  apenas capítulos e versículos salvos; a página de anotações mantém o link e
  os favoritos das próprias anotações.

## Comandos e verificações em 01/12/2026

```powershell
php -S 127.0.0.1:8011 -t public
php -l src\Services\UsuarioServico.php
php -l public\leitura.php
php -l public\admin\anotacoes.php
php -l public\conta.php
php -l public\index.php
php -l public\favorito-biblico.php
git diff --check
```

- A página de leitura respondeu com HTTP 200. Testes no navegador confirmaram
  o início da leitura no versículo clicado, o início pelo primeiro versículo
  usando “Ouvir capítulo” e o avanço automático de capítulo.
- Testes de renderização confirmaram que a tela de anotações não lista
  favoritos bíblicos e que a visualização dedicada não exibe o formulário nem
  a lista de anotações.
- O fluxo de cadastro e recuperação foi testado em uma transação revertida;
  os dados de teste não permaneceram no banco. O servidor foi encerrado ao fim.

## Arquivo histórico — versões anteriores da branch biblia_anderson

> Esta seção é uma adição curatorial. Ela registra versões anteriores e não
> substitui a estrutura nem as verificações da `main` atual.

### Origem e evolução

- A branch começou com a análise estrutural do projeto, dumps bíblicos e a
  implementação inicial da página de livros.
- Depois recebeu cadastro, login, logout, autorização administrativa, usuários,
  perfis e páginas públicas separadas.
- Foram implementados os links clicáveis dos livros, o leitor por capítulos e
  versículos, o versículo aleatório e estilos próprios.
- Versões posteriores separaram `Usuario`, `TipoUsuario`, `UsuarioServico`,
  `Utils`, `Validacoes`, `Seguranca` e os controladores administrativos.
- Também receberam catálogo de logs, ajustes de tema, responsividade, leitura
  em voz alta, suporte Bootstrap, perfil editor e plugin WordPress separado.

### Estruturas incompatíveis preservadas como histórico

- Implementação de interface na raiz, em `index.php`, `cadastro.php`,
  `login.php`, `contato.php`, `leitura.php` e páginas `admin/` não deve ser
  mesclada diretamente sobre a estrutura atual de `public/` e `src/`.
- CSS da versão antiga em `css/` não substitui `public/css/`.
- Imagens antigas em `images/` não substituem `public/images/`.
- Dumps antigos em `biblia_catolica/` não substituem `database/dumps/` e
  `database/init/` da main atual.
- `ConexaoBD.php` com fallback de senha e banco bíblico separado pertence a
  uma versão anterior; use `Env` e o `.env` conforme a implementação atual.
- O catálogo detalhado em `admin/logs.php` e `RegistradorErros.php` foi uma
  adição anterior. Ele não substitui `LogServico` sem adaptação e revisão.
- Menus hamburger experimentais e o menu recolhível de capítulos pertencem a
  versões anteriores da interface; reaplique apenas após testar compatibilidade
  com os seletores e scripts atuais.

### Adições consideradas compatíveis

- Histórico dos prompts e decisões da branch.
- Documentação de nome, identidade visual e e-mail antigos como registro.
- Catálogo de erros adaptado à nova estrutura em `public/admin/logs.php`,
  desde que permaneça protegido pelo bootstrap administrativo atual.
- Correções bíblicas já replicadas em dumps e scripts atuais.
- Ajustes de acessibilidade, foco, contraste e navegação por teclado podem
  permanecer como referências ou serem reavaliados na implementação atual.

### Snapshot de curadoria

O snapshot conhecido da branch anterior está preservado pela referência
`archive/biblia_anderson-20261201-pre-main` no commit `2fb7408`. Essa referência
não substitui a `main` nem deve ser reaplicada integralmente sem revisão.
