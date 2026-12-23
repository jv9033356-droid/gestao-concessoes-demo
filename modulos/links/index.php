<?php
/**
 * LINKS DE INTERNET — lista em cards, agrupada por empresa
 * -----------------------------------------------------------------------------
 * Indicadores, filtros (empresa, operadora, situacao) e um card por link.
 */

require_once __DIR__ . '/../../nucleo/iniciar.php';
require_once __DIR__ . '/funcoes.php';

$pageTitle = 'Links de internet';
$activeMenu = 'links';
$extraStyles = ['assets/css/modulos/links.css'];

$filtroEmpresa = (int) ($_GET['empresa_id'] ?? 0);
$filtroOperadora = trim((string) ($_GET['operadora'] ?? ''));
$filtroSituacao = array_key_exists((string) ($_GET['situacao'] ?? ''), LINKS_SITUACOES) ? (string) $_GET['situacao'] : '';

$empresas = $pdo->query('SELECT id, nome FROM empresas WHERE ativo = 1 ORDER BY nome')->fetchAll();

// Operadoras para os botoes de filtro: as da lista fixa + as que ja estao cadastradas.
$operadoras = array_keys(LINKS_OPERADORAS);
foreach ($pdo->query('SELECT DISTINCT operadora FROM links_internet ORDER BY operadora')->fetchAll(PDO::FETCH_COLUMN) as $op) {
    if (!in_array($op, $operadoras, true)) {
        $operadoras[] = $op;
    }
}

$where = [];
$params = [];
if ($filtroEmpresa > 0) {
    $where[] = 'l.empresa_id = ?';
    $params[] = $filtroEmpresa;
}
if ($filtroOperadora !== '') {
    $where[] = 'l.operadora = ?';
    $params[] = $filtroOperadora;
}
if ($filtroSituacao !== '') {
    $where[] = 'l.situacao = ?';
    $params[] = $filtroSituacao;
}

