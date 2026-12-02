<?php
declare(strict_types=1);

namespace ProjetoIntegrador\Helpers;

use Throwable;

final class LogServico
{
    private const LIMITE_LOG_BYTES = 5242880;
    private const MAX_TRACE_BYTES = 3000;

    private function __construct()
    {
    }

    public static function configurar(): void
    {
        $diretorioLogs = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($diretorioLogs)) {
            mkdir($diretorioLogs, 0775, true);
        }

        $arquivoLog = $diretorioLogs . DIRECTORY_SEPARATOR . 'erros.log';
		self::rotacionarSeNecessario($arquivoLog);
        ini_set('display_errors', '0');
        error_reporting(E_ALL);
        ini_set('log_errors', '1');
        ini_set('error_log', $arquivoLog);
    }

    public static function registrar(Throwable $erro, string $contexto = ''): void
    {
        $mensagem = self::sanitizar($erro->getMessage());
        $registro = [
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'severity' => 'error',
            'context' => self::sanitizar($contexto),
            'message' => $mensagem,
            'file' => self::arquivoRelativo($erro->getFile()),
            'line' => $erro->getLine(),
            'request_method' => isset($_SERVER['REQUEST_METHOD']) ? (string) $_SERVER['REQUEST_METHOD'] : 'CLI',
            'request_uri' => isset($_SERVER['REQUEST_URI']) ? self::caminhoRequisicao((string) $_SERVER['REQUEST_URI']) : 'CLI',
            'suggested_solution' => self::sugerirSolucao($mensagem),
            'trace' => substr(self::sanitizar($erro->getTraceAsString()), 0, self::MAX_TRACE_BYTES),
        ];

        $linha = json_encode($registro, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if (is_string($linha)) {
            $arquivoLog = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'erros.log';
            self::rotacionarSeNecessario($arquivoLog);
            @file_put_contents($arquivoLog, $linha . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }

    private static function rotacionarSeNecessario(string $arquivoLog): void
    {
        if (!is_file($arquivoLog) || (int) @filesize($arquivoLog) < self::LIMITE_LOG_BYTES) {
            return;
        }

        $anterior = $arquivoLog . '.1';
        if (is_file($anterior)) {
            @unlink($anterior);
        }
        @rename($arquivoLog, $anterior);
    }

    private static function sanitizar(string $valor): string
    {
        $valor = preg_replace('/(password|senha|token|secret)[=: ]+[^\s;]+/i', '$1=[oculto]', $valor) ?? $valor;
        return substr(trim($valor), 0, 2000);
    }

    private static function arquivoRelativo(string $arquivo): string
    {
        $raiz = rtrim(str_replace('\\', '/', dirname(__DIR__, 2)), '/') . '/';
        $caminho = str_replace('\\', '/', $arquivo);
        return strpos($caminho, $raiz) === 0 ? substr($caminho, strlen($raiz)) : basename($caminho);
    }

    private static function caminhoRequisicao(string $uri): string
    {
        $caminho = parse_url($uri, PHP_URL_PATH);
        return is_string($caminho) ? substr($caminho, 0, 300) : '/';
    }

    private static function sugerirSolucao(string $mensagem): string
    {
        $texto = strtolower($mensagem);
        if (strpos($texto, 'access denied') !== false || strpos($texto, 'acesso negado') !== false) {
            return 'Confira DB_USER, DB_PASSWORD e as permissões da conta MySQL.';
        }
        if (strpos($texto, 'unknown database') !== false || strpos($texto, 'does not exist') !== false) {
            return 'Confirme DB_NAME e execute os scripts SQL no banco selecionado.';
        }
        if (strpos($texto, 'could not find driver') !== false || strpos($texto, 'pdo_mysql') !== false) {
            return 'Habilite PDO MySQL na instalação PHP ou no container.';
        }
        if (strpos($texto, 'curl') !== false || strpos($texto, 'formspree') !== false) {
            return 'Verifique ext-curl, FORMSPREE_FORM_ID e a validação do certificado TLS.';
        }
        if (strpos($texto, 'csrf') !== false || strpos($texto, 'token') !== false) {
            return 'Atualize a sessão e reenvie o formulário usando um token CSRF atual.';
        }
        return 'Revise a origem e o contexto deste registro e reproduza a operação em ambiente de teste.';
    }
}
