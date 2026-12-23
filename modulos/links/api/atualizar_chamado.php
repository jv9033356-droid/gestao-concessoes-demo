<?php
/**
 * LINKS DE INTERNET — registra uma atualizacao (e, se mudar, o novo status) de um chamado
 * Recebe o POST do formulario "Nova atualizacao" de cada chamado em modulos/links/ver.php.
 */

require_once __DIR__ . '/../../../nucleo/iniciar.php';
require_once __DIR__ . '/../funcoes.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    linksIr('index.php');
}
linksExigirCsrf();

$chamadoId = (int) ($_POST['chamado_id'] ?? 0);
$stmt = $pdo->prepare('SELECT id, link_id, status FROM links_chamados WHERE id = ? LIMIT 1');
$stmt->execute([$chamadoId]);
$chamado = $stmt->fetch();
if (!$chamado) {
    linksIr('index.php');
}
$linkId = (int) $chamado['link_id'];

$descricao = linksTexto('descricao', 5000);
$statusNovo = linksCodigo('status', LINKS_STATUS_CHAMADO, $chamado['status']);
if ($descricao === null) {
    linksIr('ver.php', ['id' => $linkId, 'chamado' => $chamadoId, 'erro' => 'Escreva a atualização do chamado.']);
}

$fechando = in_array($statusNovo, LINKS_STATUS_FECHADOS, true);

try {
    $pdo->beginTransaction();
    if ($statusNovo !== $chamado['status']) {
        // Encerrado: marca a data; reaberto: limpa a data de encerramento.
        $stmt = $pdo->prepare('UPDATE links_chamados SET status = ?, resolvido_em = ' . ($fechando ? 'NOW()' : 'NULL') . ' WHERE id = ?');
        $stmt->execute([$statusNovo, $chamadoId]);
    } else {
        $stmt = $pdo->prepare('UPDATE links_chamados SET atualizado_em = NOW() WHERE id = ?');
        $stmt->execute([$chamadoId]);
    }
    $stmt = $pdo->prepare('
        INSERT INTO links_chamado_movimentacoes (chamado_id, descricao, status_anterior, status_novo, usuario)
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmt->execute([$chamadoId, $descricao, $chamado['status'], $statusNovo, linksUsuario()]);
    $pdo->commit();
} catch (PDOException $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Links - falha ao atualizar chamado: ' . $erro->getMessage());
    linksIr('ver.php', ['id' => $linkId, 'chamado' => $chamadoId, 'erro' => 'Erro ao gravar a atualização no banco.']);
}

header('Location: ' . url('modulos/links/ver.php') . '?' . http_build_query(['id' => $linkId, 'ok' => 'atualizacao']), true, 303);
exit;
