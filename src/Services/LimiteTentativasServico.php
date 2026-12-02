<?php
declare(strict_types=1);

namespace ProjetoIntegrador\Services;

use DomainException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;
use ProjetoIntegrador\Helpers\Env;

/** Rate limit persistente por escopo e origem; armazena somente HMAC da origem. */
final class LimiteTentativasServico
{
    private PDO $conexao;
    private ?bool $tabelaDisponivel = null;

    public function __construct(PDO $conexao)
    {
        $this->conexao = $conexao;
    }

    public function verificar(string $escopo, string $origem, int $limite, int $janelaSegundos): void
    {
        if (!$this->tabelaDisponivel()) {
            $this->verificarSessao($escopo, $origem, $limite, $janelaSegundos);
            return;
        }

        $chave = $this->criarChave($escopo, $origem);
        $consulta = $this->conexao->prepare(
            'SELECT tentativas, inicio_janela, bloqueado_ate
             FROM limites_tentativas WHERE chave_hash = :chave LIMIT 1'
        );
        $consulta->execute(['chave' => $chave]);
        $estado = $consulta->fetch(PDO::FETCH_ASSOC);
        if ($estado === false) {
            return;
        }

        $agora = time();
        if ((int) $estado['bloqueado_ate'] > $agora) {
            throw new DomainException('Muitas tentativas. Aguarde antes de tentar novamente.');
        }

        if ((int) $estado['inicio_janela'] + $janelaSegundos <= $agora) {
            return;
        }

        if ((int) $estado['tentativas'] >= $limite) {
            throw new DomainException('Muitas tentativas. Aguarde antes de tentar novamente.');
        }
    }

    /** Incrementa sempre, inclusive para respostas genéricas sem conta correspondente. */
    public function consumir(string $escopo, string $origem, int $limite, int $janelaSegundos): void
    {
        $this->registrar($escopo, $origem, $limite, $janelaSegundos, true);
    }

    public function registrarFalha(string $escopo, string $origem, int $limite, int $janelaSegundos): void
    {
        $this->registrar($escopo, $origem, $limite, $janelaSegundos, false);
    }

    public function limpar(string $escopo, string $origem): void
    {
        if (!$this->tabelaDisponivel()) {
            unset($_SESSION[$this->chaveSessao($escopo, $origem)]);
            return;
        }
        $chave = $this->criarChave($escopo, $origem);
        $consulta = $this->conexao->prepare('DELETE FROM limites_tentativas WHERE chave_hash = :chave');
        $consulta->execute(['chave' => $chave]);
    }

    private function registrar(
        string $escopo,
        string $origem,
        int $limite,
        int $janelaSegundos,
        bool $bloquearQuandoAtingirLimite
    ): void {
        if ($limite < 1 || $janelaSegundos < 1) {
            throw new RuntimeException('Parâmetros inválidos para limite de tentativas.');
        }

        if (!$this->tabelaDisponivel()) {
            $this->registrarNaSessao($escopo, $origem, $limite, $janelaSegundos, $bloquearQuandoAtingirLimite);
            return;
        }

        if (mt_rand(1, 100) === 1) {
            $this->conexao->exec(
                'DELETE FROM limites_tentativas WHERE atualizado_em < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 30 DAY)'
            );
        }

        $chave = $this->criarChave($escopo, $origem);
        $agora = time();
        $inserir = $this->conexao->prepare(
            'INSERT IGNORE INTO limites_tentativas (chave_hash, tentativas, inicio_janela, bloqueado_ate)
             VALUES (:chave, 0, :agora, 0)'
        );
        $inserir->execute(['chave' => $chave, 'agora' => $agora]);

        $bloqueado = false;
        $this->conexao->beginTransaction();
        try {
            $consulta = $this->conexao->prepare(
                'SELECT tentativas, inicio_janela, bloqueado_ate
                 FROM limites_tentativas WHERE chave_hash = :chave FOR UPDATE'
            );
            $consulta->execute(['chave' => $chave]);
            $estado = $consulta->fetch(PDO::FETCH_ASSOC);
            if ($estado === false) {
                throw new RuntimeException('Não foi possível carregar o limite de tentativas.');
            }

            $tentativas = (int) $estado['tentativas'];
            $inicio = (int) $estado['inicio_janela'];
            $bloqueadoAte = (int) $estado['bloqueado_ate'];
            if ($bloqueadoAte > $agora) {
                $bloqueado = true;
            } else {
                if ($agora - $inicio >= $janelaSegundos) {
                    $inicio = $agora;
                    $tentativas = 0;
                }
                $tentativas++;
                if ($tentativas >= $limite) {
                    $bloqueadoAte = $agora + $janelaSegundos;
                    $bloqueado = true;
                } else {
                    $bloqueadoAte = 0;
                }

                $atualizar = $this->conexao->prepare(
                    'UPDATE limites_tentativas
                     SET tentativas = :tentativas, inicio_janela = :inicio, bloqueado_ate = :bloqueado
                     WHERE chave_hash = :chave'
                );
                $atualizar->execute([
                    'tentativas' => $tentativas,
                    'inicio' => $inicio,
                    'bloqueado' => $bloqueadoAte,
                    'chave' => $chave,
                ]);
            }
            $this->conexao->commit();
        } catch (Throwable $erro) {
            if ($this->conexao->inTransaction()) {
                $this->conexao->rollBack();
            }
            throw $erro;
        }

        if ($bloqueado && $bloquearQuandoAtingirLimite) {
            throw new DomainException('Muitas tentativas. Aguarde antes de tentar novamente.');
        }
    }

