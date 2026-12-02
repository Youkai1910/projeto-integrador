<?php
declare(strict_types=1);

use ProjetoIntegrador\Database\ConexaoBD;
use ProjetoIntegrador\Helpers\Seguranca;
use ProjetoIntegrador\Services\RecuperacaoSenhaServico;
use ProjetoIntegrador\Services\UsuarioServico;

require_once dirname(__DIR__) . '/vendor/autoload.php';

use ProjetoIntegrador\Helpers\LogServico;

LogServico::configurar();

Seguranca::iniciarSessao();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cadastroRealizado = false;
    $conexao = null;
    try {
        Seguranca::validarTokenCsrf($_POST['csrf_token'] ?? null);
        $nome = $_POST['nome'] ?? '';
        $email = $_POST['email'] ?? '';
        $senha = $_POST['senha'] ?? '';
        $pergunta1 = $_POST['pergunta_1'] ?? '';
        $resposta1 = $_POST['resposta_1'] ?? '';
        $pergunta2 = $_POST['pergunta_2'] ?? '';
        $resposta2 = $_POST['resposta_2'] ?? '';
        if (!is_string($nome) || !is_string($email) || !is_string($senha)
            || !is_string($pergunta1) || !is_string($resposta1)
            || !is_string($pergunta2) || !is_string($resposta2)) {
            throw new \DomainException('Confira os dados informados e tente novamente.');
        }

        $conexao = ConexaoBD::getConexao();
        $conexao->beginTransaction();
        $servico = new UsuarioServico($conexao);
        $usuarioId = $servico->inserir($nome, $email, $senha);
        (new RecuperacaoSenhaServico($conexao))->configurar(
            $usuarioId,
            $pergunta1,
            $resposta1,
            $pergunta2,
            $resposta2
        );
        $conexao->commit();
        $cadastroRealizado = true;
    } catch (\DomainException $e) {
        if ($conexao instanceof \PDO && $conexao->inTransaction()) {
            $conexao->rollBack();
        }
        $_SESSION['cadastro_flash'] = ['mensagem' => $e->getMessage(), 'tipo' => 'erro'];
    } catch (\Throwable $e) {
        if ($conexao instanceof \PDO && $conexao->inTransaction()) {
            $conexao->rollBack();
        }
        \ProjetoIntegrador\Helpers\LogServico::registrar($e, 'Cadastro público');
        $_SESSION['cadastro_flash'] = ['mensagem' => 'Não foi possível concluir o cadastro. Confira a conexão e tente novamente.', 'tipo' => 'erro'];
    }

    if ($cadastroRealizado) {
        header('Location: login.php', true, 303);
    } else {
        header('Location: cadastro.php', true, 303);
    }
    exit;
}

$flash = $_SESSION['cadastro_flash'] ?? null;
unset($_SESSION['cadastro_flash']);
$mensagem = is_array($flash) ? (string) ($flash['mensagem'] ?? '') : '';
$tipoMensagem = is_array($flash) ? (string) ($flash['tipo'] ?? '') : '';
$tokenCsrf = Seguranca::obterTokenCsrf();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro | Portal Bíblico</title>
    <link rel="stylesheet" href="css/publico.css">
</head>
<body>
    <main class="cartao-publico">
        <a class="voltar" href="index.php">← Voltar ao Portal Bíblico</a>
        <h1>Crie sua conta</h1>
        <p>Cadastre-se para fazer parte do Portal Bíblico.</p>
        <?php if ($mensagem !== ''): ?>
            <p class="aviso <?= $tipoMensagem === 'sucesso' ? 'sucesso' : 'erro' ?>" role="status"><?= Seguranca::escapar($mensagem) ?></p>
        <?php endif; ?>
        <form method="post" action="cadastro.php" class="form-publico">
            <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
            <label>Nome completo<input type="text" name="nome" maxlength="150" autocomplete="name" required></label>
            <label>E-mail<input type="email" name="email" maxlength="254" autocomplete="email" required></label>
            <label>Senha (mínimo 8 caracteres)<input type="password" name="senha" minlength="8" maxlength="4096" autocomplete="new-password" required></label>
            <div class="nota nota-ajuda">
                <div class="ajuda-interativa">
                    <details>
                        <summary class="ajuda-botao" aria-label="Ajuda sobre perguntas de segurança" aria-describedby="ajuda-perguntas-seguranca">?</summary>
                    </details>
                    <span class="ajuda-balao">
                        <button class="ajuda-fechar" type="button" aria-label="Fechar ajuda">×</button>
                        <span id="ajuda-perguntas-seguranca">
                            Escolha duas perguntas diferentes cuja resposta só você conheça.
                            <br><strong>Exemplo:</strong> “Qual era o nome do meu primeiro animal?” — “Luna”.
                            Na recuperação, maiúsculas e espaços extras não fazem diferença. Evite respostas fáceis de descobrir.
                        </span>
                    </span>
                </div>
                <span>Crie duas perguntas e respostas para recuperar sua senha. Evite informações públicas ou fáceis de adivinhar.</span>
            </div>
            <label>Pergunta de segurança 1<input type="text" name="pergunta_1" maxlength="255" required></label>
            <label>Resposta 1<input type="text" name="resposta_1" maxlength="255" autocomplete="off" required></label>
            <label>Pergunta de segurança 2<input type="text" name="pergunta_2" maxlength="255" required></label>
            <label>Resposta 2<input type="text" name="resposta_2" maxlength="255" autocomplete="off" required></label>
            <button type="submit">Criar conta</button>
        </form>
        <p class="nota">Já possui uma conta? <a href="login.php">Entrar</a>.</p>
        <p class="nota">Novas contas são contas de usuário padrão.</p>
    </main>
    <script src="js/ajuda-publica.js" defer></script>
</body>
</html>
