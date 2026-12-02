<?php
declare(strict_types=1);

use ProjetoIntegrador\Helpers\Seguranca;
use ProjetoIntegrador\Helpers\Utils;

require_once dirname(__DIR__, 2) . '/src/Bootstrap/admin.php';

$arquivoLog = dirname(__DIR__, 2) . '/logs/erros.log';
$linhas = [];
if (is_file($arquivoLog) && is_readable($arquivoLog)) {
    $handle = fopen($arquivoLog, 'rb');
    if ($handle !== false) {
        while (($linha = fgets($handle)) !== false) {
            $linha = trim($linha);
            if ($linha === '') {
                continue;
            }
            $linhas[] = $linha;
            if (count($linhas) > 200) {
                array_shift($linhas);
            }
        }
        fclose($handle);
    }
}

$registros = [];
foreach (array_reverse($linhas) as $linha) {
    $registro = json_decode($linha, true);
    if (is_array($registro)) {
        $registros[] = $registro;
    } else {
        $registros[] = ['timestamp' => '', 'severity' => 'warning', 'message' => trim($linha), 'file' => '', 'line' => 0, 'suggested_solution' => 'Revise o arquivo de log e a operação que iniciou o registro.'];
    }
}
$registros = array_slice($registros, 0, 200);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <title>Catálogo de erros | Portal Bíblico</title>
    <link rel="stylesheet" href="../css/admin-usuarios.css">
</head>
<body>
<main>
    <header class="cabecalho-pagina">
        <div>
            <h1>Catálogo de erros e inconsistências</h1>
            <p class="subtitulo">Últimos 200 registros técnicos disponíveis.</p>
        </div>
        <a class="botao botao-secundario" href="usuarios.php">Voltar ao painel</a>
    </header>

    <section class="painel">
        <div class="barra-ferramentas">
            <h2>Registros</h2>
            <span class="proprio"><?= count($registros) ?> registros exibidos</span>
        </div>

        <?php if ($registros === []): ?>
            <p class="vazio">Nenhum erro foi registrado até o momento.</p>
        <?php else: ?>
            <div class="tabela-conteudo">
                <table>
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Severidade</th>
                            <th>Problema</th>
                            <th>Origem</th>
                            <th>Solução sugerida</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($registros as $registro): ?>
                        <tr>
                            <td data-label="Data"><?= Utils::escaparHtml((string) ($registro['timestamp'] ?? '')) ?></td>
                            <td data-label="Severidade"><span class="perfil"><?= Utils::escaparHtml(strtoupper((string) ($registro['severity'] ?? 'warning'))) ?></span></td>
                            <td data-label="Problema"><?= Utils::escaparHtml((string) ($registro['message'] ?? $registro['mensagem'] ?? '')) ?></td>
                            <td data-label="Origem">
                                <?= Utils::escaparHtml((string) ($registro['file'] ?? $registro['arquivo'] ?? 'desconhecido')) ?><?= isset($registro['line']) ? ':' . (int) $registro['line'] : '' ?>
                            </td>
                            <td data-label="Solução sugerida"><?= Utils::escaparHtml((string) ($registro['suggested_solution'] ?? $registro['solucao_sugerida'] ?? 'Revise o registro e repita a operação com dados válidos.')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