    private function tabelaDisponivel(): bool
    {
        if ($this->tabelaDisponivel !== null) {
            return $this->tabelaDisponivel;
        }

        try {
            $this->conexao->query('SELECT chave_hash FROM limites_tentativas LIMIT 0');
            $this->tabelaDisponivel = true;
        } catch (PDOException $erro) {
            $estado = (string) $erro->getCode();
            $codigoMysql = (int) ($erro->errorInfo[1] ?? 0);
            if ($estado !== '42S02' && $codigoMysql !== 1146) {
                throw $erro;
            }
            $this->tabelaDisponivel = false;
        }

        return $this->tabelaDisponivel;
    }

    private function verificarSessao(string $escopo, string $origem, int $limite, int $janelaSegundos): void
    {
        $registro = $_SESSION[$this->chaveSessao($escopo, $origem)] ?? null;
        if (!is_array($registro)) {
            return;
        }
        $agora = time();
        if ((int) ($registro['bloqueado_ate'] ?? 0) > $agora) {
            throw new DomainException('Muitas tentativas. Aguarde antes de tentar novamente.');
        }
        if ($agora - (int) ($registro['inicio'] ?? 0) >= $janelaSegundos) {
            unset($_SESSION[$this->chaveSessao($escopo, $origem)]);
            return;
        }
        if ((int) ($registro['tentativas'] ?? 0) >= $limite) {
            throw new DomainException('Muitas tentativas. Aguarde antes de tentar novamente.');
        }
    }

    private function registrarNaSessao(
        string $escopo,
        string $origem,
        int $limite,
        int $janelaSegundos,
        bool $bloquearQuandoAtingirLimite
    ): void {
        $chave = $this->chaveSessao($escopo, $origem);
        $agora = time();
        $registro = $_SESSION[$chave] ?? [];
        $inicio = (int) ($registro['inicio'] ?? $agora);
        $tentativas = (int) ($registro['tentativas'] ?? 0);
        if ($agora - $inicio >= $janelaSegundos) {
            $inicio = $agora;
            $tentativas = 0;
        }
        if ((int) ($registro['bloqueado_ate'] ?? 0) > $agora) {
            throw new DomainException('Muitas tentativas. Aguarde antes de tentar novamente.');
        }

        $tentativas++;
        $bloqueadoAte = $tentativas >= $limite ? $agora + $janelaSegundos : 0;
        $_SESSION[$chave] = [
            'tentativas' => $tentativas,
            'inicio' => $inicio,
            'bloqueado_ate' => $bloqueadoAte,
        ];
        if ($bloquearQuandoAtingirLimite && $bloqueadoAte > 0) {
            throw new DomainException('Muitas tentativas. Aguarde antes de tentar novamente.');
        }
    }

    private function chaveSessao(string $escopo, string $origem): string
    {
        $pepper = Env::obter('DB_PASSWORD', 'rate-limit-local');
        $ip = filter_var(trim($origem), FILTER_VALIDATE_IP) !== false ? trim($origem) : 'origem-desconhecida';
        return 'limite_' . hash_hmac('sha256', strtolower(trim($escopo)) . "\0" . $ip, (string) $pepper);
    }

    private function criarChave(string $escopo, string $origem): string
    {
        $pepper = Env::obter('DB_PASSWORD');
        if ($pepper === null || $pepper === '') {
            throw new RuntimeException('Configure DB_PASSWORD para proteger os limites de tentativas.');
        }

        $origem = trim($origem);
        if (filter_var($origem, FILTER_VALIDATE_IP) === false) {
            $origem = 'origem-desconhecida';
        }
        return hash_hmac('sha256', strtolower(trim($escopo)) . "\0" . $origem, $pepper);
    }
}
