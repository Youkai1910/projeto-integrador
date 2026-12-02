<?php
declare(strict_types=1);

use ProjetoIntegrador\Database\ConexaoBD;
use ProjetoIntegrador\Helpers\Seguranca;
use ProjetoIntegrador\Helpers\Validacoes;
use ProjetoIntegrador\Services\RecuperacaoSenhaServico;

require_once dirname(__DIR__) . '/vendor/autoload.php';

use ProjetoIntegrador\Helpers\LogServico;

LogServico::configurar();
Seguranca::iniciarSessao();

$usuarioSessao = $_SESSION['usuario'] ?? null;
$usuarioId = is_array($usuarioSessao)
    ? Validacoes::idPositivo($usuarioSessao['id'] ?? null)
    : null;
if ($usuarioId === null) {
    $_SESSION['auth_flash'] = [
        'mensagem' => 'Entre na sua conta para configurar a recuperação de senha.',
        'tipo' => 'erro',
    ];
    header('Location: login.php', true, 303);
    exit;
}

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Método não permitido.');
}

$erros = [];
$sucessoSalvo = $_SESSION['configuracao_recuperacao_flash'] ?? '';
$sucesso = is_string($sucessoSalvo) ? $sucessoSalvo : '';
unset($_SESSION['configuracao_recuperacao_flash']);
$tokenCsrf = Seguranca::obterTokenCsrf();

try {
    $servico = new RecuperacaoSenhaServico(ConexaoBD::getConexao());
    if ($servico->possuiPerguntas($usuarioId)) {
        unset($_SESSION['recuperacao_pendente']);
        if ($sucesso === '') {
            header('Location: index.php', true, 303);
            exit;
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Seguranca::validarTokenCsrf($_POST['csrf_token'] ?? null);
        $pergunta1 = $_POST['pergunta_1'] ?? null;
        $resposta1 = $_POST['resposta_1'] ?? null;
        $pergunta2 = $_POST['pergunta_2'] ?? null;
        $resposta2 = $_POST['resposta_2'] ?? null;
        if (!is_string($pergunta1) || !is_string($resposta1)
            || !is_string($pergunta2) || !is_string($resposta2)) {
            throw new DomainException('Informe duas perguntas e suas respostas.');
        }

        $servico->configurar($usuarioId, $pergunta1, $resposta1, $pergunta2, $resposta2);
        unset($_SESSION['recuperacao_pendente']);
        $_SESSION['configuracao_recuperacao_flash'] = 'A recuperação de senha foi configurada.';
        header('Location: configurar-recuperacao.php', true, 303);
        exit;
    }
} catch (DomainException $erro) {
    $erros[] = $erro->getMessage();
} catch (Throwable $erro) {
    \ProjetoIntegrador\Helpers\LogServico::registrar($erro, 'Configuração de recuperação');
    $erros[] = 'Não foi possível salvar as perguntas. Tente novamente.';
}

$nomeUsuario = is_array($usuarioSessao) && is_string($usuarioSessao['nome'] ?? null)
    ? $usuarioSessao['nome']
    : 'usuário';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperação de senha | Portal Bíblico</title>
    <link rel="stylesheet" href="css/publico.css">
</head>
<body>
    <main class="cartao-publico">
        <a class="voltar" href="logout.php">Sair da conta</a>
        <h1>Configure a recuperação de senha</h1>
        <p>Olá, <?= Seguranca::escapar($nomeUsuario) ?>. Para continuar, crie duas perguntas e respostas que você lembrará.</p>
        <p class="aviso erro" role="note">As respostas não são enviadas por e-mail. Escolha informações difíceis de adivinhar e não use dados públicos.</p>
        <?php if ($sucesso !== ''): ?>
            <p class="aviso sucesso" role="status"><?= Seguranca::escapar($sucesso) ?></p>
            <p class="nota"><a href="index.php">Continuar para o portal</a></p>
        <?php endif; ?>
        <?php foreach ($erros as $erro): ?>
            <p class="aviso erro" role="alert"><?= Seguranca::escapar($erro) ?></p>
        <?php endforeach; ?>
        <?php if ($sucesso === ''): ?>
            <form method="post" action="configurar-recuperacao.php" class="form-publico">
                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                <label>Pergunta de segurança 1<input type="text" name="pergunta_1" maxlength="255" required></label>
                <label>Resposta 1<input type="text" name="resposta_1" maxlength="255" autocomplete="off" required></label>
                <label>Pergunta de segurança 2<input type="text" name="pergunta_2" maxlength="255" required></label>
                <label>Resposta 2<input type="text" name="resposta_2" maxlength="255" autocomplete="off" required></label>
                <button type="submit">Salvar perguntas</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
