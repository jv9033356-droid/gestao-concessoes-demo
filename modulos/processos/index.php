<?php
/**
 * LISTAGEM GERAL DE PROCESSOS
 * -----------------------------------------------------------------------------
 * Lista os processos armazenados no MariaDB. Filtros avançados e busca podem
 * ser adicionados em uma etapa seguinte.
 */
require_once __DIR__ . '/../../nucleo/iniciar.php';

$pageTitle = 'Processos';
$activeMenu = 'processos';

/**
 * LISTAGEM DE PROCESSOS - MARIADB
 * -----------------------------------------------------------------------------
 * Busca os processos diretamente no banco e mantém os mesmos nomes de campos
 * usados pela tabela abaixo.
 */

$sql = "
    SELECT
        p.codigo AS id,
        p.titulo,
        p.tipo,
        c.nome AS concessionaria,
        u.nome AS unidade,

        (
            SELECT pp.numero
            FROM processo_protocolos pp
            WHERE pp.processo_id = p.id
            ORDER BY id DESC
            LIMIT 1 
        ) AS protocolo_numero,

        p.status,
        p.data_abertura,
        p.prazo,
        p.criado_em

    FROM processos p

    INNER JOIN concessionarias c
        ON c.id = p.concessionaria_id

    INNER JOIN unidades u
        ON u.id = p.unidade_id

    ORDER BY p.criado_em DESC
";

$processos = $pdo->query($sql)->fetchAll();

require __DIR__ . '/../../nucleo/layout/cabecalho.php';
require __DIR__ . '/../../nucleo/layout/menu.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../../nucleo/layout/topo.php'; ?>
    <main class="main-content processos-page">
        <section class="hero">
            <div><span class="eyebrow">OPERAÇÃO</span><h1>Processos</h1><p>Lista geral dos processos cadastrados no ambiente de teste.</p></div>
            <a class="btn btn-primary" href="<?= url('modulos/processos/novo.php') ?>"><span class="btn-icon">＋</span>Novo processo</a>
        </section>

        <article class="panel">
            <div class="panel-header"><div><span class="panel-kicker">TODOS OS REGISTROS</span><h2><?= count($processos) ?> processo(s)</h2></div></div>
            <div class="table-wrap">
                <table class="data-table data-table-roomy">
                    <thead><tr><th>ID</th><th>Título</th><th>Concessionária</th><th>Unidade</th><th>Protocolo</th><th>Status</th><th>Abertura</th><th>Prazo</th><th></th></tr></thead>
                    <tbody>
                    <?php if (!$processos): ?>
                        <tr class="empty-row"><td colspan="9">Ainda não existem processos. Clique em “Novo processo” para cadastrar o primeiro.</td></tr>
                    <?php else: ?>
                        <?php foreach ($processos as $processo): ?>
                            <tr>
                                <td><strong><?= e($processo['id']) ?></strong></td>
                                <td><?= e($processo['titulo']) ?><small class="table-subtitle"><?= e($processo['tipo']) ?></small></td>
                                <td><?= e($processo['concessionaria']) ?></td>
                                <td><?= e($processo['unidade']) ?></td>
                                <td><?= e($processo['protocolo_numero'] ?: '—') ?></td>
                                <td><span class="status-pill <?= e(classeStatus($processo['status'])) ?>"><?= e(nomeStatus($processo['status'])) ?></span></td>
                                <td><?= e(dataBr($processo['data_abertura'])) ?></td>
                                <td><?= e(dataBr($processo['prazo'] ?? '')) ?></td>
                                <td><a class="table-action" href="<?= url('modulos/processos/ver.php') ?>?id=<?= urlencode($processo['id']) ?>">Abrir →</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>
    </main>
    <?php require __DIR__ . '/../../nucleo/layout/rodape.php'; ?>
</div>
<div class="sidebar-backdrop" data-sidebar-close></div>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
