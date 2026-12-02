<?php
declare(strict_types=1);

use ProjetoIntegrador\Database\ConexaoBD;
use ProjetoIntegrador\Helpers\Seguranca;
use ProjetoIntegrador\Services\RecuperacaoSenhaServico;
use ProjetoIntegrador\Services\LimiteTentativasServico;

require_once dirname(__DIR__) . '/vendor/autoload.php';

use ProjetoIntegrador\Helpers\LogServico;

LogServico::configurar();
Seguranca::iniciarSessao();
Seguranca::redirecionarSeRecuperacaoPendente();

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Método não permitido.');
}

if (($_GET['novo'] ?? null) === '1') {
    unset($_SESSION['recuperacao_desafio']);
}

$inicioJanela = (int) ($_SESSION['recuperacao_janela'] ?? 0);
if ($inicioJanela > 0 && time() - $inicioJanela >= 900) {
    unset(
        $_SESSION['recuperacao_janela'],
        $_SESSION['recuperacao_tentativas'],
        $_SESSION['recuperacao_consultas'],
        $_SESSION['recuperacao_bloqueada_ate']
    );
}

$mensagem = (string) ($_SESSION['recuperacao_flash'] ?? '');
unset($_SESSION['recuperacao_flash']);
$erros = [];
$tokenCsrf = Seguranca::obterTokenCsrf();
$bloqueadoAte = (int) ($_SESSION['recuperacao_bloqueada_ate'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        Seguranca::validarTokenCsrf($_POST['csrf_token'] ?? null);
        if ($bloqueadoAte > time()) {
            throw new DomainException('Muitas tentativas. Aguarde 15 minutos antes de tentar novamente.');
        }

        $servico = new RecuperacaoSenhaServico(ConexaoBD::getConexao());
        $limites = new LimiteTentativasServico(ConexaoBD::getConexao());
        $limites->consumir('recuperacao', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), 20, 900);
        $etapa = $_POST['etapa'] ?? null;
        if ($etapa === 'email') {
            if ($inicioJanela === 0 || time() - $inicioJanela >= 900) {
                $_SESSION['recuperacao_janela'] = time();
                $_SESSION['recuperacao_consultas'] = 0;
            }
            $consultas = (int) ($_SESSION['recuperacao_consultas'] ?? 0) + 1;
            $_SESSION['recuperacao_consultas'] = $consultas;
            if ($consultas > 10) {
                $_SESSION['recuperacao_bloqueada_ate'] = time() + 900;
                unset($_SESSION['recuperacao_desafio']);
                throw new DomainException('Muitas solicitações. Aguarde 15 minutos antes de tentar novamente.');
            }

            $email = $_POST['email'] ?? null;
            $nome = $_POST['nome'] ?? null;
            if (!is_string($email) || !is_string($nome)) {
                throw new DomainException('Informe o e-mail e o nome cadastrados.');
            }

            $perguntas = $servico->obterPerguntasPorEmail($email, $nome);
            if ($perguntas === null) {
                unset($_SESSION['recuperacao_desafio']);
                $_SESSION['recuperacao_flash'] = 'Se os dados corresponderem a uma conta configurada, as perguntas de recuperação serão exibidas.';
            } else {
                $_SESSION['recuperacao_desafio'] = [
                    'usuario_id' => $perguntas['usuario_id'],
                    'nome' => $perguntas['nome'],
                    'pergunta_1' => $perguntas['pergunta_1'],
                    'pergunta_2' => $perguntas['pergunta_2'],
                    'criado_em' => time(),
                ];
                $_SESSION['recuperacao_flash'] = 'Responda às perguntas e informe seu nome exatamente como está cadastrado.';
            }

            header('Location: recuperar-senha.php', true, 303);
            exit;
        }

        $desafio = $_SESSION['recuperacao_desafio'] ?? null;
        if ($etapa !== 'respostas' || !is_array($desafio)
            || !isset($desafio['usuario_id'], $desafio['criado_em'])
            || time() - (int) $desafio['criado_em'] > 900) {
            unset($_SESSION['recuperacao_desafio']);
            throw new DomainException('A solicitação expirou. Informe seu e-mail novamente.');
        }

        $resposta1 = $_POST['resposta_1'] ?? null;
        $resposta2 = $_POST['resposta_2'] ?? null;
        $novaSenha = $_POST['nova_senha'] ?? null;
        if (!is_string($desafio['nome'] ?? null) || !is_string($resposta1) || !is_string($resposta2)
            || !is_string($novaSenha)) {
            throw new DomainException('Os dados de recuperação são inválidos ou não correspondem à conta.');
        }

        $servico->redefinirSenha(
            (int) $desafio['usuario_id'],
            $desafio['nome'],
            $resposta1,
            $resposta2,
            $novaSenha
        );
        unset(
            $_SESSION['recuperacao_desafio'],
            $_SESSION['recuperacao_tentativas'],
            $_SESSION['recuperacao_consultas'],
            $_SESSION['recuperacao_janela'],
            $_SESSION['recuperacao_bloqueada_ate']
        );
        $_SESSION['auth_flash'] = [
            'mensagem' => 'Senha alterada. Entre com sua nova senha.',
            'tipo' => 'sucesso',
        ];
        header('Location: login.php', true, 303);
        exit;
    } catch (DomainException $erro) {
        if (isset($_POST['etapa']) && $_POST['etapa'] === 'respostas') {
            $tentativas = (int) ($_SESSION['recuperacao_tentativas'] ?? 0) + 1;
            $_SESSION['recuperacao_tentativas'] = $tentativas;
            if ($tentativas >= 5) {
                $_SESSION['recuperacao_bloqueada_ate'] = time() + 900;
                unset($_SESSION['recuperacao_desafio']);
                $erros[] = 'Muitas tentativas. Aguarde 15 minutos antes de tentar novamente.';
            } else {
                $erros[] = $erro->getMessage();
            }
        } else {
            $erros[] = $erro->getMessage();
        }
    } catch (Throwable $erro) {
        \ProjetoIntegrador\Helpers\LogServico::registrar($erro, 'Recuperação de senha');
        $erros[] = 'Não foi possível processar a solicitação. Tente novamente.';
    }
}

