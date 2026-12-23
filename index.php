<?php
/**
 * DASHBOARD PRINCIPAL
 * -----------------------------------------------------------------------------
 * Lê processos e movimentações diretamente do MariaDB para alimentar os
 * cards, vencimentos, histórico e listas automaticamente.
 */
require_once __DIR__ . '/nucleo/iniciar.php';

$pageTitle = 'Dashboard de Gestão de Concessionárias';
$activeMenu = 'dashboard';

/* ==========================================================================
   INDICADORES DE INSTALAÇÕES E FORNECIMENTOS
   --------------------------------------------------------------------------
   Alimenta os novos cards do dashboard diretamente pelo MariaDB.
   ========================================================================== */

// Total de empresas ativas
$totalEmpresasInstalacoes = (int) $pdo->query("
    SELECT COUNT(*)
    FROM empresas
    WHERE ativo = 1
")->fetchColumn();

// Total de unidades ativas
$totalUnidadesInstalacoes = (int) $pdo->query("
    SELECT COUNT(*)
    FROM unidades
    WHERE ativo = 1
")->fetchColumn();

// Total de instalações e fornecimentos cadastrados
$totalInstalacoes = (int) $pdo->query("
    SELECT COUNT(*)
    FROM instalacoes
")->fetchColumn();

// Total de processos cadastrados
$totalProcessosInstalacoes = (int) $pdo->query("
    SELECT COUNT(*)
    FROM processos
")->fetchColumn();

/* ==========================================================================
   INSTALAÇÕES POR UNIDADE
   ========================================================================== */

$sqlInstalacoesDashboard = "
    SELECT
        i.id,
        i.empresa_id,
        i.unidade_id,
        i.concessionaria,
        i.numero_instalacao,
        i.identificacao,
        i.endereco,
        i.ativo,

        e.nome AS empresa_nome,
        e.logo AS empresa_logo,
        u.nome AS unidade_nome,

        COUNT(p.id) AS total_processos

    FROM instalacoes i

    INNER JOIN empresas e
        ON e.id = i.empresa_id

    INNER JOIN unidades u
        ON u.id = i.unidade_id

    LEFT JOIN processos p
        ON p.instalacao_id = i.id

    GROUP BY
        i.id,
        i.empresa_id,
        i.unidade_id,
        i.concessionaria,
        i.numero_instalacao,
        i.identificacao,
        i.endereco,
        i.ativo,
        e.nome,
        u.nome

    ORDER BY
        e.nome,
        u.nome,
        i.identificacao,
        i.numero_instalacao
";

$instalacoesDashboard = $pdo
    ->query($sqlInstalacoesDashboard)
    ->fetchAll(PDO::FETCH_ASSOC);


/* ==========================================================================
   AGRUPAMENTO POR EMPRESA E UNIDADE
   ========================================================================== */

$instalacoesPorUnidade = [];

foreach ($instalacoesDashboard as $instalacao) {

    $empresaId = (int) $instalacao['empresa_id'];
    $unidadeId = (int) $instalacao['unidade_id'];

    if (!isset($instalacoesPorUnidade[$empresaId])) {

       $instalacoesPorUnidade[$empresaId] = [
            'empresa' => $instalacao['empresa_nome'],
            'logo' => $instalacao['empresa_logo'] ?? '',
            'unidades' => []
        ];
    }

    if (!isset($instalacoesPorUnidade[$empresaId]['unidades'][$unidadeId])) {

        $instalacoesPorUnidade[$empresaId]['unidades'][$unidadeId] = [
            'nome' => $instalacao['unidade_nome'],
            'instalacoes' => [],
            'total_processos' => 0
        ];
    }

    $instalacoesPorUnidade[$empresaId]['unidades'][$unidadeId]['instalacoes'][] = $instalacao;

    $instalacoesPorUnidade[$empresaId]['unidades'][$unidadeId]['total_processos'] +=
        (int) $instalacao['total_processos'];
}


/* ==========================================================================
   PROCESSOS VINCULADOS ÀS INSTALAÇÕES
   ========================================================================== */

$sqlProcessosInstalacoes = "
    SELECT
        p.id,
        p.codigo,
        p.titulo,
        p.status,
        p.data_abertura,
        p.prazo,

        e.nome AS empresa_nome,
        u.nome AS unidade_nome,

        i.id AS instalacao_id,
        i.identificacao,
        i.numero_instalacao,
        i.concessionaria

    FROM processos p

    INNER JOIN instalacoes i
        ON i.id = p.instalacao_id

    INNER JOIN empresas e
        ON e.id = p.empresa_id

    INNER JOIN unidades u
        ON u.id = p.unidade_id

    ORDER BY p.criado_em DESC
";

$processosPorInstalacao = $pdo
    ->query($sqlProcessosInstalacoes)
    ->fetchAll(PDO::FETCH_ASSOC);

/* ==========================================================================
   INSTALAÇÕES POR UNIDADE
   ========================================================================== */

$sqlInstalacoesDashboard = "
    SELECT
        i.id,
        i.empresa_id,
        i.unidade_id,
        i.concessionaria,
        i.numero_instalacao,
        i.identificacao,
        i.endereco,
        i.ativo,

        e.nome AS empresa_nome,
        e.logo AS empresa_logo,
        u.nome AS unidade_nome,

        COUNT(p.id) AS total_processos

    FROM instalacoes i

    INNER JOIN empresas e
        ON e.id = i.empresa_id

    INNER JOIN unidades u
        ON u.id = i.unidade_id

    LEFT JOIN processos p
        ON p.instalacao_id = i.id

    GROUP BY
        i.id,
        i.empresa_id,
        i.unidade_id,
        i.concessionaria,
        i.numero_instalacao,
        i.identificacao,
        i.endereco,
        i.ativo,
        e.nome,
        u.nome

    ORDER BY
        e.nome,
        u.nome,
        i.identificacao,
        i.numero_instalacao
";

$instalacoesDashboard = $pdo
    ->query($sqlInstalacoesDashboard)
    ->fetchAll(PDO::FETCH_ASSOC);


/* ==========================================================================
   AGRUPAMENTO POR EMPRESA E UNIDADE
   ========================================================================== */

$instalacoesPorUnidade = [];

foreach ($instalacoesDashboard as $instalacao) {

    $empresaId = (int) $instalacao['empresa_id'];
    $unidadeId = (int) $instalacao['unidade_id'];

    if (!isset($instalacoesPorUnidade[$empresaId])) {

       $instalacoesPorUnidade[$empresaId] = [
            'empresa' => $instalacao['empresa_nome'],
            'logo' => $instalacao['empresa_logo'] ?? '',
            'unidades' => []
        ];
    }

    if (!isset($instalacoesPorUnidade[$empresaId]['unidades'][$unidadeId])) {

        $instalacoesPorUnidade[$empresaId]['unidades'][$unidadeId] = [
            'nome' => $instalacao['unidade_nome'],
            'instalacoes' => [],
            'total_processos' => 0
        ];
    }

    $instalacoesPorUnidade[$empresaId]['unidades'][$unidadeId]['instalacoes'][] = $instalacao;

    $instalacoesPorUnidade[$empresaId]['unidades'][$unidadeId]['total_processos'] +=
        (int) $instalacao['total_processos'];
}


/* ==========================================================================
   PROCESSOS VINCULADOS ÀS INSTALAÇÕES
   ========================================================================== */

$sqlProcessosInstalacoes = "
    SELECT
        p.id,
        p.codigo,
        p.titulo,
        p.status,
        p.data_abertura,
        p.prazo,

        e.nome AS empresa_nome,
        u.nome AS unidade_nome,

        i.id AS instalacao_id,
        i.identificacao,
        i.numero_instalacao,
        i.concessionaria

    FROM processos p

    INNER JOIN instalacoes i
        ON i.id = p.instalacao_id

    INNER JOIN empresas e
        ON e.id = p.empresa_id

    INNER JOIN unidades u
        ON u.id = p.unidade_id

    ORDER BY p.criado_em DESC
";

$processosPorInstalacao = $pdo
    ->query($sqlProcessosInstalacoes)
    ->fetchAll(PDO::FETCH_ASSOC);

/* ==========================================================================
   DADOS DO DASHBOARD - MARIADB
   --------------------------------------------------------------------------
   O dashboard consulta processos e movimentações diretamente no MariaDB.
   ========================================================================== */


/* --------------------------------------------------------------------------
   PROCESSOS
   -------------------------------------------------------------------------- */

$sqlProcessos = "
    SELECT
        p.id AS banco_id,
        p.codigo AS id,

        p.empresa_id,
        e.nome AS empresa,
        e.logo AS empresa_logo,

        c.nome AS concessionaria,
        u.nome AS unidade,

        p.titulo,
        p.tipo,
        p.data_abertura,
        p.prazo,
        p.status,
        p.responsavel,
        p.motivo,
        p.observacoes,
        p.criado_em,
        p.atualizado_em

    FROM processos p

    INNER JOIN empresas e
        ON e.id = p.empresa_id

    INNER JOIN concessionarias c
        ON c.id = p.concessionaria_id

    INNER JOIN unidades u
        ON u.id = p.unidade_id

    ORDER BY p.criado_em DESC
";

$processos = $pdo->query($sqlProcessos)->fetchAll();


/* --------------------------------------------------------------------------
   MOVIMENTAÇÕES / HISTÓRICO
   --------------------------------------------------------------------------
   O banco guarda o ID numérico do processo.
   Para a interface continuamos utilizando PROC-000001, PROC-000002 etc.
   -------------------------------------------------------------------------- */
$sqlMovimentacoes = "
    SELECT
        m.id,
        p.codigo AS processo_id,
        c.nome AS concessionaria,
        m.tipo,
        m.descricao,
        m.usuario,
        m.status_anterior,
        m.status_novo,
        m.criado_em
    FROM processo_movimentacoes m
    INNER JOIN processos p
        ON p.id = m.processo_id
    INNER JOIN concessionarias c
        ON c.id = p.concessionaria_id
    ORDER BY m.criado_em DESC
";

$movimentacoes = $pdo->query($sqlMovimentacoes)->fetchAll();

$contadores = [
    'abertos' => 0,
    'concluidos' => 0,
    'parados' => 0,
    'pendentes' => 0,
    'energia' => 0,
    'saneamento' => 0,
];


/* --------------------------------------------------------------------------
   CONTADORES POR EMPRESA
   -------------------------------------------------------------------------- */

$contadoresEmpresas = [];

/*
 * Carrega todas as empresas ativas.
 * Empresas sem processos também aparecem nos cards com valor zero.
 */
$sqlEmpresas = "
    SELECT
        id,
        nome,
        logo
    FROM empresas
    WHERE ativo = 1
    ORDER BY id
";

$empresasAtivas = $pdo->query($sqlEmpresas)->fetchAll();

foreach ($empresasAtivas as $empresa) {

    $empresaId = (int) $empresa['id'];

    $contadoresEmpresas[$empresaId] = [
        'nome' => $empresa['nome'],
        'logo' => $empresa['logo'] ?? '',
        'total' => 0,
        'abertos' => 0,
        'concluidos' => 0,
        'parados' => 0,
        'pendentes' => 0,
    ];
}

/*
 * Soma os processos de cada empresa.
 */
foreach ($processos as $processo) {

    $empresaId = (int) $processo['empresa_id'];

    if (!isset($contadoresEmpresas[$empresaId])) {
        continue;
    }

    $contadoresEmpresas[$empresaId]['total']++;

    $status = $processo['status'] ?? 'ABERTO';

    if ($status === 'CONCLUIDO') {

        $contadoresEmpresas[$empresaId]['concluidos']++;

    } elseif ($status === 'PARADO') {

        $contadoresEmpresas[$empresaId]['parados']++;

    } elseif ($status === 'PENDENTE') {

        $contadoresEmpresas[$empresaId]['pendentes']++;

    } else {

        /*
         * ABERTO
         * EM_ANDAMENTO
         * AGUARDANDO_CONCESSIONARIA
         *
         * continuam pertencendo ao grupo operacional "Abertos".
         */
        $contadoresEmpresas[$empresaId]['abertos']++;
    }
}

foreach ($processos as $processo) {
    $status = $processo['status'] ?? 'ABERTO';
    $concessionaria = strtoupper((string) ($processo['concessionaria'] ?? ''));

    if ($status === 'CONCLUIDO') {
        $contadores['concluidos']++;
    } elseif ($status === 'PARADO') {
        $contadores['parados']++;
    } elseif ($status === 'PENDENTE') {
        $contadores['pendentes']++;
    } else {
        $contadores['abertos']++;
    }

    if ($concessionaria === 'ENERGIA') $contadores['energia']++;
    if ($concessionaria === 'SANEAMENTO') $contadores['saneamento']++;
}

/* --------------------------------------------------------------------------
   AGENDA - PRAZOS + RETORNOS / COMPROMISSOS
   -------------------------------------------------------------------------- */

$proximosVencimentos = [];


/* 1. PRAZOS GERAIS DOS PROCESSOS */
foreach ($processos as $processo) {

    if (
        !empty($processo['prazo']) &&
        ($processo['status'] ?? '') !== 'CONCLUIDO'
    ) {

        $proximosVencimentos[] = [
            'id' => $processo['id'],
            'titulo' => $processo['titulo'],
            'unidade' => $processo['unidade'],
            'concessionaria' => $processo['concessionaria'],
            'data_agenda' => $processo['prazo'],
            'tipo_agenda' => 'PRAZO'
        ];
    }
}


/* 2. RETORNOS / COMPROMISSOS REGISTRADOS NAS MOVIMENTAÇÕES */
$stmtAgenda = $pdo->query("
    SELECT
        p.codigo AS id,
        p.titulo,
        u.nome AS unidade,
        c.nome AS concessionaria,
        m.data_retorno AS data_agenda
    FROM processo_movimentacoes m

    INNER JOIN processos p
        ON p.id = m.processo_id

    INNER JOIN concessionarias c
        ON c.id = p.concessionaria_id

    INNER JOIN unidades u
        ON u.id = p.unidade_id

    WHERE m.data_retorno IS NOT NULL
      AND p.status <> 'CONCLUIDO'

    ORDER BY m.data_retorno ASC
");

$retornosAgenda = $stmtAgenda->fetchAll();

foreach ($retornosAgenda as $retorno) {

    $proximosVencimentos[] = [
        'id' => $retorno['id'],
        'titulo' => $retorno['titulo'],
        'unidade' => $retorno['unidade'],
        'concessionaria' => $retorno['concessionaria'],
        'data_agenda' => $retorno['data_agenda'],
        'tipo_agenda' => 'RETORNO'
    ];
}


/* COMPROMISSOS MANUAIS DO CALENDÁRIO */
$stmtCompromissos = $pdo->query("
    SELECT id, data_compromisso, descricao
    FROM agenda_compromissos
    ORDER BY data_compromisso ASC
");

$compromissosManuais = $stmtCompromissos->fetchAll(PDO::FETCH_ASSOC);

foreach ($compromissosManuais as $compromisso) {
    $proximosVencimentos[] = [
        'id' => $compromisso['id'],
        'titulo' => $compromisso['descricao'],
        'unidade' => '',
        'concessionaria' => '',
        'data_agenda' => $compromisso['data_compromisso'],
        'tipo_agenda' => 'MANUAL'
    ];
}



/* 3. ORDENA TUDO PELA DATA */
usort(
    $proximosVencimentos,
    fn($a, $b) =>
        strcmp(
            (string) $a['data_agenda'],
            (string) $b['data_agenda']
        )
);

/* 4. GUARDA A AGENDA COMPLETA */
$agendaCalendario = $proximosVencimentos;

/* 5. EXIBE OS 4 MAIS PRÓXIMOS (caso ainda precise em outro ponto) */
$proximosVencimentos = array_slice(
    $proximosVencimentos,
    0,
    4
);


/* --------------------------------------------------------------------------
   CALENDÁRIO INTERATIVO
   -------------------------------------------------------------------------- */

/*
 * Envia a agenda completa para o JavaScript.
 * O JS cuidará da troca de mês, seleção de dia
 * e exibição dos compromissos.
 */
$agendaCalendarioJson = json_encode(
    array_values($agendaCalendario),
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES |
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT
);

$dataInicialCalendario = date('Y-m-d');

$ultimasMovimentacoes = array_slice($movimentacoes, 0, 5);
// Mostra na tabela apenas processos que ainda estão em fluxo operacional.
$statusEmAndamento = [
    'ABERTO',
    'EM_ANDAMENTO',
    'AGUARDANDO_CONCESSIONARIA',
    'PENDENTE'
];

$processosTabela = array_slice(
    array_values(
        array_filter(
            $processos,
            fn($p) => in_array(($p['status'] ?? ''), $statusEmAndamento, true)
        )
    ),
    0,
    6
);

require __DIR__ . '/nucleo/layout/cabecalho.php';
require __DIR__ . '/nucleo/layout/menu.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/nucleo/layout/topo.php'; ?>

    <main class="main-content dashboard-main">
        <?php if (!empty($_GET['salvo'])): ?>
            <div class="alert alert-success">
                <strong>Processo salvo com sucesso.</strong>
                <span><?= e($_GET['salvo']) ?> já está aparecendo no painel.</span>
            </div>
        <?php endif; ?>

        <section class="hero">
            <div>
                <span class="eyebrow">GESTÃO OPERACIONAL</span>
                <h1>Dashboard de Gestão de Concessionárias</h1>
                <p>Acompanhamento de processos, prazos e demandas de energia e saneamento em um só lugar.</p>
            </div>

            <a class="btn btn-primary" href="<?= url('modulos/processos/novo.php') ?>">
                <span class="btn-icon">＋</span>
                Novo processo
            </a>
        </section>

        <section class="concessionarias-banner">
            <div class="banner-companies">
                <div class="banner-company">
                    <img src="<?= url('assets/img/dashboard/energia-logo.svg') ?>" alt="ENERGIA">
                </div>

                <span class="banner-divider"></span>

                <div class="banner-company">
                    <img src="<?= url('assets/img/dashboard/saneamento-logo.svg') ?>" alt="SANEAMENTO">
                </div>
            </div>

            <div class="banner-message">
                <span>Energia e saneamento</span>
                <strong>para cidades mais humanas.</strong>
            </div>
        </section>


        <section class="metrics-grid" aria-label="Indicadores principais">

            <!-- ABERTOS -->
            <article class="metric-card metric-card-company">
                <div class="metric-icon metric-icon-blue">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z"/>
                    </svg>
                </div>

                <div class="metric-card-content">
                    <div class="metric-card-top">
                        <div>
                            <span class="metric-label">Abertos</span>
                            <strong class="metric-value"><?= $contadores['abertos'] ?></strong>
                            <small>Em tratamento</small>
                        </div>
                    </div>

                    <div class="metric-company-list">
                        <?php foreach ($contadoresEmpresas as $empresa): ?>
                            <div class="metric-company-item">

                                <div class="metric-company-info">
                                    <?php if (!empty($empresa['logo'])): ?>
                                        <img
                                            src="<?= e(logoUrl($empresa['logo'])) ?>"
                                            alt="<?= e($empresa['nome']) ?>"
                                            class="metric-company-logo"
                                        >
                                    <?php endif; ?>

                                    <span><?= e($empresa['nome']) ?></span>
                                </div>

                                <strong><?= (int) $empresa['abertos'] ?></strong>

                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </article>


            <!-- PENDENTES -->
            <article class="metric-card metric-card-company">
                <div class="metric-icon metric-icon-red">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="8"/>
                        <path d="M12 8v5"/>
                        <path d="M12 16h.01"/>
                    </svg>
                </div>

                <div class="metric-card-content">
                    <div class="metric-card-top">
                        <div>
                            <span class="metric-label">Pendentes</span>
                            <strong class="metric-value"><?= $contadores['pendentes'] ?></strong>
                            <small>Precisam de ação</small>
                        </div>
                    </div>

                    <div class="metric-company-list">
                        <?php foreach ($contadoresEmpresas as $empresa): ?>
                            <div class="metric-company-item">

                                <div class="metric-company-info">
                                    <?php if (!empty($empresa['logo'])): ?>
                                        <img
                                            src="<?= e(logoUrl($empresa['logo'])) ?>"
                                            alt="<?= e($empresa['nome']) ?>"
                                            class="metric-company-logo"
                                        >
                                    <?php endif; ?>

                                    <span><?= e($empresa['nome']) ?></span>
                                </div>

                                <strong><?= (int) $empresa['pendentes'] ?></strong>

                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </article>


            <!-- PARADOS -->
            <article class="metric-card metric-card-company">
                <div class="metric-icon metric-icon-orange">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <rect x="6" y="5" width="4" height="14" rx="1"/>
                        <rect x="14" y="5" width="4" height="14" rx="1"/>
                    </svg>
                </div>

                <div class="metric-card-content">
                    <div class="metric-card-top">
                        <div>
                            <span class="metric-label">Parados</span>
                            <strong class="metric-value"><?= $contadores['parados'] ?></strong>
                            <small>Sem andamento</small>
                        </div>
                    </div>

                    <div class="metric-company-list">
                        <?php foreach ($contadoresEmpresas as $empresa): ?>
                           <div class="metric-company-item">

                                <div class="metric-company-info">
                                    <?php if (!empty($empresa['logo'])): ?>
                                        <img
                                            src="<?= e(logoUrl($empresa['logo'])) ?>"
                                            alt="<?= e($empresa['nome']) ?>"
                                            class="metric-company-logo"
                                        >
                                    <?php endif; ?>

                                    <span><?= e($empresa['nome']) ?></span>
                                </div>

                                <strong><?= (int) $empresa['parados'] ?></strong>

                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </article>


            <!-- CONCLUÍDOS -->
            <article class="metric-card metric-card-company">
                <div class="metric-icon metric-icon-green">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m5 12 4 4L19 6"/>
                    </svg>
                </div>

                <div class="metric-card-content">
                    <div class="metric-card-top">
                        <div>
                            <span class="metric-label">Concluídos</span>
                            <strong class="metric-value"><?= $contadores['concluidos'] ?></strong>
                            <small>Finalizados</small>
                        </div>
                    </div>

                    <div class="metric-company-list">
                        <?php foreach ($contadoresEmpresas as $empresa): ?>
                           <div class="metric-company-item">

                                <div class="metric-company-info">
                                    <?php if (!empty($empresa['logo'])): ?>
                                        <img
                                            src="<?= e(logoUrl($empresa['logo'])) ?>"
                                            alt="<?= e($empresa['nome']) ?>"
                                            class="metric-company-logo"
                                        >
                                    <?php endif; ?>

                                    <span><?= e($empresa['nome']) ?></span>
                                </div>

                                <strong><?= (int) $empresa['concluidos'] ?></strong>

                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </article>

        </section>

                <!-- ==========================================================
                INSTALAÇÕES E FORNECIMENTOS - INDICADORES
                ========================================================== -->

        <section class="instalacoes-dashboard" style="margin-top: 12px; padding-top: 0;">

            <div class="metrics-grid">

                <!-- EMPRESAS -->
                <article class="metric-card">
                    <div class="metric-icon metric-icon-blue">
                        <span>▣</span>
                    </div>

                    <div class="metric-card-content">
                        <span class="metric-label">
                            Empresas
                        </span>

                        <strong class="metric-value">
                            <?= $totalEmpresasInstalacoes ?>
                        </strong>

                        <small>Empresas ativas</small>
                    </div>
                </article>

                <!-- UNIDADES -->
                <article class="metric-card">
                    <div class="metric-icon metric-icon-green">
                        <span>⌂</span>
                    </div>

                    <div class="metric-card-content">
                        <span class="metric-label">
                            Unidades
                        </span>

                        <strong class="metric-value">
                            <?= $totalUnidadesInstalacoes ?>
                        </strong>

                        <small>Unidades ativas</small>
                    </div>
                </article>

                <!-- INSTALAÇÕES -->
                <article class="metric-card">
                    <div class="metric-icon metric-icon-orange">
                        <span>⚡</span>
                    </div>

                    <div class="metric-card-content">
                        <span class="metric-label">
                            Instalações
                        </span>

                        <strong class="metric-value">
                            <?= $totalInstalacoes ?>
                        </strong>

                        <small>Energia e saneamento</small>
                    </div>
                </article>

                <!-- PROCESSOS -->
                <article class="metric-card">
                    <div class="metric-icon metric-icon-red">
                        <span>▤</span>
                    </div>

                    <div class="metric-card-content">
                        <span class="metric-label">
                            Processos
                        </span>

                        <strong class="metric-value">
                            <?= $totalProcessosInstalacoes ?>
                        </strong>

                        <small>Total cadastrado</small>
                    </div>
                </article>

            </div>

        </section>

        <!-- ==========================================================
        PAINÉIS - INSTALAÇÕES POR UNIDADE / PROCESSOS POR INSTALAÇÃO
        ========================================================== -->

    <section class="dashboard-grid instalacoes-paineis">

        <!-- PAINEL ESQUERDO -->
        <article class="panel panel-large">

            <div class="panel-header">
                <div>
                    <span class="panel-kicker">INSTALAÇÕES</span>
                    <h2>Instalações por Unidade</h2>
                    <p>
                        Instalações e fornecimentos organizados
                        por empresa e unidade.
                    </p>
                </div>
                <div class="instalacoes-filtro">
                    <select id="filtroEmpresaInstalacoes"
                            aria-label="Filtrar instalações por empresa">

                        <option value="">Todas as empresas</option>

                        <?php foreach ($empresasAtivas as $empresa): ?>
                            <option value="<?= (int) $empresa['id'] ?>">
                                <?= e($empresa['nome']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>
            </div>

            <?php if (empty($instalacoesPorUnidade)): ?>

                <div class="empty-state compact">
                    <strong>Nenhuma instalação cadastrada</strong>
                    <p>
                        As instalações aparecerão aqui automaticamente
                        após o primeiro cadastro.
                    </p>
                    <a href="<?= url('modulos/instalacoes/gerenciar.php') ?>"
                    class="btn btn-primary">
                        Cadastrar instalação
                    </a>
                </div>

            <?php else: ?>

                <div class="instalacoes-agrupadas">

                    <?php foreach ($instalacoesPorUnidade as $empresaId => $grupo): ?>

                        <details
                            class="instalacao-grupo"
                            data-empresa-id="<?= (int) $empresaId ?>"
                        >

                            <summary class="instalacao-grupo-titulo">
                                <span>
                                    <span class="instalacao-empresa-identidade">

                                        <?php if (!empty($grupo['logo'])): ?>
                                            <img
                                                src="<?= e(logoUrl($grupo['logo'])) ?>"
                                                alt="<?= e($grupo['empresa']) ?>"
                                                class="instalacao-empresa-logo"
                                            >
                                        <?php endif; ?>

                                        <strong><?= e($grupo['empresa']) ?></strong>

                                    </span>
                                </span>

                                <span>
                                    <?= count($grupo['unidades']) ?>
                                    unidade(s)
                                </span>
                            </summary>

                            <?php foreach ($grupo['unidades'] as $unidade): ?>

                                <div class="instalacao-unidade">

                                    <h3>
                                        <?= e($unidade['nome']) ?>
                                    </h3>

                                    <p>
                                        <?= count($unidade['instalacoes']) ?>
                                        instalação(ões) •
                                        <?= (int) $unidade['total_processos'] ?>
                                        processo(s)
                                    </p>

                                    <?php foreach ($unidade['instalacoes'] as $instalacao): ?>

                                        <div class="instalacao-item">

                                            <div>
                                                <strong>
                                                    <?= e(
                                                        $instalacao['identificacao']
                                                        ?: $instalacao['numero_instalacao']
                                                    ) ?>
                                                </strong>

                                                <small>
                                                    Número:
                                                    <?= e($instalacao['numero_instalacao']) ?>
                                                </small>
                                            </div>

                                            <div>
                                                <span>
                                                    <?= e($instalacao['concessionaria']) ?>
                                                </span>
                                            </div>

                                            <div>
                                                <span class="status-pill <?= (int) $instalacao['ativo'] === 1 ? 'status-concluido' : 'status-pendente' ?>">
                                                    <?= (int) $instalacao['ativo'] === 1
                                                        ? 'Ativa'
                                                        : 'Inativa' ?>
                                                </span>
                                            </div>

                                            <div>
                                                <strong>
                                                    <?= (int) $instalacao['total_processos'] ?>
                                                </strong>
                                                <small>processo(s)</small>
                                            </div>

                                            <a
                                                class="text-button"
                                                href="<?= url('modulos/instalacoes/gerenciar.php') ?>?editar=<?= (int) $instalacao['id'] ?>"
                                            >
                                                Gerenciar
                                            </a>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            <?php endforeach; ?>

                        </details>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </article>


        <!-- PAINEL DIREITO -->
        <article class="panel">

       

            <div class="panel-header">
                <div>
                    <span class="panel-kicker">PROCESSOS</span>
                    <h2>Processos por Instalação</h2>
                    <p>
                        Consulte os processos associados
                        às instalações e fornecimentos.
                    </p>
                </div>

                <a class="text-button" href="<?= url('modulos/processos/index.php') ?>">
                    Ver todos
                </a>
            </div>


            <!-- FILTROS DOS PROCESSOS -->
            <div class="filtros-processos-instalacoes">

                <input
                    type="search"
                    id="buscarProcessoInstalacao"
                    placeholder="Buscar processo, unidade ou instalação..."
                    autocomplete="off"
                >

                <select id="filtroEmpresaProcessos">
                    <option value="">Todas as empresas</option>

                    <?php foreach ($empresasAtivas as $empresa): ?>
                        <option value="<?= (int) $empresa['id'] ?>">
                            <?= e($empresa['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

            </div>

            <div class="table-wrap">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Processo</th>
                            <th>Empresa / Unidade</th>
                            <th>Instalação</th>
                            <th>Status</th>
                            <th>Abrir</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($processosPorInstalacao)): ?>

                            <tr class="empty-row">
                                <td colspan="5">
                                    Nenhum processo vinculado a uma instalação.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($processosPorInstalacao as $processo): ?>

                                <tr
                                    class="linha-processo-instalacao"
                                    data-empresa-nome="<?= e($processo['empresa_nome']) ?>"
                                    data-busca="<?= e(
                                        implode(' ', [
                                            $processo['codigo'],
                                            $processo['titulo'],
                                            $processo['empresa_nome'],
                                            $processo['unidade_nome'],
                                            $processo['identificacao'] ?? '',
                                            $processo['numero_instalacao'] ?? ''
                                        ])
                                    ) ?>"
                                >

                                    <td>
                                        <a class="table-link"
                                        href="<?= url('modulos/processos/ver.php') ?>?id=<?= urlencode($processo['codigo']) ?>">
                                            <?= e($processo['codigo']) ?>
                                        </a>
                                    </td>

                                   <td>
                                        <div class="instalacao-empresa-identidade">

                                            <?php if (!empty($processo['empresa_logo'])): ?>
                                                <img
                                                    src="<?= e(logoUrl($processo['empresa_logo'])) ?>"
                                                    alt="<?= e($processo['empresa_nome']) ?>"
                                                    class="instalacao-empresa-logo"
                                                >
                                            <?php endif; ?>

                                            <span><?= e($processo['empresa_nome']) ?></span>

                                        </div>

                                        <small class="table-subtitle">
                                            <?= e($processo['unidade_nome']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= e(
                                            $processo['identificacao']
                                            ?: $processo['numero_instalacao']
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="status-pill <?= e(classeStatus($processo['status'])) ?>">
                                            <?= e(nomeStatus($processo['status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a class="text-button"
                                        href="<?= url('modulos/processos/ver.php') ?>?id=<?= urlencode($processo['codigo']) ?>">
                                            Abrir
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </article>

    </section>

        <section class="dashboard-grid">
            <article class="panel panel-large andamento-panel">
               <div class="panel-header">
                   <div>
                       <span class="panel-kicker">VISÃO GERAL</span>
                       <h2>Andamento dos processos</h2>
                   </div>

                   <span class="text-button">Situação atual</span>
               </div>

               <?php
               $graficoStatus = [
                   [
                       'nome' => 'Abertos',
                       'valor' => $contadores['abertos'],
                       'classe' => 'chart-blue'
                   ],
                   [
                       'nome' => 'Concluídos',
                       'valor' => $contadores['concluidos'],
                       'classe' => 'chart-green'
                   ],
                   [
                       'nome' => 'Parados',
                       'valor' => $contadores['parados'],
                       'classe' => 'chart-orange'
                   ],
                   [
                       'nome' => 'Pendentes',
                       'valor' => $contadores['pendentes'],
                       'classe' => 'chart-red'
                   ],
               ];

               $maiorValor = max(
                   1,
                   $contadores['abertos'],
                   $contadores['concluidos'],
                   $contadores['parados'],
                   $contadores['pendentes']
               );
               ?>

               <?php if (count($processos) === 0): ?>

                   <div class="empty-state chart-empty">
                       <strong>Nenhum processo para exibir</strong>
                       <p>Cadastre o primeiro processo para alimentar os indicadores.</p>
                   </div>

               <?php else: ?>

                   <div class="dashboard-status-chart">

                       <div class="chart-area">

                           <?php foreach ($graficoStatus as $item): ?>
                               <?php
                               $altura = ($item['valor'] / $maiorValor) * 100;
                               ?>

                               <div class="chart-column">

                                   <div class="chart-value">
                                       <?= (int) $item['valor'] ?>
                                   </div>

                                   <div class="chart-bar-area">
                                       <div
                                           class="chart-bar <?= e($item['classe']) ?>"
                                           style="height: <?= $altura ?>%;"
                                       ></div>
                                   </div>

                                   <span class="chart-label">
                                       <?= e($item['nome']) ?>
                                   </span>

                               </div>
                           <?php endforeach; ?>

                       </div>

                       <div class="chart-legend">
                           <?php foreach ($graficoStatus as $item): ?>
                               <div class="chart-legend-item">
                                   <span class="legend-dot <?= e($item['classe']) ?>"></span>
                                   <span><?= e($item['nome']) ?></span>
                               </div>
                           <?php endforeach; ?>
                       </div>

                   </div>

               <?php endif; ?>
                    </article>

        <article class="panel agenda-calendar-panel">

            <div class="panel-header">

                <div>
                    <span class="panel-kicker">AGENDA</span>
                    <h2>Calendário de compromissos</h2>
                </div>

                <a class="text-button" href="<?= url('modulos/processos/index.php') ?>">
                    Ver todos
                </a>

            </div>


            <!-- NAVEGAÇÃO DO MÊS -->
            <div class="calendar-toolbar">

                <button
                    type="button"
                    class="calendar-nav-button"
                    data-calendar-prev
                    aria-label="Mês anterior"
                >
                    ‹
                </button>

                <strong
                    class="calendar-current-month"
                    data-calendar-month
                >
                    Calendário
                </strong>

                <button
                    type="button"
                    class="calendar-nav-button"
                    data-calendar-next
                    aria-label="Próximo mês"
                >
                    ›
                </button>

            </div>


            <!-- DIAS DA SEMANA -->
            <div class="calendar-week-header">

                <span>SEG</span>
                <span>TER</span>
                <span>QUA</span>
                <span>QUI</span>
                <span>SEX</span>
                <span>SÁB</span>
                <span>DOM</span>

            </div>


            <!-- DIAS DO MÊS -->
            <div
                class="calendar-days"
                data-calendar-grid
            ></div>

            <div style="display:flex;justify-content:flex-end;margin:12px 0;">
                <button
                    type="button"
                    id="btnNovoCompromisso"
                    class="btn btn-primary"
                    style="padding:9px 14px;font-size:12px;"
                >
                    + Novo compromisso
                </button>
            </div>


            <!-- COMPROMISSOS DO DIA SELECIONADO -->
            <div class="calendar-selected-area">

                <div class="calendar-selected-header">

                    <div>
                        <span class="calendar-selected-kicker">
                            COMPROMISSOS
                        </span>

                        <strong data-calendar-selected-title>
                            Selecione um dia
                        </strong>
                    </div>

                    <span
                        class="calendar-selected-count"
                        data-calendar-selected-count
                    >
                        0
                    </span>

                </div>


                <div
                    class="calendar-selected-events"
                    data-calendar-events
                >
                    <p class="calendar-no-events">
                        Selecione uma data para visualizar os compromissos.
                    </p>
                </div>

            </div>


            <!-- DADOS DA AGENDA PARA O JAVASCRIPT -->
            <script
                type="application/json"
                id="agendaCalendarData"
            ><?= $agendaCalendarioJson ?></script>

            <input
                type="hidden"
                id="agendaCalendarInitialDate"
                value="<?= e($dataInicialCalendario) ?>"
            >

        </article>

            <article class="panel">
                <div class="panel-header">
                    <div><span class="panel-kicker">HISTÓRICO</span><h2>Últimas movimentações</h2></div>
                    <a class="text-button" href="<?= url('modulos/processos/index.php') ?>">Ver todas</a>
                </div>

                <?php if (!$ultimasMovimentacoes): ?>
                    <div class="empty-state compact"><div class="empty-icon">↻</div><strong>Nenhuma movimentação</strong><p>O histórico será alimentado automaticamente a cada ação.</p></div>
                <?php else: ?>
                    <div class="movement-list">
                        <?php foreach ($ultimasMovimentacoes as $mov): ?>
                            <a class="movement-item" href="<?= url('modulos/processos/ver.php') ?>?id=<?= urlencode($mov['processo_id']) ?>">
                                <span class="movement-company-logo">
                                     <img
                                        src="<?= strtoupper($mov['concessionaria']) === 'SANEAMENTO'
                                            ? url('assets/img/dashboard/saneamento-icone.svg')
                                            : url('assets/img/dashboard/energia-icone.svg') ?>"
                                        alt="<?= e($mov['concessionaria']) ?>"
                                    >
                                 </span>
                                <div><strong><?= e($mov['processo_id']) ?></strong><p><?= e($mov['descricao']) ?></p></div>
                                <time><?= e(date('d/m H:i', strtotime($mov['criado_em']))) ?></time>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>

            <article class="panel panel-large">
                <div class="panel-header">
                    <div><span class="panel-kicker">OPERAÇÃO</span><h2>Processos em andamento</h2></div>
                    <a class="text-button" href="<?= url('modulos/processos/index.php') ?>">Ver todos</a>
                </div>

                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Processo</th><th>Concessionária</th><th>Unidade</th><th>Tipo</th><th>Status</th><th>Prazo</th></tr></thead>
                        <tbody>
                        <?php if (!$processosTabela): ?>
                            <tr class="empty-row"><td colspan="6">Nenhum processo cadastrado ainda.</td></tr>
                        <?php else: ?>
                            <?php foreach ($processosTabela as $processo): ?>
                                <tr>
                                    <td><a class="table-link" href="<?= url('modulos/processos/ver.php') ?>?id=<?= urlencode($processo['id']) ?>"><?= e($processo['id']) ?></a><small class="table-subtitle"><?= e($processo['titulo']) ?></small></td>
                                    <td>
                                        <div class="company-inline">
                                            <img
                                                src="<?= strtoupper($processo['concessionaria']) === 'SANEAMENTO'
                                                    ? url('assets/img/dashboard/saneamento-icone.svg')
                                                    : url('assets/img/dashboard/energia-icone.svg') ?>"
                                                alt="<?= e($processo['concessionaria']) ?>"
                                                class="company-inline-logo"
                                            >

                                            <span><?= e($processo['concessionaria']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= e($processo['unidade']) ?></td>
                                    <td><?= e($processo['tipo']) ?></td>
                                    <td><span class="status-pill <?= e(classeStatus($processo['status'])) ?>"><?= e(nomeStatus($processo['status'])) ?></span></td>
                                    <td><?= e(dataBr($processo['prazo'] ?? '')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
    </main>

    <?php require __DIR__ . '/nucleo/layout/rodape.php'; ?>
</div>

<div class="sidebar-backdrop" data-sidebar-close></div>
<script src="<?= url('assets/js/app.js') ?>?v=20260924-2"></script>
<script src="<?= url('assets/js/filtros-instalacoes.js') ?>?v=1"></script>
</body>
</html>