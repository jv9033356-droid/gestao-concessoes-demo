<?php
/**
 * LINKS DE INTERNET — salva um link (novo ou edicao)
 * Recebe o POST de modulos/links/form.php.
 */

require_once __DIR__ . '/../../../nucleo/iniciar.php';
require_once __DIR__ . '/../funcoes.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    linksIr('index.php');
}
linksExigirCsrf();

$id = (int) ($_POST['id'] ?? 0);
$voltar = static function (string $erro) use ($id): void {
    linksIr('form.php', array_filter(['id' => $id ?: null, 'erro' => $erro]));
};

// Empresa (obrigatoria) e unidade (opcional) precisam existir.
$empresaId = (int) ($_POST['empresa_id'] ?? 0);
$stmt = $pdo->prepare('SELECT COUNT(*) FROM empresas WHERE id = ?');
$stmt->execute([$empresaId]);
if (!$empresaId || !(int) $stmt->fetchColumn()) {
    $voltar('Selecione a empresa.');
}

$unidadeId = (int) ($_POST['unidade_id'] ?? 0) ?: null;
if ($unidadeId) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM unidades WHERE id = ?');
    $stmt->execute([$unidadeId]);
    if (!(int) $stmt->fetchColumn()) {
        $voltar('Unidade não encontrada.');
    }
}

$operadora = linksTexto('operadora', 80);
if ($operadora === 'OUTRA') {
    $operadora = linksTexto('operadora_outra', 80);
}
if ($operadora === null) {
    $voltar('Informe a operadora.');
}

$dados = [
    'empresa_id' => $empresaId,
    'unidade_id' => $unidadeId,
    'endereco' => linksTexto('endereco', 200),
    'operadora' => $operadora,
    'situacao' => linksCodigo('situacao', LINKS_SITUACOES, 'ATIVO'),
    'velocidade_mega' => linksMega('velocidade_mega'),
    'valor_mensal' => linksReais('valor_mensal'),
    'inicio_contrato' => linksData('inicio_contrato'),
    'carencia_meses' => linksMega('carencia_meses') ?: null,
    'suporte_telefone' => linksTexto('suporte_telefone', 40),
    'observacoes' => linksTexto('observacoes', 5000),
];

try {
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM links_internet WHERE id = ?');
        $stmt->execute([$id]);
        if (!(int) $stmt->fetchColumn()) {
            linksIr('index.php');
        }
        $campos = implode(', ', array_map(static fn($c) => "$c = :$c", array_keys($dados)));
        $stmt = $pdo->prepare("UPDATE links_internet SET $campos WHERE id = :id");
        $stmt->execute($dados + ['id' => $id]);
    } else {
        $colunas = implode(', ', array_keys($dados));
        $marcadores = ':' . implode(', :', array_keys($dados));
        $stmt = $pdo->prepare("INSERT INTO links_internet ($colunas) VALUES ($marcadores)");
        $stmt->execute($dados);
        $id = (int) $pdo->lastInsertId();
    }
} catch (PDOException $erro) {
    error_log('Links - falha ao salvar link: ' . $erro->getMessage());
    $voltar('Erro ao gravar no banco. Confira se o script SQL do módulo foi executado.');
}

linksIr('ver.php', ['id' => $id, 'ok' => 'link']);