$desafio = $_SESSION['recuperacao_desafio'] ?? null;
if (is_array($desafio)
    && (!isset($desafio['criado_em']) || time() - (int) $desafio['criado_em'] > 900)) {
    unset($_SESSION['recuperacao_desafio']);
    $desafio = null;
}
$bloqueadoAte = (int) ($_SESSION['recuperacao_bloqueada_ate'] ?? 0);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar senha | Portal Bíblico</title>
    <link rel="stylesheet" href="css/publico.css">
</head>
<body>
    <main class="cartao-publico">
        <a class="voltar" href="login.php">Voltar ao login</a>
        <h1>Recuperar senha</h1>
        <p>Informe o e-mail e o nome cadastrados. Para redefinir a senha, também será necessário responder às duas perguntas de segurança.</p>
        <?php if ($mensagem !== ''): ?>
            <p class="aviso" role="status"><?= Seguranca::escapar($mensagem) ?></p>
        <?php endif; ?>
        <?php foreach ($erros as $erro): ?>
            <p class="aviso erro" role="alert"><?= Seguranca::escapar($erro) ?></p>
        <?php endforeach; ?>
        <?php if ($bloqueadoAte > time()): ?>
            <p class="aviso erro" role="alert">Muitas tentativas. Aguarde antes de tentar novamente.</p>
        <?php else: ?>
            <?php if (!is_array($desafio)): ?>
                <form method="post" action="recuperar-senha.php" class="form-publico">
                    <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                    <input type="hidden" name="etapa" value="email">
                    <label>E-mail da conta<input type="email" name="email" maxlength="254" autocomplete="email" required></label>
                    <label>Nome cadastrado<input type="text" name="nome" maxlength="150" autocomplete="name" required></label>
                    <button type="submit">Continuar</button>
                </form>
            <?php else: ?>
                <form method="post" action="recuperar-senha.php" class="form-publico">
                    <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                    <input type="hidden" name="etapa" value="respostas">
                    <label><?= Seguranca::escapar((string) $desafio['pergunta_1']) ?><input type="text" name="resposta_1" maxlength="255" autocomplete="off" required></label>
                    <label><?= Seguranca::escapar((string) $desafio['pergunta_2']) ?><input type="text" name="resposta_2" maxlength="255" autocomplete="off" required></label>
                    <label>Nova senha (mínimo 8 caracteres)<input type="password" name="nova_senha" minlength="8" maxlength="4096" autocomplete="new-password" required></label>
                    <button type="submit">Redefinir senha</button>
                </form>
                <p class="nota"><a href="recuperar-senha.php?novo=1">Usar outro e-mail</a></p>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
