<?php
declare(strict_types=1);

namespace ProjetoIntegrador\Helpers;

use DomainException;

final class Seguranca
{
    private function __construct()
    {
    }

    public static function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'httponly' => true,
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function redirecionarSeRecuperacaoPendente(): void
    {
        if (($_SESSION['recuperacao_pendente'] ?? false) !== true) {
            return;
        }

        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $pagina = basename($script);
        if (in_array($pagina, ['configurar-recuperacao.php', 'logout.php'], true)) {
            return;
        }

        $prefixo = strpos($script, '/admin/') !== false ? '../' : '';
        header('Location: ' . $prefixo . 'configurar-recuperacao.php', true, 303);
        exit;
    }

    public static function obterTokenCsrf(): string
    {
        if (!isset($_SESSION['usuarios_csrf']) || !is_string($_SESSION['usuarios_csrf'])) {
            $_SESSION['usuarios_csrf'] = Utils::gerarToken();
        }

        return $_SESSION['usuarios_csrf'];
    }

    /** @param mixed $tokenEnviado O valor recebido pode não ser uma string. */
    public static function validarTokenCsrf($tokenEnviado): void
    {
        $tokenSessao = $_SESSION['usuarios_csrf'] ?? '';
        if (!is_string($tokenEnviado) || !is_string($tokenSessao) || $tokenSessao === '' || !hash_equals($tokenSessao, $tokenEnviado)) {
            throw new DomainException('A solicitação expirou. Atualize a página e tente novamente.');
        }
    }

    public static function escapar(string $valor): string
    {
        return Utils::escapar($valor);
    }

    public static function guardarMensagem(string $mensagem, string $tipo): void
    {
        $_SESSION['usuarios_flash'] = ['mensagem' => $mensagem, 'tipo' => $tipo];
    }

    public static function redirecionarParaLista($busca = ''): void
    {
        $url = 'usuarios.php';
        if (is_string($busca) && trim($busca) !== '') {
            $url .= '?' . http_build_query(['q' => substr(trim($busca), 0, 100)]);
        }

        header('Location: ' . $url, true, 303);
        exit;
    }
}