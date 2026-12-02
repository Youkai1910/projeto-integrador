# Registro de erros

O arquivo `erros.log` é protegido pelo `.htaccess` e não deve ser publicado publicamente.

Falhas registradas por `LogServico::registrar()` usam uma linha JSON com:

- data/hora UTC;
- severidade;
- mensagem sanitizada;
- arquivo e linha;
- método e caminho da requisição;
- solução sugerida;
- stack trace de exceções críticas.

Mensagens nativas enviadas diretamente por PHP `error_log()` podem aparecer como
texto legado; a tela administrativa as exibe com uma solução genérica. Novas
exceções devem usar `LogServico::registrar($erro, $contexto)` para gerar dados
estruturados. Senhas, tokens e dados de conexão não devem ser incluídos nos
registros. Para análise, use somente a rota protegida ou acesso local no servidor.

O arquivo atual é limitado a 5 MiB por rotação, mantendo no máximo uma cópia
`erros.log.1`. Ambos permanecem fora da raiz web e são ignorados pelo Git.