$stmt = $pdo->prepare("
    SELECT
        l.id, l.empresa_id, l.operadora, l.situacao, l.suporte_telefone, l.velocidade_mega, l.valor_mensal, l.inicio_contrato, l.carencia_meses,
        e.nome AS empresa, e.logo AS empresa_logo, COALESCE(l.endereco, u.nome) AS unidade,
        (SELECT COUNT(*) FROM links_chamados c
          WHERE c.link_id = l.id AND c.status NOT IN ('RESOLVIDO', 'CANCELADO')) AS chamados_abertos
    FROM links_internet l
    INNER JOIN empresas e ON e.id = l.empresa_id
    LEFT JOIN unidades u ON u.id = l.unidade_id
    " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
    ORDER BY e.nome, u.nome, l.operadora
");
$stmt->execute($params);

$grupos = [];
foreach ($stmt->fetchAll() as $link) {
    $grupos[(int) $link['empresa_id']]['empresa'] = $link['empresa'];
    $grupos[(int) $link['empresa_id']]['logo'] = $link['empresa_logo'];
    $grupos[(int) $link['empresa_id']]['links'][] = $link;
}

// Resumo por operadora (respeita o filtro de empresa): situacoes, total do mes e chamados abertos.
$stmt = $pdo->prepare("
    SELECT l.operadora, l.situacao, COUNT(*) AS qtd,
           COALESCE(SUM(CASE WHEN l.situacao = 'ATIVO' THEN l.valor_mensal END), 0) AS valor,
           SUM((SELECT COUNT(*) FROM links_chamados c
                 WHERE c.link_id = l.id AND c.status NOT IN ('RESOLVIDO', 'CANCELADO'))) AS chamados
    FROM links_internet l
    " . ($filtroEmpresa > 0 ? 'WHERE l.empresa_id = ?' : '') . "
    GROUP BY l.operadora, l.situacao
");
$stmt->execute($filtroEmpresa > 0 ? [$filtroEmpresa] : []);
$vazio = ['ATIVO' => 0, 'EM_INSTALACAO' => 0, 'SUSPENSO' => 0, 'CANCELADO' => 0, 'valor' => 0.0, 'chamados' => 0];
$resumo = array_fill_keys($operadoras, $vazio);
foreach ($stmt->fetchAll() as $linha) {
    $op = $linha['operadora'];
    $resumo[$op] ??= $vazio;
    $resumo[$op][$linha['situacao']] = (int) $linha['qtd'];
    $resumo[$op]['valor'] += (float) $linha['valor'];
    $resumo[$op]['chamados'] += (int) $linha['chamados'];
}

// Links ativos cuja carencia termina nos proximos dias (respeita empresa e operadora).
$filtrosCarencia = ["l.situacao = 'ATIVO'", 'l.inicio_contrato IS NOT NULL', 'l.carencia_meses > 0',
    'DATE_ADD(l.inicio_contrato, INTERVAL l.carencia_meses MONTH) > CURDATE()',
    'DATE_ADD(l.inicio_contrato, INTERVAL l.carencia_meses MONTH) <= DATE_ADD(CURDATE(), INTERVAL ' . LINKS_CARENCIA_AVISO_DIAS . ' DAY)'];
$paramsCarencia = [];
if ($filtroEmpresa > 0) { $filtrosCarencia[] = 'l.empresa_id = ?'; $paramsCarencia[] = $filtroEmpresa; }
if ($filtroOperadora !== '') { $filtrosCarencia[] = 'l.operadora = ?'; $paramsCarencia[] = $filtroOperadora; }
$stmt = $pdo->prepare('SELECT COUNT(*) FROM links_internet l WHERE ' . implode(' AND ', $filtrosCarencia));
$stmt->execute($paramsCarencia);
$carenciaVencendo = (int) $stmt->fetchColumn();

// Numeros do topo: da operadora escolhida, ou a soma de todas.
$topo = $vazio;
foreach ($resumo as $op => $r) {
    if ($filtroOperadora === '' || $filtroOperadora === $op) {
        foreach ($topo as $chave => $valor) {
            $topo[$chave] += $r[$chave];
        }
    }
}

$filtrando = $filtroEmpresa > 0 || $filtroOperadora !== '' || $filtroSituacao !== '';
$urlFiltro = static function (array $troca) use ($filtroEmpresa, $filtroOperadora, $filtroSituacao): string {
    $p = array_filter(array_merge(['empresa_id' => $filtroEmpresa ?: null, 'operadora' => $filtroOperadora ?: null, 'situacao' => $filtroSituacao ?: null], $troca));
    return url('modulos/links/index.php') . ($p ? '?' . http_build_query($p) : '');
};

require __DIR__ . '/../../nucleo/layout/cabecalho.php';

?>
<div class="app-shell">
    
    <main class="main-content links-page">
        <a class="back-link" href="<?= url('inicio.php') ?>">← Início</a>
        <section class="hero">
            <div>
                <span class="eyebrow">CONECTIVIDADE</span>
                <h1>Links de internet</h1>
                <p>Qual operadora atende cada empresa e endereço, e os chamados abertos.</p>
            </div>
            <a class="lk-btn lk-btn-primario" href="<?= url('modulos/links/form.php') ?>">＋ Novo link</a>
        </section>

        <section class="lk-ops">
            <?php foreach ($resumo as $op => $r): $selecionada = $filtroOperadora === $op; ?>
                <a class="lk-op <?= $selecionada ? 'is-ativo' : '' ?> <?= $filtroOperadora !== '' && !$selecionada ? 'is-apagado' : '' ?>"
                   href="<?= e($urlFiltro(['operadora' => $selecionada ? null : $op])) ?>"
                   title="<?= $selecionada ? 'Clique para ver todas' : 'Ver só ' . e($op) ?>">
                    <span class="lk-op-logo"><?= linksOperadoraMarca($op, 'lk-marca-g') ?></span>
                    <span class="lk-op-nome"><?= e($op) ?></span>
                    <strong class="lk-op-valor"><?= e(linksMoeda($r['valor'])) ?><small>/mês</small></strong>
                    <span class="lk-op-linha"><?= $r['ATIVO'] ?> ativo<?= $r['ATIVO'] === 1 ? '' : 's' ?></span>
                    <?php if ($r['chamados']): ?><span class="lk-selo alerta"><?= $r['chamados'] ?> chamado<?= $r['chamados'] > 1 ? 's' : '' ?> aberto<?= $r['chamados'] > 1 ? 's' : '' ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </section>

        <div class="lk-topo-titulo">
            <h2><?= $filtroOperadora !== '' ? linksOperadoraMarca($filtroOperadora) . ' ' . e($filtroOperadora) : 'Todas as operadoras' ?></h2>
            <?php if ($filtroOperadora !== ''): ?><a class="lk-btn" href="<?= e($urlFiltro(['operadora' => null])) ?>">Ver todas</a><?php endif; ?>
        </div>
        <section class="lk-kpis lk-kpis-6">
            <div class="lk-kpi"><small>Ativos</small><strong><?= $topo['ATIVO'] ?></strong></div>
            <div class="lk-kpi"><small>Em instalação</small><strong><?= $topo['EM_INSTALACAO'] ?></strong></div>
            <div class="lk-kpi"><small>Suspensos</small><strong><?= $topo['SUSPENSO'] ?></strong></div>
            <div class="lk-kpi"><small>Cancelados</small><strong><?= $topo['CANCELADO'] ?></strong></div>
            <div class="lk-kpi lk-kpi-destaque"><small>Total por mês</small><strong><?= e(linksMoeda($topo['valor'])) ?></strong></div>
            <div class="lk-kpi <?= $topo['chamados'] ? 'is-alerta' : '' ?>"><small>Chamados abertos</small><strong><?= $topo['chamados'] ?></strong></div>
            <div class="lk-kpi <?= $carenciaVencendo ? 'is-alerta' : '' ?>" title="Links ativos que saem da carência nos próximos <?= LINKS_CARENCIA_AVISO_DIAS ?> dias"><small>Carência vencendo</small><strong><?= $carenciaVencendo ?></strong></div>
        </section>

        <section class="lk-filtros">
            <form method="get" action="<?= url('modulos/links/index.php') ?>" style="display:flex;gap:10px;margin-left:auto">
                <?php if ($filtroOperadora !== ''): ?><input type="hidden" name="operadora" value="<?= e($filtroOperadora) ?>"><?php endif; ?>
                <select name="empresa_id" aria-label="Empresa" onchange="this.form.submit()">
                    <option value="">Todas as empresas</option>
                    <?php foreach ($empresas as $empresa): ?>
                        <option value="<?= (int) $empresa['id'] ?>" <?= $filtroEmpresa === (int) $empresa['id'] ? 'selected' : '' ?>><?= e($empresa['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="situacao" aria-label="Situação" onchange="this.form.submit()">
                    <option value="">Todas as situações</option>
                    <?php foreach (LINKS_SITUACOES as $codigo => $nome): ?>
                        <option value="<?= e($codigo) ?>" <?= $filtroSituacao === $codigo ? 'selected' : '' ?>><?= e($nome) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button class="lk-btn" type="submit">Filtrar</button></noscript>
            </form>
        </section>

        <?php if (!$grupos): ?>
            <div class="lk-vazio">
                <strong><?= $filtrando ? 'Nenhum link com esses filtros' : 'Nenhum link cadastrado ainda' ?></strong>
                <?= $filtrando ? '<a class="lk-btn" href="' . url('modulos/links/index.php') . '">Limpar filtros</a>' : 'Clique em “Novo link” para cadastrar o primeiro.' ?>
            </div>
        <?php endif; ?>

        <?php foreach ($grupos as $grupo): ?>
            <section class="lk-grupo">
                <h2 class="lk-grupo-titulo">
                    <?php if (!empty($grupo['logo'])): ?><img src="<?= e(logoUrl($grupo['logo'])) ?>" alt=""><?php endif; ?>
                    <?= e($grupo['empresa']) ?> <small><?= count($grupo['links']) ?> link(s)</small>
                </h2>
                <div class="lk-grade">
                    <?php foreach ($grupo['links'] as $link): $abertos = (int) $link['chamados_abertos']; ?>
                        <a class="lk-card <?= $abertos ? 'tem-chamado' : '' ?>" href="<?= url('modulos/links/ver.php') ?>?id=<?= (int) $link['id'] ?>">
                            <div class="lk-card-topo">
                                <?= linksOperadoraMarca($link['operadora'], 'g') ?>
                                <div>
                                    <strong><?= e($link['operadora']) ?></strong>
                                    <small><?= e(linksNome(LINKS_SITUACOES, $link['situacao'])) ?></small>
                                </div>
                                <span class="lk-ponto <?= e(linksPontoSituacao($link['situacao'])) ?>" title="<?= e(linksNome(LINKS_SITUACOES, $link['situacao'])) ?>"></span>
                            </div>
                            <div class="lk-card-endereco"><?= e($link['unidade'] ?: 'Endereço não informado') ?></div>
                            <?php if ($link['velocidade_mega'] || $link['valor_mensal'] !== null): ?>
                                <div class="lk-card-plano">
                                    <?php if ($link['velocidade_mega']): ?><span><?= e(linksVelocidade($link['velocidade_mega'])) ?></span><?php endif; ?>
                                    <?php if ($link['valor_mensal'] !== null): ?><span><?= e(linksMoeda($link['valor_mensal'])) ?>/mês</span><?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php $carencia = linksCarencia($link['inicio_contrato'], $link['carencia_meses']); ?>
                            <?php if ($carencia): ?>
                                <div class="lk-card-carencia"><span class="lk-selo <?= $carencia['classe'] ?>" title="<?= e($carencia['detalhe']) ?>"><?= e($carencia['texto']) ?></span></div>
                            <?php endif; ?>
                            <div class="lk-card-rodape">
                                <span><?= $link['suporte_telefone'] ? 'Suporte ' . e($link['suporte_telefone']) : '' ?></span>
                                <?php if ($abertos): ?>
                                    <span class="lk-selo alerta"><?= $abertos ?> chamado<?= $abertos > 1 ? 's' : '' ?> aberto<?= $abertos > 1 ? 's' : '' ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </main>
    <?php require __DIR__ . '/../../nucleo/layout/rodape.php'; ?>
</div>
<div class="sidebar-backdrop" data-sidebar-close></div>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
