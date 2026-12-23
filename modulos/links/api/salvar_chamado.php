<?php
/**
 * LINKS DE INTERNET — abre um chamado na ficha do link
 * Recebe o POST do formulario "Abrir chamado" de modulos/links/ver.php.
 */

require_once __DIR__ . '/../../../nucleo/iniciar.php';
require_once __DIR__ . '/../funcoes.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    linksIr('index.php');
}
linksExigirCsrf();

$linkId = (int) ($_POST['link_id'] ?? 0);
$stmt = $pdo->prepare('SELECT COUNT(*) FROM links_internet WHERE id = ?');
$stmt->execute([$linkId]);
if (!$linkId || !(int) $stmt->fetchColumn()) {
    linksIr('index.php');
}
$voltar = static fn(string $erro) => linksIr('ver.php', ['id' => $linkId, 'novo' => 1, 'erro' => $erro]);

$motivo = linksCodigo('motivo', LINKS_MOTIVOS);
$descricao = linksTexto('descricao', 5000);
$abertoBruto = trim((string) ($_POST['aberto_em'] ?? ''));
$aberto = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $abertoBruto);
$prazoBruto = trim((string) ($_POST['prazo'] ?? ''));
$prazo = linksData('prazo');

if ($motivo === null) {
    $voltar('Selecione o motivo do chamado.');
}
if ($descricao === null) {
    $voltar('Descreva o chamado.');
}
if (!$aberto || $aberto->format('Y-m-d\TH:i') !== $abertoBruto) {
    $voltar('Data de abertura inválida.');
}
if ($prazoBruto !== '' && $prazo === null) {
    $voltar('Prazo inválido.');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('
        INSERT INTO links_chamados (link_id, protocolo, motivo, descricao, aberto_em, prazo, status, responsavel)
        VALUES (?, ?, ?, ?, ?, ?, \'ABERTO\', ?)
    ');
    $stmt->execute([$linkId, linksTexto('protocolo', 100), $motivo, $descricao, $aberto->format('Y-m-d H:i:s'), $prazo, linksTexto('responsavel', 120)]);
    $chamadoId = (int) $pdo->lastInsertId();

    $stmt = $pdo->prepare('
        INSERT INTO links_chamado_movimentacoes (chamado_id, descricao, status_anterior, status_novo, usuario)
        VALUES (?, ?, NULL, \'ABERTO\', ?)
    ');
    $stmt->execute([$chamadoId, 'Chamado aberto.', linksUsuario()]);
    $pdo->commit();
} catch (PDOException $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Links - falha ao abrir chamado: ' . $erro->getMessage());
    $voltar('Erro ao gravar o chamado no banco.');
}

header('Location: ' . url('modulos/links/ver.php') . '?' . http_build_query(['id' => $linkId, 'ok' => 'chamado']), true, 303);
exit;
