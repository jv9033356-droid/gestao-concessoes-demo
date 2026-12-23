<?php
/**
 * Central de Empresas — navegação, importação e organização de PDFs.
 * Mantém os cadastros e vínculos existentes; utiliza central_empresa_documentos.
 */
require_once __DIR__ . '/../../nucleo/iniciar.php';

$pageTitle = 'Central de Empresas';
$activeMenu = 'instalacoes';


$empresas = $pdo->query('SELECT id, nome, logo FROM empresas WHERE ativo = 1 ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);

// A relação empresa → unidade → instalação já existe. Não pressupomos colunas adicionais.
$instalacoes = $pdo->query("
    SELECT i.id, i.empresa_id, i.unidade_id, i.concessionaria,
           i.numero_instalacao, i.identificacao, i.endereco, i.ativo,
           u.nome AS unidade,
           (SELECT COUNT(*) FROM processos p WHERE p.instalacao_id = i.id) AS total_processos
    FROM instalacoes i
    JOIN unidades u ON u.id = i.unidade_id
    ORDER BY u.nome, i.identificacao, i.id
")->fetchAll(PDO::FETCH_ASSOC);

$processos = $pdo->query("
    SELECT p.id, p.codigo, p.empresa_id, p.unidade_id, p.instalacao_id,
           p.titulo, p.tipo, p.status, p.data_abertura,
           u.nome AS unidade, c.nome AS concessionaria
    FROM processos p
    JOIN unidades u ON u.id = p.unidade_id
    JOIN concessionarias c ON c.id = p.concessionaria_id
    WHERE p.instalacao_id IS NOT NULL
    ORDER BY p.data_abertura DESC, p.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$empresasPorId = [];
foreach ($empresas as $empresa) {
    $id = (int) $empresa['id'];
    $empresa['instalacoes'] = [];
    $empresa['unidades'] = [];
    $empresa['processos'] = [];
    $empresasPorId[$id] = $empresa;
}
foreach ($instalacoes as $instalacao) {
    $id = (int) $instalacao['empresa_id'];
    if (!isset($empresasPorId[$id])) { continue; }
    $empresasPorId[$id]['instalacoes'][] = $instalacao;
    $unidadeId = (int) $instalacao['unidade_id'];
    $empresasPorId[$id]['unidades'][$unidadeId] = $instalacao['unidade'];
}
foreach ($processos as $processo) {
    $id = (int) $processo['empresa_id'];
    if (isset($empresasPorId[$id])) {
        $empresasPorId[$id]['processos'][] = $processo;
    }
}

$pastas = [
    'resumo' => ['Visão geral'],
    'cadastro' => ['Dados cadastrais'],
    'sigilosos' => ['Documentos sigilosos'],
    'instalacoes' => ['Instalações e relógios'],
    'faturas' => ['Faturas'],
    'protocolos' => ['Protocolos e processos'],
    'procuracoes' => ['Procurações'],
    'servicos' => ['Serviços acompanhados'],
];

$empresaId = filter_var($_GET['empresa_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$empresaAtual = $empresasPorId[$empresaId] ?? null;
$area = (string) ($_GET['area'] ?? 'resumo');
if (!isset($pastas[$area]) && $area !== 'documentos') { $area = 'resumo'; }

// Se a empresa não existir ou estiver inativa, voltamos à lista sem expor registros.
if (!$empresaAtual) { $empresaId = 0; $area = 'resumo'; }

// Uploads e downloads no mesmo arquivo; arquivos físicos fora da pasta pública.
// Documentos sigilosos ficam bloqueados até a implementação do controle de acesso por perfil.
$areasDocumentos = ['documentos', 'cadastro', 'faturas', 'protocolos', 'procuracoes', 'servicos'];
$pastasDestino = ['cadastro' => 'Dados cadastrais', 'faturas' => 'Faturas', 'protocolos' => 'Protocolos e processos', 'procuracoes' => 'Procurações', 'servicos' => 'Serviços acompanhados'];
$documentos = [];
$erroDocumento = '';
$sucessoDocumento = '';
$docMaxBytes = 12 * 1024 * 1024;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['ce_upload_csrf'])) {
    $_SESSION['ce_upload_csrf'] = bin2hex(random_bytes(32));
}

// Reutiliza a sessão de login da aplicação, sem criar autenticação alternativa.
// Ajuste este teste conforme os nomes reais da sessão se o sistema usar outros identificadores.
$usuarioAutenticado = !empty($_SESSION['usuario']) || !empty($_SESSION['user_id']) || !empty($_SESSION['usuario_id']);
$storageRoot = DOCUMENTOS_DIR;

function ceDocRedirect(int $empresaId, string $area, string $resultado): void
{
    header('Location: ' . url('modulos/instalacoes/index.php') . '?empresa_id=' . $empresaId . '&area=' . urlencode($area) . '&upload=' . $resultado, true, 303);
    exit;
}

// Download autenticado por ID interno; nunca revela o caminho real do arquivo.
if (isset($_GET['baixar_documento']) || isset($_GET['visualizar_documento'])) {
    $visualizarPdf = isset($_GET['visualizar_documento']);
    if (!$usuarioAutenticado) { http_response_code(403); exit('Sessão de usuário necessária.'); }
    $docId = filter_var($visualizarPdf ? $_GET['visualizar_documento'] : $_GET['baixar_documento'], FILTER_VALIDATE_INT);
    if (!$docId || !$storageRoot) { http_response_code(404); exit('Documento não encontrado.'); }
    $stmt = $pdo->prepare('SELECT id, empresa_id, area, nome_original, nome_armazenado, mime_tipo FROM central_empresa_documentos WHERE id = ? LIMIT 1');
    $stmt->execute([$docId]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$doc || !in_array($doc['area'], $areasDocumentos, true) || !isset($empresasPorId[(int) $doc['empresa_id']])) {
        http_response_code(404); exit('Documento não encontrado.');
    }
    $arquivo = $storageRoot . DIRECTORY_SEPARATOR . $doc['nome_armazenado'];
    if (!is_file($arquivo)) { http_response_code(404); exit('Arquivo físico não encontrado.'); }
    // Nome seguro somente para o cabeçalho HTTP; original continua registrado no banco.
    $nome = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename((string) $doc['nome_original']));
    if (!$nome || !str_ends_with(strtolower($nome), '.pdf')) { $nome = 'documento.pdf'; }
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . ($visualizarPdf ? 'inline' : 'attachment') . '; filename="' . $nome . '"');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    header('Content-Length: ' . filesize($arquivo));
    readfile($arquivo);
    exit;
}

// Permite organizar documentos anteriores sem duplicar PDF e sem alterar o arquivo físico.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['ce_acao'] ?? '') === 'classificar_documento') {
    if (!$usuarioAutenticado || !hash_equals($_SESSION['ce_upload_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403); exit('Acesso negado.');
    }
    $postEmpresaId = filter_var($_POST['empresa_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    $docId = filter_var($_POST['documento_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    $destinoArea = (string) ($_POST['destino_area'] ?? '');
    if (!$docId || !isset($empresasPorId[$postEmpresaId]) || !isset($pastasDestino[$destinoArea]) || $destinoArea === 'faturas') {
        http_response_code(400); exit('Classificação inválida. Faturas devem conter instalação e competência.');
    }
    $stmt = $pdo->prepare("UPDATE central_empresa_documentos SET area = ? WHERE id = ? AND empresa_id = ? AND area = 'documentos'");
    $stmt->execute([$destinoArea, $docId, $postEmpresaId]);
    ceDocRedirect($postEmpresaId, 'documentos', $stmt->rowCount() ? 'classificado' : 'dados');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['ce_acao'] ?? '') === 'enviar_documento') {
    if (!$usuarioAutenticado) { http_response_code(403); exit('Sessão de usuário necessária para anexar documentos.'); }
    if (!hash_equals($_SESSION['ce_upload_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403); exit('Token de segurança inválido.');
    }
    $postEmpresaId = filter_var($_POST['empresa_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    $postArea = (string) ($_POST['destino_area'] ?? '');
    if (!isset($empresasPorId[$postEmpresaId]) || !isset($pastasDestino[$postArea])) {
        http_response_code(400); exit('Empresa ou departamento inválido.');
    }
    $titulo = trim((string) ($_POST['titulo'] ?? ''));
    $competencia = trim((string) ($_POST['competencia'] ?? ''));
    $instalacaoDocId = filter_var($_POST['instalacao_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
    $observacao = trim((string) ($_POST['observacao'] ?? ''));
    $upload = $_FILES['arquivo_pdf'] ?? null;
    if ($titulo === '' || mb_strlen($titulo) > 180 || mb_strlen($observacao) > 1000) {
        ceDocRedirect($postEmpresaId, $postArea, 'dados');
    }
    if ($postArea === 'faturas') {
        $instalacaoValida = false;
        foreach ($empresasPorId[$postEmpresaId]['instalacoes'] as $inst) {
            if ((int) $inst['id'] === (int) $instalacaoDocId) { $instalacaoValida = true; break; }
        }
        if (!$instalacaoValida || !preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $competencia)) {
            ceDocRedirect($postEmpresaId, $postArea, 'dados');
        }
    } else {
        // Para os demais departamentos, os documentos pertencem à empresa como um todo.
        $instalacaoDocId = null;
        $competencia = null;
    }
    if (!$upload || !is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        (int) ($upload['size'] ?? 0) < 8 || (int) ($upload['size'] ?? 0) > $docMaxBytes ||
        !is_uploaded_file((string) ($upload['tmp_name'] ?? ''))) {
        ceDocRedirect($postEmpresaId, $postArea, 'arquivo');
    }
    $nomeOriginal = basename(str_replace('\\\\', '/', (string) ($upload['name'] ?? '')));
    $extensaoValida = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION)) === 'pdf';
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $head = file_get_contents($upload['tmp_name'], false, null, 0, 5);
    if (!$extensaoValida || $mime !== 'application/pdf' || $head !== '%PDF-') {
        ceDocRedirect($postEmpresaId, $postArea, 'formato');
    }
    if (!$storageRoot || (!is_dir($storageRoot) && !mkdir($storageRoot, 0700, true)) || !is_writable($storageRoot)) {
        ceDocRedirect($postEmpresaId, $postArea, 'pasta');
    }
    $nomeArmazenado = bin2hex(random_bytes(24)) . '.pdf';
    $destino = $storageRoot . DIRECTORY_SEPARATOR . $nomeArmazenado;
    if (!move_uploaded_file($upload['tmp_name'], $destino)) {
        ceDocRedirect($postEmpresaId, $postArea, 'pasta');
    }
    @chmod($destino, 0600);
    try {
        $stmt = $pdo->prepare('INSERT INTO central_empresa_documentos
            (empresa_id, instalacao_id, area, titulo, competencia, observacao, nome_original, nome_armazenado, mime_tipo, tamanho_bytes, criado_por)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $postEmpresaId, $instalacaoDocId, $postArea, $titulo, $competencia, $observacao,
            $nomeOriginal, $nomeArmazenado, 'application/pdf', (int) $upload['size'],
            (string) ($_SESSION['usuario'] ?? $_SESSION['user_id'] ?? $_SESSION['usuario_id'] ?? '')
        ]);
    } catch (Throwable $e) {
        @unlink($destino);
        error_log('Falha ao registrar PDF da Central de Empresas: ' . $e->getMessage());
        ceDocRedirect($postEmpresaId, $postArea, 'banco');
    }
    ceDocRedirect($postEmpresaId, $postArea, 'ok');
}

if ($empresaAtual && in_array($area, $areasDocumentos, true) && $usuarioAutenticado) {
    try {
        $stmt = $pdo->prepare('SELECT d.id, d.titulo, d.competencia, d.nome_original, d.tamanho_bytes,
                d.criado_em, i.identificacao, i.numero_instalacao
            FROM central_empresa_documentos d
            LEFT JOIN instalacoes i ON i.id = d.instalacao_id
            WHERE d.empresa_id = ? AND d.area = ? ORDER BY d.criado_em DESC, d.id DESC');
        $stmt->execute([$empresaId, $area]);
        $documentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $erroDocumento = 'A tabela de documentos ainda não está disponível. Execute a migração SQL fornecida.';
    }
}
$mensagensUpload = [
    'ok' => 'PDF salvo na pasta selecionada com sucesso.',
    'classificado' => 'Documento existente movido para a pasta selecionada.',
    'arquivo' => 'Selecione um PDF válido de até 12 MB.',
    'formato' => 'Somente arquivos PDF são aceitos.',
    'dados' => 'Confira o título, a instalação e a competência informados.',
    'pasta' => 'Não foi possível gravar o PDF na pasta privada do servidor.',
    'banco' => 'Erro ao registrar no banco. Confira se a migração SQL foi aplicada.'
];
$sucessoDocumento = $mensagensUpload[(string) ($_GET['upload'] ?? '')] ?? '';

require __DIR__ . '/../../nucleo/layout/cabecalho.php';
require __DIR__ . '/../../nucleo/layout/menu.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../../nucleo/layout/topo.php'; ?>
    <main class="main-content dashboard-main central-root">
        <link rel="stylesheet" href="<?= url('assets/css/modulos/instalacoes.css') ?>">

        <section class="hero ce-hero">
            <div>
                <span class="eyebrow">GESTÃO DOCUMENTAL E OPERACIONAL</span>
                <h1>Central de Empresas</h1>
                <p>Empresas, unidades, instalações, processos e documentação em um só lugar.</p>
            </div>
            <a class="btn btn-primary" href="<?= url('modulos/instalacoes/gerenciar.php') ?>">Gerenciar instalações</a>
        </section>

        <?php if (!$empresaAtual): ?>
            <div class="ce-section-title">
                <div>
                    <h2>Empresas cadastradas</h2>
                    <p>Selecione uma empresa para abrir seu ambiente e seus departamentos.</p>
                </div>
                <span class="ce-count"><?= count($empresasPorId) ?> empresa(s)</span>
            </div>
            <div class="ce-search-wrap">
                <label for="ceSearch">Buscar empresa</label>
                <input id="ceSearch" type="search" placeholder="Digite o nome da empresa..." autocomplete="off">
            </div>
            <section class="ce-companies" aria-label="Empresas cadastradas">
                <?php foreach ($empresasPorId as $empresa): ?>
                    <a class="ce-company" data-company-name="<?= e(mb_strtolower($empresa['nome'], 'UTF-8')) ?>"
                       href="<?= url('modulos/instalacoes/index.php') ?>?empresa_id=<?= (int) $empresa['id'] ?>">
                        <span class="ce-logo-frame">
                            <?php if (!empty($empresa['logo'])): ?>
                                <img src="<?= e(logoUrl($empresa['logo'])) ?>" alt="Logo <?= e($empresa['nome']) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="ce-logo-fallback" aria-hidden="true">🏢</span>
                            <?php endif; ?>
                        </span>
                        <strong><?= e($empresa['nome']) ?></strong>
                        <span class="ce-company-stats">
                            <?= count($empresa['unidades']) ?> unidade(s) ·
                            <?= count($empresa['instalacoes']) ?> instalação(ões)
                        </span>
                        <span class="ce-open">Abrir empresa <span aria-hidden="true">→</span></span>
                    </a>
                <?php endforeach; ?>
            </section>
            <p class="ce-empty" id="ceSearchEmpty" hidden>Nenhuma empresa encontrada.</p>
            <?php if (!$empresasPorId): ?>
                <div class="ce-empty">Nenhuma empresa ativa cadastrada.</div>
            <?php endif; ?>
        <?php else: ?>
            <nav class="ce-breadcrumb" aria-label="Localização">
                <a href="<?= url('modulos/instalacoes/index.php') ?>">Empresas</a><span aria-hidden="true">›</span>
                <span><?= e($empresaAtual['nome']) ?></span>
                <?php if ($area !== 'resumo'): ?>
                    <span aria-hidden="true">›</span><span><?= e(($pastas[$area][0] ?? 'Documentos antigos')) ?></span>
                <?php endif; ?>
            </nav>

            <header class="ce-company-header">
                <span class="ce-logo-frame">
                    <?php if (!empty($empresaAtual['logo'])): ?>
                        <img src="<?= e(logoUrl($empresaAtual['logo'])) ?>" alt="Logo <?= e($empresaAtual['nome']) ?>">
                    <?php else: ?><span class="ce-logo-fallback" aria-hidden="true">🏢</span><?php endif; ?>
                </span>
                <div>
                    <span class="ce-kicker">AMBIENTE DA EMPRESA</span>
                    <h2><?= e($empresaAtual['nome']) ?></h2>
                    <p><?= count($empresaAtual['unidades']) ?> unidades · <?= count($empresaAtual['instalacoes']) ?> instalações · <?= count($empresaAtual['processos']) ?> processos vinculados</p>
                </div>
                <a class="ce-back" href="<?= url('modulos/instalacoes/index.php') ?>">← Todas as empresas</a>
            </header>

            <div class="ce-workspace">
                <nav class="ce-nav" aria-label="Departamentos da empresa">
                    <div class="ce-nav-title">PASTAS E DEPARTAMENTOS</div>
                    <?php foreach ($pastas as $chave => $pasta): ?>
                        <a class="ce-nav-link <?= $area === $chave ? 'is-active' : '' ?>"
                           <?= $area === $chave ? 'aria-current="page"' : '' ?>
                           href="<?= url('modulos/instalacoes/index.php') ?>?empresa_id=<?= $empresaId ?>&amp;area=<?= e($chave) ?>">
                            <span class="ce-nav-icon" aria-hidden="true"><?= [
                                'resumo'=>'▦', 'cadastro'=>'▤', 'documentos'=>'📁', 'sigilosos'=>'🔒',
                                'instalacoes'=>'⚡', 'faturas'=>'🧾', 'protocolos'=>'📋',
                                'procuracoes'=>'✍', 'servicos'=>'🛠'
                            ][$chave] ?></span>
                            <?= e($pasta[0]) ?>
                            <span class="ce-nav-arrow" aria-hidden="true">›</span>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <section class="ce-content" aria-label="<?= e(($pastas[$area][0] ?? 'Documentos antigos')) ?>">
                    <div class="ce-content-header">
                        <div>
                            <span class="ce-kicker"><?= e($empresaAtual['nome']) ?></span>
                            <h2><?= e(($pastas[$area][0] ?? 'Documentos antigos')) ?></h2>
                        </div>
                        <?php if ($area === 'instalacoes'): ?>
                            <a class="ce-action" href="<?= url('modulos/instalacoes/gerenciar.php') ?>">Gerenciar instalações</a>
                        <?php elseif ($area === 'protocolos'): ?>
                            <a class="ce-action" href="<?= url('modulos/processos/index.php') ?>">Ver todos os processos</a>
                        <?php endif; ?>
                    </div>

                    <?php if ($usuarioAutenticado && in_array($area, ['cadastro', 'faturas', 'protocolos', 'procuracoes', 'servicos'], true) && $documentos): ?>
                        <section class="ce-pdf-panel" aria-label="Documentos da pasta">
                            <?php foreach ($documentos as $doc): ?>
                                <div class="ce-pdf-row">
                                    <div class="ce-pdf-name"><strong><?= e($doc['titulo']) ?></strong></div>
                                    <div class="ce-pdf-actions">
                                        <a href="<?= url('modulos/instalacoes/index.php') ?>?visualizar_documento=<?= (int) $doc['id'] ?>" target="_blank" rel="noopener">↗ Abrir PDF</a>
                                        <a class="ce-pdf-secondary" href="<?= url('modulos/instalacoes/index.php') ?>?baixar_documento=<?= (int) $doc['id'] ?>">↓ Baixar PDF</a>
                                        <button type="button" class="ce-pdf-observar" data-pdf-id="<?= (int) $doc['id'] ?>" data-pdf-titulo="<?= e($doc['titulo']) ?>">◉ Observar</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </section>
                    <?php endif; ?>
                    <?php if ($area === 'resumo'): ?>
                        <div class="ce-metrics">
                            <a href="<?= url('modulos/instalacoes/index.php') ?>?empresa_id=<?= $empresaId ?>&amp;area=instalacoes" class="ce-metric"><span>Unidades</span><strong><?= count($empresaAtual['unidades']) ?></strong></a>
                            <a href="<?= url('modulos/instalacoes/index.php') ?>?empresa_id=<?= $empresaId ?>&amp;area=instalacoes" class="ce-metric"><span>Instalações</span><strong><?= count($empresaAtual['instalacoes']) ?></strong></a>
                            <a href="<?= url('modulos/instalacoes/index.php') ?>?empresa_id=<?= $empresaId ?>&amp;area=protocolos" class="ce-metric"><span>Processos vinculados</span><strong><?= count($empresaAtual['processos']) ?></strong></a>
                        </div>
                        <h3 class="ce-block-title">Acesso rápido às pastas</h3>
                        <div class="ce-folder-grid">
                            <?php foreach ($pastas as $chave => $pasta): if ($chave === 'resumo') continue; ?>
                                <a class="ce-folder" href="<?= url('modulos/instalacoes/index.php') ?>?empresa_id=<?= $empresaId ?>&amp;area=<?= e($chave) ?>">
                                    <span aria-hidden="true">📁</span><strong><?= e($pasta[0]) ?></strong><span class="ce-chevron" aria-hidden="true">→</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($area === 'instalacoes'): ?>
                        <?php if (!$empresaAtual['instalacoes']): ?>
                            <div class="ce-empty">Esta empresa ainda não possui instalações cadastradas.</div>
                        <?php else: ?>
                            <?php foreach ($empresaAtual['unidades'] as $unidadeId => $unidade): ?>
                                <div class="ce-unit">
                                    <h3>📍 <?= e($unidade) ?></h3>
                                    <?php foreach ($empresaAtual['instalacoes'] as $inst): ?>
                                        <?php if ((int) $inst['unidade_id'] !== (int) $unidadeId) continue; ?>
                                        <div class="ce-installation">
                                            <div>
                                                <strong><?= e($inst['identificacao'] ?: ($inst['numero_instalacao'] ?: 'Instalação sem número')) ?></strong>
                                                <span><?= e($inst['concessionaria']) ?> · Nº <?= e($inst['numero_instalacao'] ?: 'pendente') ?></span>
                                                <?php if (!empty($inst['endereco'])): ?><small><?= e($inst['endereco']) ?></small><?php endif; ?>
                                            </div>
                                            <span class="ce-status <?= (int) $inst['ativo'] === 1 ? 'is-on' : 'is-off' ?>"><?= (int) $inst['ativo'] === 1 ? 'Ativa' : 'Inativa' ?></span>
                                            <a class="ce-small-link" href="<?= url('modulos/instalacoes/gerenciar.php') ?>?editar=<?= (int) $inst['id'] ?>#cadastro">Editar</a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php elseif ($area === 'protocolos'): ?>
                        <p class="ce-description">Processos existentes vinculados às instalações desta empresa. Protocolos avulsos terão cadastro próprio em uma próxima etapa.</p>
                        <?php if (!$empresaAtual['processos']): ?>
                            <div class="ce-empty">Nenhum processo vinculado a uma instalação desta empresa.</div>
                        <?php else: ?>
                            <div class="ce-table-wrap"><table class="ce-table">
                                <thead><tr><th>Código</th><th>Assunto</th><th>Unidade</th><th>Status</th><th>Abrir</th></tr></thead>
                                <tbody>
                                <?php foreach ($empresaAtual['processos'] as $processo): ?>
                                    <tr>
                                        <td><?= e($processo['codigo']) ?></td>
                                        <td><?= e($processo['titulo'] ?: $processo['tipo']) ?></td>
                                        <td><?= e($processo['unidade']) ?></td>
                                        <td><?= e(str_replace('_', ' ', $processo['status'])) ?></td>
                                        <td><a class="ce-small-link" href="<?= url('modulos/processos/ver.php') ?>?id=<?= urlencode((string) $processo['codigo']) ?>">Abrir ↗</a></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table></div>
                        <?php endif; ?>
                    <?php elseif ($area === 'cadastro' && !$documentos): ?>
                        <div class="ce-empty ce-feature">
                            <span class="ce-feature-icon" aria-hidden="true">🏢</span>
                            <h3>Cadastro empresarial</h3>
                            <p>O nome e o logo da empresa já vêm do cadastro existente. CNPJ, razão social, contatos e representantes serão integrados após conferirmos as colunas do banco.</p>
                        </div>
                    <?php elseif ($area === 'cadastro'): ?>
                        <?php /* Documentos exibidos na área de visualização acima. */ ?>
                    <?php elseif ($area === 'documentos'): ?>
                        <p class="ce-description">Registros antigos que ainda precisam ser classificados. Nenhum PDF será excluído.</p>
                        <?php if ($sucessoDocumento): ?><div class="ce-alert"><?= e($sucessoDocumento) ?></div><?php endif; ?>
                        <?php if ($erroDocumento): ?><div class="ce-alert"><?= e($erroDocumento) ?></div><?php endif; ?>
                        <h3 class="ce-doc-heading">Documentos antigos sem classificação (<?= count($documentos) ?>)</h3>
                        <?php if (!$documentos): ?>
                            <div class="ce-empty">Nenhum documento pendente de classificação. Acesse uma das pastas para ver os PDFs salvos.</div>
                        <?php else: ?>
                            <div class="ce-table-wrap"><table class="ce-table ce-doc-table">
                                <thead><tr><th>Documento</th><th>Arquivo</th><th>Organizar documento</th></tr></thead>
                                <tbody><?php foreach ($documentos as $doc): ?>
                                <tr><td><?= e($doc['titulo']) ?></td><td><?= e($doc['nome_original']) ?></td>
                                <td><form method="post" action="<?= url('modulos/instalacoes/index.php') ?>?empresa_id=<?= $empresaId ?>&amp;area=documentos" class="ce-classify">
                                    <input type="hidden" name="ce_acao" value="classificar_documento">
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['ce_upload_csrf']) ?>">
                                    <input type="hidden" name="empresa_id" value="<?= $empresaId ?>">
                                    <input type="hidden" name="documento_id" value="<?= (int) $doc['id'] ?>">
                                    <select name="destino_area" required><option value="">Escolha a pasta...</option>
                                        <?php foreach ($pastasDestino as $chave => $nome): if ($chave === 'faturas') continue; ?>
                                            <option value="<?= e($chave) ?>"><?= e($nome) ?></option>
                                        <?php endforeach; ?>
                                    </select><button type="submit">Mover</button>
                                </form></td></tr>
                                <?php endforeach; ?></tbody></table></div>
                            <p class="ce-doc-note">Para classificar faturas antigas, precisaremos também informar instalação e competência.</p>
                        <?php endif; ?>
                    <?php elseif (in_array($area, ['faturas', 'procuracoes', 'servicos'], true)): ?>
                        <p class="ce-description">Documentos desta pasta. Importe e consulte PDFs sem sair daqui.</p>
                            <?php if ($sucessoDocumento): ?><div class="ce-alert"><?= e($sucessoDocumento) ?></div><?php endif; ?>
                        <?php if ($usuarioAutenticado && !$erroDocumento): ?>
                            <details class="ce-upload-details">
                                <summary class="ce-action">＋ Importar documento</summary>
                                <form class="ce-doc-form" action="<?= url('modulos/instalacoes/index.php') ?>?empresa_id=<?= $empresaId ?>&amp;area=<?= e($area) ?>" method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="ce_acao" value="enviar_documento">
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['ce_upload_csrf']) ?>">
                                    <input type="hidden" name="empresa_id" value="<?= $empresaId ?>">
                                    <input type="hidden" name="destino_area" value="<?= e($area) ?>">
                                    <label class="ce-doc-field"><span>Título do documento *</span><input name="titulo" maxlength="180" required placeholder="Ex.: Fatura de energia, Cartão CNPJ..."></label>
                                    <?php if ($area === 'faturas'): ?>
                                        <label class="ce-doc-field"><span>Instalação da fatura *</span>
                                            <select name="instalacao_id" required>
                                                <option value="">Selecione a instalação...</option>
                                                <?php foreach ($empresaAtual['instalacoes'] as $inst): ?>
                                                    <option value="<?= (int) $inst['id'] ?>"><?= e($inst['concessionaria'] . ' — ' . ($inst['identificacao'] ?: $inst['numero_instalacao'] ?: 'Sem número')) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                        <label class="ce-doc-field"><span>Competência da fatura *</span><input type="month" name="competencia" required></label>
                                    <?php endif; ?>
                                    <label class="ce-doc-field"><span>Arquivo PDF (máx. 12 MB) *</span><input type="file" name="arquivo_pdf" accept=".pdf,application/pdf" required></label>
                                    <label class="ce-doc-field wide"><span>Observações (opcional)</span><textarea name="observacao" maxlength="1000" placeholder="Informações para localizar este documento"></textarea></label>
                                    <button class="ce-doc-submit" type="submit">⬆ Salvar PDF nesta pasta</button>
                                    <span class="ce-doc-note">Destino: <?= e($empresaAtual['nome']) ?> / <?= e($pastas[$area][0]) ?></span>
                                </form>
                            </details>
                        <?php endif; ?>
                        <?php if (!$usuarioAutenticado): ?><div class="ce-empty">É necessário estar autenticado para consultar documentos.</div><?php endif; ?>

                        <?php if ($usuarioAutenticado): ?>
                            <?php if ($erroDocumento): ?><div class="ce-alert"><?= e($erroDocumento) ?></div><?php endif; ?>
                            <h3 class="ce-doc-heading">Arquivos da pasta (<?= count($documentos) ?>)</h3>
                            <?php if (!$documentos): ?>
                                <div class="ce-empty">Esta pasta ainda não possui PDFs. Use o botão "+ Importar documento" acima para adicionar o primeiro arquivo.</div>
                            <?php else: ?>
                                <div class="ce-table-wrap"><table class="ce-table ce-doc-table">
                                <thead><tr><th>Documento</th><?php if ($area === 'faturas'): ?><th>Instalação</th><th>Competência</th><?php endif; ?><th>Arquivo</th><th>Enviado em</th><th>Ação</th></tr></thead>
                                <tbody><?php foreach ($documentos as $doc): ?>
                                    <tr><td><?= e($doc['titulo']) ?></td>
                                    <?php if ($area === 'faturas'): ?>
                                    <td><?= e($doc['identificacao'] ?: $doc['numero_instalacao'] ?: '—') ?></td>
                                    <td><?= e($doc['competencia']) ?></td>
                                    <?php endif; ?>
                                    <td><?= e($doc['nome_original']) ?> <small>(<?= number_format((int) $doc['tamanho_bytes'] / 1024, 0, ',', '.') ?> KB)</small></td>
                                    <td><?= e($doc['criado_em']) ?></td>
                                    <td><a class="ce-small-link" target="_blank" rel="noopener" href="<?= url('modulos/instalacoes/index.php') ?>?visualizar_documento=<?= (int) $doc['id'] ?>">Abrir ↗</a> &nbsp; <a class="ce-small-link" href="<?= url('modulos/instalacoes/index.php') ?>?baixar_documento=<?= (int) $doc['id'] ?>">Baixar ↓</a></td></tr>
                                <?php endforeach; ?></tbody></table></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php elseif ($area === 'sigilosos'): ?>
                        <div class="ce-empty ce-feature">
                            <span class="ce-feature-icon" aria-hidden="true">🔒</span>
                            <h3>Documentos sigilosos — acesso bloqueado</h3>
                            <p>O upload e o download de documentos pessoais dos proprietários serão ativados após configurar permissões por perfil e auditoria de acesso.</p>
                        </div>
                    <?php else: ?>
                        <div class="ce-empty ce-feature">
                            <h3>Cadastro empresarial</h3>
                            <p>O nome e o logo já vêm do cadastro existente. Os demais campos serão integrados após conferirmos as colunas do banco.</p>
                        </div>
                    <?php endif; ?>
                    <?php if (in_array($area, ['cadastro', 'protocolos'], true)): ?>
                        <h3 class="ce-doc-heading">Documentos desta pasta</h3>
                        <?php if ($sucessoDocumento): ?><div class="ce-alert"><?= e($sucessoDocumento) ?></div><?php endif; ?>
                        <?php if ($usuarioAutenticado && !$erroDocumento): ?>
                            <details class="ce-upload-details">
                                <summary class="ce-action">＋ Importar documento</summary>
                                <form class="ce-doc-form" action="<?= url('modulos/instalacoes/index.php') ?>?empresa_id=<?= $empresaId ?>&amp;area=<?= e($area) ?>" method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="ce_acao" value="enviar_documento">
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['ce_upload_csrf']) ?>">
                                    <input type="hidden" name="empresa_id" value="<?= $empresaId ?>">
                                    <input type="hidden" name="destino_area" value="<?= e($area) ?>">
                                    <label class="ce-doc-field"><span>Título do documento *</span><input name="titulo" maxlength="180" required placeholder="Ex.: Fatura de energia, Cartão CNPJ..."></label>
                                    <?php if ($area === 'faturas'): ?>
                                        <label class="ce-doc-field"><span>Instalação da fatura *</span>
                                            <select name="instalacao_id" required>
                                                <option value="">Selecione a instalação...</option>
                                                <?php foreach ($empresaAtual['instalacoes'] as $inst): ?>
                                                    <option value="<?= (int) $inst['id'] ?>"><?= e($inst['concessionaria'] . ' — ' . ($inst['identificacao'] ?: $inst['numero_instalacao'] ?: 'Sem número')) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                        <label class="ce-doc-field"><span>Competência da fatura *</span><input type="month" name="competencia" required></label>
                                    <?php endif; ?>
                                    <label class="ce-doc-field"><span>Arquivo PDF (máx. 12 MB) *</span><input type="file" name="arquivo_pdf" accept=".pdf,application/pdf" required></label>
                                    <label class="ce-doc-field wide"><span>Observações (opcional)</span><textarea name="observacao" maxlength="1000" placeholder="Informações para localizar este documento"></textarea></label>
                                    <button class="ce-doc-submit" type="submit">⬆ Salvar PDF nesta pasta</button>
                                    <span class="ce-doc-note">Destino: <?= e($empresaAtual['nome']) ?> / <?= e($pastas[$area][0]) ?></span>
                                </form>
                            </details>
                        <?php endif; ?>

                        <?php if ($usuarioAutenticado): ?>
                            <?php if ($erroDocumento): ?><div class="ce-alert"><?= e($erroDocumento) ?></div><?php endif; ?>
                            <h3 class="ce-doc-heading">Arquivos da pasta (<?= count($documentos) ?>)</h3>
                            <?php if (!$documentos): ?>
                                <div class="ce-empty">Esta pasta ainda não possui PDFs. Use o botão "+ Importar documento" acima para adicionar o primeiro arquivo.</div>
                            <?php else: ?>
                                <div class="ce-table-wrap"><table class="ce-table ce-doc-table">
                                <thead><tr><th>Documento</th><?php if ($area === 'faturas'): ?><th>Instalação</th><th>Competência</th><?php endif; ?><th>Arquivo</th><th>Enviado em</th><th>Ação</th></tr></thead>
                                <tbody><?php foreach ($documentos as $doc): ?>
                                    <tr><td><?= e($doc['titulo']) ?></td>
                                    <?php if ($area === 'faturas'): ?>
                                    <td><?= e($doc['identificacao'] ?: $doc['numero_instalacao'] ?: '—') ?></td>
                                    <td><?= e($doc['competencia']) ?></td>
                                    <?php endif; ?>
                                    <td><?= e($doc['nome_original']) ?> <small>(<?= number_format((int) $doc['tamanho_bytes'] / 1024, 0, ',', '.') ?> KB)</small></td>
                                    <td><?= e($doc['criado_em']) ?></td>
                                    <td><a class="ce-small-link" target="_blank" rel="noopener" href="<?= url('modulos/instalacoes/index.php') ?>?visualizar_documento=<?= (int) $doc['id'] ?>">Abrir ↗</a> &nbsp; <a class="ce-small-link" href="<?= url('modulos/instalacoes/index.php') ?>?baixar_documento=<?= (int) $doc['id'] ?>">Baixar ↓</a></td></tr>
                                <?php endforeach; ?></tbody></table></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            </div>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/../../nucleo/layout/rodape.php'; ?>
</div>
<div id="cePdfModal" class="ce-pdf-modal" hidden>
    <div class="ce-pdf-dialog" role="dialog" aria-modal="true" aria-labelledby="ceModalTitulo">
        <div class="ce-modal-bar">
            <strong id="ceModalTitulo">Visualizar documento</strong>
            <button type="button" id="cePdfFechar" class="ce-modal-close">✕ Fechar</button>
        </div>
        <iframe id="ceModalFrame" class="ce-modal-frame" title="Visualização do documento PDF" referrerpolicy="same-origin"></iframe>
    </div>
</div>
<div class="sidebar-backdrop" data-sidebar-close></div>
<script src="<?= url('assets/js/app.js') ?>?v=20260924-2"></script>
<script src="<?= url('assets/js/modulos/instalacoes.js') ?>"></script>
</body>
</html>
