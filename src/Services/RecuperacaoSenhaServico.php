<?php
declare(strict_types=1);

namespace ProjetoIntegrador\Services;

use DomainException;
use PDO;
use RuntimeException;
use ProjetoIntegrador\Helpers\Validacoes;

final class RecuperacaoSenhaServico
{
    private PDO $conexao;

    public function __construct(PDO $conexao)
    {
        $this->conexao = $conexao;
    }

    public function possuiPerguntas(int $usuarioId): bool
    {
        $consulta = $this->conexao->prepare(
            'SELECT 1 FROM recuperacao_conta WHERE usuario_id = :usuario_id LIMIT 1'
        );
        $consulta->execute(['usuario_id' => $usuarioId]);

        return $consulta->fetchColumn() !== false;
    }

    public function configurar(
        int $usuarioId,
        string $pergunta1,
        string $resposta1,
        string $pergunta2,
        string $resposta2
    ): void {
        if ($usuarioId < 1) {
            throw new DomainException('A conta informada é inválida.');
        }

        $pergunta1 = $this->validarPergunta($pergunta1);
        $pergunta2 = $this->validarPergunta($pergunta2);
        if ($this->normalizarTexto($pergunta1) === $this->normalizarTexto($pergunta2)) {
            throw new DomainException('Informe duas perguntas diferentes.');
        }

        $resposta1 = $this->normalizarResposta($resposta1);
        $resposta2 = $this->normalizarResposta($resposta2);
        // Keep password_hash input fixed-size because PASSWORD_DEFAULT may use bcrypt.
        $hashResposta1 = password_hash(hash('sha256', $resposta1), PASSWORD_DEFAULT);
        $hashResposta2 = password_hash(hash('sha256', $resposta2), PASSWORD_DEFAULT);
        if ($hashResposta1 === false || $hashResposta2 === false) {
            throw new RuntimeException('Não foi possível proteger as respostas de recuperação.');
        }

        $consulta = $this->conexao->prepare(
            'INSERT INTO recuperacao_conta
                (usuario_id, pergunta_1, resposta_1_hash, pergunta_2, resposta_2_hash)
             VALUES
                (:usuario_id, :pergunta_1, :resposta_1_hash, :pergunta_2, :resposta_2_hash)'
        );
        $consulta->execute([
            'usuario_id' => $usuarioId,
            'pergunta_1' => $pergunta1,
            'resposta_1_hash' => $hashResposta1,
            'pergunta_2' => $pergunta2,
            'resposta_2_hash' => $hashResposta2,
        ]);
    }

    /** @return array{usuario_id:int, nome:string, pergunta_1:string, pergunta_2:string}|null */
    public function obterPerguntasPorEmail(string $email, string $nome): ?array
    {
        $email = trim($email);
        $nome = trim($nome);
        if (!Validacoes::email($email) || !Validacoes::nome($nome)) {
            return null;
        }

        $consulta = $this->conexao->prepare(
            'SELECT u.id, u.nome, r.pergunta_1, r.pergunta_2
             FROM usuarios u
             INNER JOIN recuperacao_conta r ON r.usuario_id = u.id
             WHERE u.email = :email
             LIMIT 1'
        );
        $consulta->execute(['email' => $email]);
        $dados = $consulta->fetch(PDO::FETCH_ASSOC);
        if ($dados === false
            || $this->normalizarTexto((string) $dados['nome']) !== $this->normalizarTexto($nome)) {
            return null;
        }

        return [
            'usuario_id' => (int) $dados['id'],
            'nome' => (string) $dados['nome'],
            'pergunta_1' => (string) $dados['pergunta_1'],
            'pergunta_2' => (string) $dados['pergunta_2'],
        ];
    }

    public function redefinirSenha(
        int $usuarioId,
        string $nome,
        string $resposta1,
        string $resposta2,
        string $novaSenha
    ): void {
        if ($usuarioId < 1 || !Validacoes::nome($nome) || !Validacoes::senha($novaSenha)) {
            throw new DomainException('Os dados de recuperação são inválidos ou não correspondem à conta.');
        }

        $resposta1 = $this->normalizarResposta($resposta1);
        $resposta2 = $this->normalizarResposta($resposta2);

        $consulta = $this->conexao->prepare(
            'SELECT u.nome, r.resposta_1_hash, r.resposta_2_hash
             FROM usuarios u
             INNER JOIN recuperacao_conta r ON r.usuario_id = u.id
             WHERE u.id = :usuario_id
             LIMIT 1'
        );
        $consulta->execute(['usuario_id' => $usuarioId]);
        $dados = $consulta->fetch(PDO::FETCH_ASSOC);

        if ($dados === false
            || $this->normalizarTexto((string) $dados['nome']) !== $this->normalizarTexto(trim($nome))
            || !password_verify(hash('sha256', $resposta1), (string) $dados['resposta_1_hash'])
            || !password_verify(hash('sha256', $resposta2), (string) $dados['resposta_2_hash'])) {
            throw new DomainException('Os dados de recuperação são inválidos ou não correspondem à conta.');
        }

        $hashSenha = password_hash($novaSenha, PASSWORD_DEFAULT);
        if ($hashSenha === false) {
            throw new RuntimeException('Não foi possível proteger a nova senha.');
        }

        $atualizacao = $this->conexao->prepare(
            'UPDATE usuarios SET senha = :senha WHERE id = :usuario_id'
        );
        $atualizacao->execute([
            'senha' => $hashSenha,
            'usuario_id' => $usuarioId,
        ]);
        if ($atualizacao->rowCount() !== 1) {
            throw new RuntimeException('Não foi possível atualizar a senha da conta.');
        }
    }

    private function validarPergunta(string $pergunta): string
    {
        $pergunta = trim($pergunta);
        if ($pergunta === '' || preg_match('//u', $pergunta) !== 1
            || $this->comprimentoTexto($pergunta) > 255) {
            throw new DomainException('Cada pergunta deve conter até 255 caracteres.');
        }

        return $pergunta;
    }

    private function normalizarResposta(string $resposta): string
    {
        $resposta = trim($resposta);
        if ($resposta === '' || preg_match('//u', $resposta) !== 1 || strlen($resposta) > 1020) {
            throw new DomainException('Informe respostas válidas para as duas perguntas.');
        }

        $resposta = preg_replace('/\s+/u', ' ', $resposta);
        if (!is_string($resposta) || $resposta === '') {
            throw new DomainException('Informe respostas válidas para as duas perguntas.');
        }

        return function_exists('mb_strtolower')
            ? mb_strtolower($resposta, 'UTF-8')
            : strtolower($resposta);
    }

    private function normalizarTexto(string $texto): string
    {
        $texto = preg_replace('/\s+/u', ' ', trim($texto));
        if (!is_string($texto)) {
            return '';
        }

        return function_exists('mb_strtolower')
            ? mb_strtolower($texto, 'UTF-8')
            : strtolower($texto);
    }

    private function comprimentoTexto(string $texto): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($texto, 'UTF-8');
        }

        $comprimento = preg_match_all('/./us', $texto);
        return $comprimento === false ? PHP_INT_MAX : $comprimento;
    }
}
