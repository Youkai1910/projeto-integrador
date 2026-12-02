<?php
declare(strict_types=1);

use ProjetoIntegrador\Helpers\Seguranca;

require_once dirname(__DIR__, 2) . '/src/Bootstrap/admin.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	header('Allow: POST');
	exit('Método não permitido.');
}

$busca = $_POST['q'] ?? '';
try {
	Seguranca::validarTokenCsrf($_POST['csrf_token'] ?? null);
	$idUsuario = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
	if ($idUsuario === false || $idUsuario < 1) {
		throw new DomainException('O usuário informado é inválido.');
	}

	if (!$ehAdministrador) {
		http_response_code(403);
		Seguranca::guardarMensagem('A exclusão permanente exige a conta configurada pela equipe.', 'erro');
		Seguranca::redirecionarParaLista($busca);
	}

	$usuarioServico->excluir((int) $idUsuario, $idAdministrador);
	Seguranca::guardarMensagem('A conta e suas anotações vinculadas foram removidas.', 'sucesso');
} catch (DomainException $e) {
	Seguranca::guardarMensagem($e->getMessage(), 'erro');
} catch (Throwable $e) {
	\ProjetoIntegrador\Helpers\LogServico::registrar($e, 'Exclusão administrativa de usuário');
	Seguranca::guardarMensagem('Não foi possível excluir a conta. Tente novamente.', 'erro');
}

Seguranca::redirecionarParaLista($busca);
