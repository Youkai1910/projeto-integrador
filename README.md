# Portal Bíblico

## Estrutura

- `public/` contém as páginas e os recursos acessíveis pelo navegador. Configure
  o document root do servidor web para apontar para esse diretório.
- `public/admin/` contém rotas administrativas protegidas por autenticação e
  pelo ID configurado em `ADMIN_USER_ID`.
- `src/` contém os serviços, modelos, helpers e bootstrap administrativo.
- `vendor/` e `composer.json` ficam na raiz do projeto, fora do document root.
- `logs/` e `database/` também ficam fora do document root.

## Complemento bíblico opcional

O arquivo `database/dumps/biblia_versiculos_lacunas_biblialivre.sql` é um
complemento incremental baseado na versão `biblialivrecorrecao1.json` da Bíblia
Livre. Ele acrescenta somente coordenadas de livro/capítulo/versículo que ainda
não existam na tabela `verses`; não substitui textos existentes e pode ser
executado novamente sem repetir coordenadas já inseridas.

Importe-o somente depois da carga bíblica base. O arquivo
`database/dumps/biblia_versiculos.sql.sql` trunca `verses`; importá-lo novamente
depois do complemento removerá os dados acrescentados. Como a fonte é outra
tradução, o resultado pode misturar traduções, inclusive no mesmo capítulo. O
complemento cobre os 66 livros comuns e não acrescenta os livros deuterocanônicos.

## Desenvolvimento local

Na raiz do projeto, instale as dependências:

```powershell
composer install
```

Inicie o servidor PHP apontando para `public/`:

```powershell
php -S localhost:8000 -t public
```

Depois, acesse `http://localhost:8000`. Configure as variáveis de ambiente do
banco de dados (`DB_HOST`, `DB_NAME`, `DB_USER` e `DB_PASSWORD`) antes de usar as
funcionalidades que precisam dele. Para uma configuração local simples, copie
`.env.example` para `.env` e preencha os valores; o arquivo `.env` não é versionado.
Para habilitar as rotas administrativas,
crie a conta responsável normalmente, consulte seu `id` na tabela `usuarios`
e configure esse valor em `ADMIN_USER_ID`:

```text
ADMIN_USER_ID=1
```

As rotas administrativas ficam indisponíveis até `ADMIN_USER_ID` estar
configurado. Depois disso, o servidor autoriza a conta cujo ID corresponde ao
valor configurado ou uma conta com `usuarios.tipo = 'admin'`. O perfil `editor`
continua no esquema por compatibilidade, mas não recebe acesso administrativo
nesta versão da `main`. Usuários autenticados podem excluir a própria conta em
**Minha conta**, confirmando a senha atual; isso também remove anotações e
favoritos vinculados.

## Docker

Copie `.env.example` para `.env` e preencha senhas próprias em `DB_PASSWORD` e
`MYSQL_ROOT_PASSWORD` antes de iniciar os serviços. O contêiner PHP deve instalar
cURL, PDO MySQL e o autoload Composer durante o build; o volume `vendor_data`
preserva dependências sem depender de `vendor/` no host. Nunca publique nem
reutilize credenciais reais em arquivos versionados.

No Docker, `DB_APP_USER` é a conta MySQL não-root usada pela aplicação;
`DB_USER` pode continuar sendo diferente para o servidor PHP local.

Em instalações Docker já inicializadas, alterar `.env` não muda automaticamente
as credenciais dentro de `mysql_data`. Faça backup e migre as credenciais no
MySQL explicitamente, incluindo criação/concessão para `DB_APP_USER`; não remova
o volume para evitar perda de dados.

A documentação operacional do projeto atual usa um único banco `DB_NAME` para
usuários, anotações, favoritos e dados bíblicos. `BIBLIA_DB_NAME`, presente em
configurações antigas, não separa bancos na implementação atual.

## Recuperação de senha

O cadastro solicita duas perguntas e respostas próprias para permitir a redefinição
local da senha, sem serviço de envio de e-mail. As respostas são armazenadas como
hashes; mesmo assim, perguntas de segurança são uma forma fraca de autenticação.
Não use respostas públicas, compartilhadas ou fáceis de adivinhar. A recuperação
também exige o e-mail e o nome cadastrados.

Contas criadas antes desse recurso (inclusive contas adicionadas pela administração)
precisam configurar as perguntas após o próximo login. O script
`database/dumps/tabelas_usuarios_anotacoes.sql` cria a tabela necessária e pode ser
executado novamente no banco existente. Em uma instalação Docker já inicializada,
os arquivos de `database/init/` não são reexecutados automaticamente; importe o
script de `database/dumps/` no banco existente.

## E-mail de contato

O formulário de contato envia mensagens pelo Formspree. Crie um formulário no
painel do Formspree, confirme o endereço de destino e configure o ID do
formulário no arquivo `.env`:

```text
FORMSPREE_FORM_ID=xoedbywo
```

Esse é o ID do endpoint já criado para este projeto. Se trocar de formulário,
substitua pelo ID correspondente, sem incluir o URL completo. As mensagens são
encaminhadas ao endereço confirmado no Formspree, e o e-mail do visitante é
usado para responder.
O servidor precisa da extensão PHP `curl` e de acesso HTTPS ao Formspree.
No Windows, se o log mostrar erro de certificado CA, baixe o bundle oficial em
`https://curl.se/ca/cacert.pem` e defina `CURL_CA_BUNDLE` no `.env` com o
caminho completo do arquivo. Também é possível definir `curl.cainfo` e
`openssl.cafile` no `php.ini` carregado (`php --ini`). Não desative a
verificação TLS.

## Anotações e favoritos bíblicos

Execute `database/dumps/tabelas_usuarios_anotacoes.sql` no banco configurado
em `DB_NAME` para criar as tabelas de anotações e favoritos bíblicos. Em uma
instalação existente, execute o script novamente para criar a tabela de
favoritos e converter perfis antigos em contas de usuário padrão. Usuários
autenticados podem favoritar versículos e capítulos na página de leitura; esses
itens aparecem em uma seção própria na página de anotações.

## Limite de tentativas e compatibilidade de perfis

O login limita falhas por endereço de origem e o fluxo de recuperação limita
solicitações por origem, com janela temporária persistida na tabela
`limites_tentativas`. O hash armazenado usa HMAC com a credencial do banco; o IP
não é persistido em texto. Em bancos existentes, execute novamente
`database/dumps/tabelas_usuarios_anotacoes.sql` antes de depender do limite
persistente; se a tabela ainda não existir, a aplicação usa fallback limitado à
sessão até a migração ser aplicada.

A política ativa da `main` é de usuário comum e administrador identificado por
`ADMIN_USER_ID` ou perfil `admin`, após a configuração obrigatória do bootstrap.
O perfil `editor` permanece no ENUM por compatibilidade, mas não recebe acesso
administrativo. Regras editoriais e restrições antigas de autoexclusão descritas
no histórico da `biblia_anderson` são referências legadas, não a política ativa.
