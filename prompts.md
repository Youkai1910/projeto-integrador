# Prompt para o desenvolvimento da biblia

# 1. Arquivos
crie para mim arquivos de php vazios que pertece as pasta models, services e admin baseado no banco de dados biblia_catolica

# 2. Montando os arquivos php e seus codigos e conectalos
então vamos corrigir e produzir os arquivos php  e os codigos usando as Validacoes Utils os use self escap e tente não usar muito o PDO e não mexer em arquivos de usuarios.php tudo relacionado a usuarios pois esta sendo feito por outra pessoa 

# 3. Anotações
crie para mim o codigo da anotacoes para todos anotacoes usando como base os codigos ja feitos ate agora e não mexer nos usuarios ok
# Prompt para utilizar no desenvolvimento do projeto da bíblia

# 1. Adicionando imagens
Eu quero que coloque as imagens no html respeitando os códigos do agents.md e o código já está no index, isto e só um teste para eu ver como vai ficar.

# 2. Hamburgue pelo bootstrap
Utilizando o collapse do bootstrap para criar um menu hamburgue nos livros, para deixar o controle mais interativo ao usuário pelo celular e manter-lo responsivo.

# Registro de solicitações e comandos — 24/11/2026

## Solicitações atendidas

- Copiar para `biblia_alexandre` as alterações selecionadas de `biblia_anderson`,
  sem substituir `AGENTS.md`, `prompts.md` e `resumo.md`.
- Analisar a conexão `ConexaoBD`, atualizar o e-mail de contato e configurar
  registro centralizado de erros.
- Atualizar localmente a branch `main`.
- Organizar páginas e recursos públicos sob `public/`, mantendo código interno
  fora da raiz web e testando a configuração correta do servidor PHP.
- Corrigir o alinhamento dos cards em telas de celular.
- Adicionar leitura em voz alta opcional usando a voz nativa do navegador.
- Aplicar melhorias de acessibilidade sem remover as alterações existentes.
- Ajustar os textos da página de leitura para “BÍBLIA” e “Portal Bíblico”.
- Atualizar a documentação com o trabalho e os comandos executados.

## Comandos de terminal executados

```powershell
git fetch origin
git switch main
git pull --ff-only origin main
php -S 127.0.0.1:8005 -t public
Get-ChildItem -Recurse -Path .\public -Filter *.php | ForEach-Object { php -l $_.FullName }
git diff --check
```

O pull confirmou que `main` já estava sincronizada com `origin/main`. O servidor
PHP foi usado para validar as páginas com `public/` como raiz web e encerrado
após os testes. A cópia seletiva de arquivos foi feita com
`git restore --source=biblia_anderson`, preservando os três documentos listados
acima.

## Verificações realizadas

- Sintaxe dos arquivos PHP validada com `php -l`.
- `git diff --check` sem erros.
- Páginas e recursos locais verificados por HTTP.
- Navegação por teclado, link para o conteúdo principal e suporte à API de voz
  conferidos no navegador; a fala não foi iniciada automaticamente.

# Registro de solicitações e comandos — 26/11/2026

## Solicitações atendidas

- Reorganizar os scripts SQL e alinhar o esquema do banco às tabelas usadas
  pela aplicação.
- Configurar os formulários de contato e colaboração com Formspree e corrigir
  a validação do certificado TLS no PHP.
- Corrigir a configuração local do banco e criar a tabela
  `favoritos_biblicos` ausente.
- Atualizar `resumo.md` com as alterações do dia.

## Comandos executados

```powershell
composer install
composer update --no-interaction
Get-ChildItem -Recurse -Path .\public -Filter *.php | ForEach-Object { php -l $_.FullName }
php -l .\src\Services\ContatoServico.php
php -l .\src\Helpers\LogServico.php
php -S 127.0.0.1:8005 -t public
git diff --check
```

O PHP conectou ao banco `biblia_catolica`, as páginas inicial e de contato
responderam com HTTP 200, e o envio pelo Formspree foi confirmado. Credenciais
locais ficaram em `.env`, ignorado pelo Git, e não foram registradas aqui.

# Registro de solicitações e comandos — 30/11/2026

## Solicitações atendidas

- Corrigir a pesquisa da página inicial e manter o foco na área de busca.
- Adicionar dicas de ajuda acessíveis para cadastro e contato, funcionando com
  mouse e toque e oferecendo fechamento manual, clique externo e temporizador.
- Fazer a leitura em voz alta avançar automaticamente e enfileirar o próximo
  capítulo antes do fim da fala atual, reduzindo cortes na transição do Chrome.
- Corrigir erros de digitação encontrados nos textos bíblicos. A Bíblia Ave Maria
  online foi usada para conferir Gênesis 3 e São João 10.
- Corrigir 86 ocorrências de `etersrcnte` para `eternamente`, “Eu llhes” para
  “Eu lhes” em João 10:28 e “disse a mulher” para “disse à mulher” em Gênesis
  3:1. As alterações foram aplicadas ao banco local e aos arquivos SQL de dump
  e inicialização.

## Comandos executados e verificações

```powershell
php -S 127.0.0.1:8010 -t public
php -l public\leitura.php
git diff --check
rg -n -i 'etersrcnte|Eu llhes dou|Ela disse a mulher' database
```

Atualizações de texto executadas via PHP CLI/PDO, com a conexão local do `.env`:

```sql
UPDATE verses
SET text = REPLACE(text, 'etersrcnte', 'eternamente')
WHERE text LIKE '%etersrcnte%';

UPDATE verses
SET text = REPLACE(text, 'Eu llhes dou', 'Eu lhes dou')
WHERE text LIKE '%Eu llhes dou%';
```

- O acento de Gênesis 3:1 foi enviado por parâmetro PDO usando `hex2bin('C3A0')`
  para preservar UTF-8. A consulta final ao banco confirmou que os erros
  corrigidos não permanecem.
- O teste automatizado no Chrome verificou o enfileiramento e o avanço para o
  capítulo seguinte. A qualidade do áudio real ainda depende de teste no aparelho.
- O servidor local foi encerrado ao concluir os testes.

# Registro de solicitações e comandos — 01/12/2026

## Solicitações atendidas

- Diagnosticar a falha no cadastro: a conexão funcionava, mas faltava a tabela
  `recuperacao_conta` no banco local. A tabela foi criada sem apagar dados; o
  esquema já existia nos scripts SQL do projeto.
- Normalizar e-mails para minúsculas no cadastro e no login, sem bloquear quem
  digita letras maiúsculas.
- Permitir iniciar a leitura em voz alta clicando no texto de um versículo,
  mantendo os controles e a sequência automática dos capítulos.
- Adicionar acesso direto aos favoritos bíblicos e uma visualização exclusiva.
  A tela de anotações mantém os favoritos das anotações pessoais e um link para
  a lista bíblica.

## Comandos e verificações executados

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

- PHP CLI/PDO confirmou a conexão, criou a tabela `recuperacao_conta` ausente e
  validou o cadastro e as perguntas de recuperação em uma transação revertida.
- `Invoke-WebRequest` confirmou HTTP 200 na página de leitura local. Testes no
  navegador validaram o início por versículo, o botão “Ouvir capítulo” e o
  avanço automático.
- Testes de renderização confirmaram que a tela de anotações mantém o link, mas
  não lista favoritos bíblicos; a visualização dedicada não exibe anotações.
  O servidor de teste foi encerrado ao final.
