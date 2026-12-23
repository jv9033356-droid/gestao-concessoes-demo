<?php
/**
 * INSTALAÇÕES E FORNECIMENTOS — Concessões
 * Listagem, filtros, indicadores, cadastro e edição.
 * Depende das tabelas: instalacoes, empresas, unidades, processos.
 */
require_once __DIR__ . '/../../nucleo/iniciar.php';

$pageTitle = 'Instalações e Fornecimentos';
$activeMenu = 'instalacoes';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['instalacoes_csrf'])) {
    $_SESSION['instalacoes_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['instalacoes_csrf'];

function instRedirect(array $params = []): void {
    header('Location: ' . url('modulos/instalacoes/gerenciar.php') . ($params ? '?' . http_build_query($params) : ''), true, 303);
    exit;
}

$errors = [];
$form = [
    'id' => '', 'empresa_id' => '', 'unidade_id' => '',
    'concessionaria' => 'ENERGIA', 'numero_instalacao' => '',
    'identificacao' => '', 'endereco' => '', 'observacoes' => '', 'ativo' => '1',
];

$empresas = $pdo->query('SELECT id, nome, ativo FROM empresas ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);
$unidades = $pdo->query('SELECT id, nome, ativo FROM unidades ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);
$empresasIds = array_map('intval', array_column($empresas, 'id'));
$unidadesIds = array_map('intval', array_column($unidades, 'id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals($csrf, $submittedToken)) {
        http_response_code(403);
        exit('Sessão de formulário inválida. Atualize a página e tente novamente.');
    }
    foreach (array_keys($form) as $field) {
        if ($field !== 'ativo') {
            $form[$field] = trim((string) ($_POST[$field] ?? ''));
        }
    }
    $form['ativo'] = (string) ($_POST['ativo'] ?? '1');
    $editId = filter_var($form['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    $empresaId = filter_var($form['empresa_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    $unidadeId = filter_var($form['unidade_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    $concessionaria = strtoupper($form['concessionaria']);
    $numero = $form['numero_instalacao'];

    if (!$empresaId || !in_array($empresaId, $empresasIds, true)) $errors[] = 'Selecione uma empresa válida.';
    if (!$unidadeId || !in_array($unidadeId, $unidadesIds, true)) $errors[] = 'Selecione uma unidade válida.';
    if (!in_array($concessionaria, ['ENERGIA', 'SANEAMENTO'], true)) $errors[] = 'Selecione ENERGIA ou SANEAMENTO.';
    if ($numero === '' || mb_strlen($numero) > 60) $errors[] = 'Informe um número de instalação com até 60 caracteres.';
    if (mb_strlen($form['identificacao']) > 150) $errors[] = 'Identificação deve ter no máximo 150 caracteres.';
    if (mb_strlen($form['endereco']) > 255) $errors[] = 'Endereço deve ter no máximo 255 caracteres.';
    if (!in_array($form['ativo'], ['0', '1'], true)) $errors[] = 'Situação inválida.';

    if ($editId !== null) {
        $stmt = $pdo->prepare('SELECT id FROM instalacoes WHERE id = ?');
        $stmt->execute([$editId]);
        if (!$stmt->fetchColumn()) $errors[] = 'Instalação não encontrada para edição.';
    } elseif ($form['id'] !== '') {
        $errors[] = 'Identificador de edição inválido.';
    }

    if (!$errors) {
        try {
            $values = [
                ':empresa_id' => $empresaId,
                ':unidade_id' => $unidadeId,
                ':concessionaria' => $concessionaria,
                ':numero_instalacao' => $numero,
                ':identificacao' => $form['identificacao'] !== '' ? $form['identificacao'] : null,
                ':endereco' => $form['endereco'] !== '' ? $form['endereco'] : null,
                ':observacoes' => $form['observacoes'] !== '' ? $form['observacoes'] : null,
                ':ativo' => (int) $form['ativo'],
            ];
            if ($editId !== null) {
                // Não permitir que a instalação já associada a processos troque de empresa,
                // unidade ou concessionária: mantém a integridade lógica do vínculo.
                $check = $pdo->prepare('SELECT COUNT(*) FROM processos WHERE instalacao_id = ?');
                $check->execute([$editId]);
                if ((int) $check->fetchColumn() > 0) {
                    $old = $pdo->prepare('SELECT empresa_id, unidade_id, concessionaria FROM instalacoes WHERE id = ?');
                    $old->execute([$editId]);
                    $original = $old->fetch(PDO::FETCH_ASSOC);
                    if ($original && (
                        (int) $original['empresa_id'] !== $empresaId ||
                        (int) $original['unidade_id'] !== $unidadeId ||
                        strtoupper($original['concessionaria']) !== $concessionaria
                    )) {
                        $errors[] = 'Esta instalação possui processos vinculados. Não é permitido alterar empresa, unidade ou concessionária.';
                    }
                }
                if (!$errors) {
                    $values[':id'] = $editId;
                    $stmt = $pdo->prepare('UPDATE instalacoes SET empresa_id=:empresa_id, unidade_id=:unidade_id, concessionaria=:concessionaria, numero_instalacao=:numero_instalacao, identificacao=:identificacao, endereco=:endereco, observacoes=:observacoes, ativo=:ativo WHERE id=:id');
                    $stmt->execute($values);
                    instRedirect(['ok' => 'editado']);
                }
            } else {
                $stmt = $pdo->prepare('INSERT INTO instalacoes (empresa_id, unidade_id, concessionaria, numero_instalacao, identificacao, endereco, observacoes, ativo) VALUES (:empresa_id, :unidade_id, :concessionaria, :numero_instalacao, :identificacao, :endereco, :observacoes, :ativo)');
                $stmt->execute($values);
                instRedirect(['ok' => 'criado']);
            }
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors[] = 'Já existe esse número cadastrado para a concessionária, ou há um relacionamento inválido.';
            } else {
                error_log('Erro ao salvar instalação: ' . $ex->getMessage());
                $errors[] = 'Não foi possível salvar. Consulte o log de erros do PHP.';
            }
        }
    }
} elseif (isset($_GET['editar']) && ctype_digit((string) $_GET['editar'])) {
    $stmt = $pdo->prepare('SELECT * FROM instalacoes WHERE id = ?');
    $stmt->execute([(int) $_GET['editar']]);
    $registro = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($registro) {
        foreach (array_keys($form) as $field) $form[$field] = (string) ($registro[$field] ?? '');
    } else {
        $errors[] = 'Instalação não encontrada.';
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$filtroConcessionaria = strtoupper(trim((string) ($_GET['concessionaria'] ?? '')));
$filtroEmpresa = filter_var($_GET['empresa_id'] ?? '', FILTER_VALIDATE_INT) ?: null;
$filtroUnidade = filter_var($_GET['unidade_id'] ?? '', FILTER_VALIDATE_INT) ?: null;
$filtroAtivo = (string) ($_GET['ativo'] ?? '');
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(i.numero_instalacao LIKE :q1 OR i.identificacao LIKE :q2 OR i.endereco LIKE :q3)';
    $params[':q1'] = '%' . $q . '%'; $params[':q2'] = '%' . $q . '%'; $params[':q3'] = '%' . $q . '%';
}
if (in_array($filtroConcessionaria, ['ENERGIA', 'SANEAMENTO'], true)) { $where[] = 'i.concessionaria = :concessionaria'; $params[':concessionaria'] = $filtroConcessionaria; }
if ($filtroEmpresa) { $where[] = 'i.empresa_id = :empresa'; $params[':empresa'] = $filtroEmpresa; }
if ($filtroUnidade) { $where[] = 'i.unidade_id = :unidade'; $params[':unidade'] = $filtroUnidade; }
if (in_array($filtroAtivo, ['0', '1'], true)) { $where[] = 'i.ativo = :ativo'; $params[':ativo'] = (int) $filtroAtivo; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// Indicadores gerais (não limitados pelos filtros).
$totais = $pdo->query("SELECT COUNT(*) AS total, COALESCE(SUM(ativo = 1),0) AS ativas, COALESCE(SUM(concessionaria = 'ENERGIA'),0) AS energia, COALESCE(SUM(concessionaria = 'SANEAMENTO'),0) AS saneamento FROM instalacoes")->fetch(PDO::FETCH_ASSOC);

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM instalacoes i' . $whereSql);
$countStmt->execute($params);
$totalFiltrado = (int) $countStmt->fetchColumn();
$porPagina = 20;
$totalPaginas = max(1, (int) ceil($totalFiltrado / $porPagina));
$pagina = min($totalPaginas, max(1, (int) ($_GET['pagina'] ?? 1)));
$offset = ($pagina - 1) * $porPagina;

$sql = "SELECT i.*, e.nome AS empresa_nome, u.nome AS unidade_nome,
               (SELECT COUNT(*) FROM processos p WHERE p.instalacao_id = i.id) AS qtd_processos
        FROM instalacoes i
        INNER JOIN empresas e ON e.id = i.empresa_id
        INNER JOIN unidades u ON u.id = i.unidade_id" . $whereSql . "
        ORDER BY i.id DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) $stmt->bindValue($key, $value);
$stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../nucleo/layout/cabecalho.php';
require __DIR__ . '/../../nucleo/layout/menu.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../../nucleo/layout/topo.php'; ?>
    <main class="main-content dashboard-main">
        <section class="hero">
            <div>
                <span class="eyebrow">CADASTRO E CONTROLE</span>
                <h1>Cadastro de Instalações / Relógios</h1>
                <p>Cadastre e acompanhe números de energia e saneamento por empresa e unidade.</p>
            </div>
            <a class="btn btn-primary" href="#cadastro" id="instNovo">＋ Nova instalação</a>
        </section>
        <link rel="stylesheet" href="<?= url('assets/css/modulos/instalacoes-gerenciar.css') ?>">
        <?php if (isset($_GET['ok'])): ?>
            <div class="inst-alert"><?= $_GET['ok'] === 'editado' ? 'Instalação atualizada com sucesso.' : 'Instalação cadastrada com sucesso.' ?></div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="inst-alert error"><strong>Confira os dados:</strong><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <div class="inst-toolbar"><a class="inst-link" href="<?= url('modulos/instalacoes/index.php') ?>">← Voltar à visão geral das instalações</a></div>
        <section class="inst-metrics" aria-label="Indicadores de instalações">
            <article class="inst-card"><small>Total de instalações</small><strong><?= (int)$totais['total'] ?></strong></article>
            <article class="inst-card"><small>Instalações ativas</small><strong><?= (int)$totais['ativas'] ?></strong></article>
            <article class="inst-card"><small>ENERGIA</small><strong><?= (int)$totais['energia'] ?></strong></article>
            <article class="inst-card"><small>SANEAMENTO</small><strong><?= (int)$totais['saneamento'] ?></strong></article>
        </section>
        <section class="inst-panel">
            <h2>Pesquisar instalações</h2>
            <form method="get" action="<?= url('modulos/instalacoes/gerenciar.php') ?>">
                <div class="inst-grid">
                    <div class="inst-field inst-span2"><label for="f-q">Número, identificação ou endereço</label><input id="f-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar instalação..."></div>
                    <div class="inst-field"><label for="f-conc">Concessionária</label><select id="f-conc" name="concessionaria"><option value="">Todas</option><?php foreach (['ENERGIA','SANEAMENTO'] as $c): ?><option value="<?= $c ?>" <?= $filtroConcessionaria === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
                    <div class="inst-field"><label for="f-sit">Situação</label><select id="f-sit" name="ativo"><option value="">Todas</option><option value="1" <?= $filtroAtivo === '1' ? 'selected' : '' ?>>Ativas</option><option value="0" <?= $filtroAtivo === '0' ? 'selected' : '' ?>>Inativas</option></select></div>
                    <div class="inst-field inst-span2"><label for="f-emp">Empresa</label><select id="f-emp" name="empresa_id"><option value="">Todas as empresas</option><?php foreach ($empresas as $e): ?><option value="<?= (int)$e['id'] ?>" <?= $filtroEmpresa === (int)$e['id'] ? 'selected' : '' ?>><?= e($e['nome']) ?></option><?php endforeach; ?></select></div>
                    <div class="inst-field inst-span2"><label for="f-uni">Unidade</label><select id="f-uni" name="unidade_id"><option value="">Todas as unidades</option><?php foreach ($unidades as $u): ?><option value="<?= (int)$u['id'] ?>" <?= $filtroUnidade === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['nome']) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="inst-actions"><button class="inst-btn" type="submit">Filtrar</button><a class="inst-btn secondary" href="<?= url('modulos/instalacoes/gerenciar.php') ?>">Limpar</a><span class="inst-note"><?= $totalFiltrado ?> resultado(s)</span></div>
            </form>
        </section>
        <section class="inst-panel">
            <h2>Instalações cadastradas</h2>
            <div class="inst-table-wrap"><table class="inst-table"><thead><tr><th>Número</th><th>Concessionária</th><th>Empresa</th><th>Unidade</th><th>Identificação</th><th>Processos</th><th>Situação</th><th>Ação</th></tr></thead>
                <tbody>
                <?php if (!$registros): ?><tr><td colspan="8">Nenhuma instalação encontrada. Clique em Nova instalação para fazer o primeiro cadastro.</td></tr><?php endif; ?>
                <?php foreach ($registros as $r): ?><tr>
                    <td><strong><?= e($r['numero_instalacao']) ?></strong></td>
                    <td><?= e($r['concessionaria']) ?></td>
                    <td><?= e($r['empresa_nome']) ?></td>
                    <td><?= e($r['unidade_nome']) ?></td>
                    <td><?= e($r['identificacao'] ?: '—') ?></td>
                    <td><?= (int)$r['qtd_processos'] ?></td>
                    <td><span class="inst-pill <?= (int)$r['ativo'] === 1 ? '' : 'off' ?>"><?= (int)$r['ativo'] === 1 ? 'Ativa' : 'Inativa' ?></span></td>
                    <td><a class="inst-link" href="<?= url('modulos/instalacoes/gerenciar.php') ?>?editar=<?= (int)$r['id'] ?>#cadastro">Editar</a></td>
                </tr><?php endforeach; ?>
                </tbody></table></div>
            <?php if ($totalPaginas > 1): ?>
                <div class="inst-pagination">
                    <?php $base = $_GET; unset($base['editar']); ?>
                    <?php if ($pagina > 1): $base['pagina'] = $pagina-1; ?><a class="inst-link" href="?<?= e(http_build_query($base)) ?>">← Anterior</a><?php endif; ?>
                    <span>Página <?= $pagina ?> de <?= $totalPaginas ?></span>
                    <?php if ($pagina < $totalPaginas): $base['pagina'] = $pagina+1; ?><a class="inst-link" href="?<?= e(http_build_query($base)) ?>">Próxima →</a><?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
        <section class="inst-panel <?= ($form['id'] !== '' || $errors) ? 'inst-form-visible' : 'inst-form-hidden' ?>" id="cadastro">
            <div class="inst-form-head"><h2><?= $form['id'] !== '' ? 'Editar instalação' : 'Nova instalação / fornecimento' ?></h2><button type="button" class="inst-btn secondary" id="instFechar">Fechar</button></div>
            <form method="post" action="<?= url('modulos/instalacoes/gerenciar.php') ?>#cadastro">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= e($form['id']) ?>">
                <div class="inst-grid">
                    <div class="inst-field"><label for="empresa">Empresa *</label><select id="empresa" name="empresa_id" required><option value="">Selecione</option><?php foreach ($empresas as $e): ?><option value="<?= (int)$e['id'] ?>" <?= (string)$e['id'] === $form['empresa_id'] ? 'selected' : '' ?>><?= e($e['nome']) ?><?= (int)$e['ativo'] ? '' : ' (inativa)' ?></option><?php endforeach; ?></select></div>
                    <div class="inst-field"><label for="unidade">Unidade *</label><select id="unidade" name="unidade_id" required><option value="">Selecione</option><?php foreach ($unidades as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (string)$u['id'] === $form['unidade_id'] ? 'selected' : '' ?>><?= e($u['nome']) ?><?= (int)$u['ativo'] ? '' : ' (inativa)' ?></option><?php endforeach; ?></select></div>
                    <div class="inst-field"><label for="concessionaria">Concessionária *</label><select id="concessionaria" name="concessionaria" required><option value="ENERGIA" <?= $form['concessionaria'] === 'ENERGIA' ? 'selected' : '' ?>>ENERGIA</option><option value="SANEAMENTO" <?= $form['concessionaria'] === 'SANEAMENTO' ? 'selected' : '' ?>>SANEAMENTO</option></select></div>
                    <div class="inst-field"><label for="numero">Número da instalação / fornecimento *</label><input id="numero" name="numero_instalacao" maxlength="60" required value="<?= e($form['numero_instalacao']) ?>" placeholder="Ex.: 000000001"></div>
                    <div class="inst-field inst-span2"><label for="identificacao">Identificação (opcional)</label><input id="identificacao" name="identificacao" maxlength="150" value="<?= e($form['identificacao']) ?>" placeholder="Ex.: Loja 02 — Bairro Exemplo"></div>
                    <div class="inst-field inst-span2"><label for="endereco">Endereço (opcional)</label><input id="endereco" name="endereco" maxlength="255" value="<?= e($form['endereco']) ?>"></div>
                    <div class="inst-field"><label for="ativo">Situação *</label><select id="ativo" name="ativo"><option value="1" <?= $form['ativo'] === '1' ? 'selected' : '' ?>>Ativa</option><option value="0" <?= $form['ativo'] === '0' ? 'selected' : '' ?>>Inativa</option></select></div>
                    <div class="inst-field inst-span4"><label for="observacoes">Observações</label><textarea id="observacoes" name="observacoes" rows="3"><?= e($form['observacoes']) ?></textarea></div>
                </div>
                <div class="inst-actions"><button class="inst-btn" type="submit"><?= $form['id'] !== '' ? 'Salvar alterações' : 'Cadastrar instalação' ?></button><?php if ($form['id'] !== ''): ?><a class="inst-btn secondary" href="<?= url('modulos/instalacoes/gerenciar.php') ?>#cadastro">Cancelar edição</a><?php endif; ?><span class="inst-note">* Campos obrigatórios</span></div>
            </form>
        </section>
        <script>
        (function(){const f=document.getElementById('cadastro'), n=document.getElementById('instNovo'), x=document.getElementById('instFechar');
        if(n&&f)n.addEventListener('click',function(){f.classList.remove('inst-form-hidden');f.classList.add('inst-form-visible');});
        if(x&&f)x.addEventListener('click',function(){f.classList.remove('inst-form-visible');f.classList.add('inst-form-hidden');});})();
        </script>
        <p class="inst-note">O vínculo automático dos processos às instalações será realizado em uma próxima etapa. Os processos existentes permanecem preservados.</p>
    </main>
    <?php require __DIR__ . '/../../nucleo/layout/rodape.php'; ?>
</div>
<div class="sidebar-backdrop" data-sidebar-close></div>
<script src="<?= url('assets/js/app.js') ?>?v=20260924-2"></script>
</body>
</html>
