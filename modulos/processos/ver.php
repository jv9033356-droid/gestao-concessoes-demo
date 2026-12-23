<?php
/**
 * DETALHE DE UM PROCESSO
 * -----------------------------------------------------------------------------
 * Exibe os dados completos de um processo armazenado no MariaDB, incluindo
 * protocolo, documentos, histórico e alteração de status.
 */
require_once __DIR__ . '/../../nucleo/iniciar.php';

/* ==========================================================================
   CARREGA O PROCESSO DIRETAMENTE DO MARIADB
   ========================================================================== */

$id = limparTexto($_GET['id'] ?? '');


/* --------------------------------------------------------------------------
   1. DADOS PRINCIPAIS DO PROCESSO
   -------------------------------------------------------------------------- */

$stmt = $pdo->prepare("
    SELECT
        p.id AS banco_id,
        p.codigo AS id,
        c.nome AS concessionaria,
        u.nome AS unidade,
        p.numero_instalacao,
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

    INNER JOIN concessionarias c
        ON c.id = p.concessionaria_id

    INNER JOIN unidades u
        ON u.id = p.unidade_id

    WHERE p.codigo = ?

    LIMIT 1
");

$stmt->execute([$id]);

$processo = $stmt->fetch();

if (!$processo) {
    http_response_code(404);
    exit('Processo não encontrado.');
}


/* --------------------------------------------------------------------------
   2. PROTOCOLO INICIAL
   -------------------------------------------------------------------------- */

$stmt = $pdo->prepare("
    SELECT
        id,
        numero,
        observacao
    FROM processo_protocolos
    WHERE processo_id = ?
    ORDER BY id DESC
    LIMIT 1
");

$stmt->execute([$processo['banco_id']]);

$protocolo = $stmt->fetch();

$processo['protocolo_numero'] = $protocolo['numero'] ?? '';
$processo['protocolo_observacao'] = $protocolo['observacao'] ?? '';


/* --------------------------------------------------------------------------
   3. DOCUMENTOS DO PROCESSO
   -------------------------------------------------------------------------- */

$stmt = $pdo->prepare("
    SELECT
        nome_original,
        arquivo,
        tamanho,
        enviado_em
    FROM processo_documentos
    WHERE processo_id = ?
      AND categoria = 'DOCUMENTO'
    ORDER BY id DESC
");

$stmt->execute([$processo['banco_id']]);

$processo['documentos'] = $stmt->fetchAll();


/* --------------------------------------------------------------------------
   4. ARQUIVOS DE PROTOCOLO
   -------------------------------------------------------------------------- */

$stmt = $pdo->prepare("
    SELECT
        nome_original,
        arquivo,
        tamanho,
        enviado_em
    FROM processo_documentos
    WHERE processo_id = ?
      AND categoria = 'PROTOCOLO'
    ORDER BY id DESC
");

$stmt->execute([$processo['banco_id']]);

$processo['protocolos_arquivos'] = $stmt->fetchAll();


/* --------------------------------------------------------------------------
   5. HISTÓRICO / MOVIMENTAÇÕES
   -------------------------------------------------------------------------- */

$stmt = $pdo->prepare("
    SELECT
        tipo,
        descricao,
        usuario,
        status_anterior,
        status_novo,
        criado_em
    FROM processo_movimentacoes
    WHERE processo_id = ?
    ORDER BY criado_em DESC, id DESC
");

$stmt->execute([$processo['banco_id']]);

$movimentacoes = $stmt->fetchAll();

$pageTitle = $processo['id'] . ' - ' . $processo['titulo'];
$activeMenu = 'processos';
$extraStyles = ['assets/css/forms.css'];

require __DIR__ . '/../../nucleo/layout/cabecalho.php';
require __DIR__ . '/../../nucleo/layout/menu.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../../nucleo/layout/topo.php'; ?>
    <main class="main-content process-page">
        <section class="page-heading detail-heading">
            <div>
                <a class="back-link" href="<?= url('modulos/processos/index.php') ?>">← Voltar aos processos</a>
                <span class="eyebrow"><?= e($processo['concessionaria']) ?> • <?= e($processo['unidade']) ?></span>
                <h1><?= e($processo['titulo']) ?></h1>
                <p><?= e($processo['id']) ?> • Protocolo <?= e($processo['protocolo_numero'] ?: 'não informado') ?></p>
            </div>
            <div class="process-status-actions">

                <span class="status-pill status-pill-large <?= e(classeStatus($processo['status'])) ?>">
                    <?= e(nomeStatus($processo['status'])) ?>
                </span>

                <button type="button" class="status-change-button" data-update-open>
                    + Nova atualização
                </button>

                <button type="button" class="status-change-button" data-status-open>
                    Alterar status
                </button>

             </div>
        </section>

        <section class="detail-grid">
            <article class="form-card">
                <div class="form-card-header"><div><h2>Visão geral</h2><p>Dados gravados no cadastro.</p></div></div>
                <dl class="detail-list">
                    <div><dt>Concessionária</dt><dd><?= e($processo['concessionaria']) ?></dd></div>
                    <div><dt>Unidade / prédio</dt><dd><?= e($processo['unidade']) ?></dd></div>
                    <div>
                        <dt>Número da instalação / fornecimento</dt>
                        <dd><?= e($processo['numero_instalacao'] ?: 'Não informado') ?></dd>
                    </div>
                    <div><dt>Tipo</dt><dd><?= e($processo['tipo']) ?></dd></div>
                    <div><dt>Responsável</dt><dd><?= e($processo['responsavel']) ?></dd></div>
                    <div><dt>Data de abertura</dt><dd><?= e(dataBr($processo['data_abertura'])) ?></dd></div>
                    <div><dt>Prazo</dt><dd><?= e(dataBr($processo['prazo'] ?? '')) ?></dd></div>
                </dl>

                <!-- ==============================================================
                DADOS DO PROTOCOLO
                Mostra o número e a anotação registrada no cadastro.
                ============================================================== -->
            <div class="detail-text">
                <strong>Protocolo</strong>

                <p>
                    Número:
                    <?= e($processo['protocolo_numero'] ?: 'Não informado') ?>
                </p>

                <?php if (!empty($processo['protocolo_observacao'])): ?>
                    <p>
                        <strong>Anotação:</strong><br>
                        <?= nl2br(e($processo['protocolo_observacao'])) ?>
                    </p>
                <?php endif; ?>
            </div>

                <div class="detail-text"><strong>Motivo / descrição</strong><p><?= nl2br(e($processo['motivo'])) ?></p></div>
                <?php if (!empty($processo['observacoes'])): ?><div class="detail-text"><strong>Observações internas</strong><p><?= nl2br(e($processo['observacoes'])) ?></p></div><?php endif; ?>
            </article>

            <article class="form-card">
                <div class="form-card-header"><div><h2>Arquivos</h2><p>Documentos vinculados ao processo.</p></div></div>

                <div class="file-section">
                    <h3>Documentos</h3>
                    <?php if (empty($processo['documentos'])): ?><p class="muted">Nenhum documento anexado.</p><?php else: ?>
                       <?php foreach ($processo['documentos'] as $arquivo): $extensao = strtolower(pathinfo($arquivo['arquivo'], PATHINFO_EXTENSION)); $podeVisualizar = in_array($extensao, ['pdf', 'jpg', 'jpeg', 'png'], true); ?><a class="file-row <?= $podeVisualizar ? 'arquivo-preview' : '' ?>" href="<?= e(arquivoUrl($arquivo['arquivo'])) ?>" <?= $podeVisualizar ? 'data-preview="' . e(arquivoUrl($arquivo['arquivo'])) . '"' : 'target="_blank" rel="noopener"' ?> data-nome="<?= e($arquivo['nome_original']) ?>"><span>▧</span><div><strong><?= e($arquivo['nome_original']) ?></strong><small><?= $podeVisualizar ? 'Visualizar arquivo' : 'Abrir arquivo' ?></small></div></a><?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="file-section">
                    <h3>Arquivos do protocolo</h3>
                    <?php if (empty($processo['protocolos_arquivos'])): ?><p class="muted">Nenhum comprovante de protocolo anexado.</p><?php else: ?>
                      <?php foreach ($processo['protocolos_arquivos'] as $arquivo): $extensao = strtolower(pathinfo($arquivo['arquivo'], PATHINFO_EXTENSION)); $podeVisualizar = in_array($extensao, ['pdf', 'jpg', 'jpeg', 'png'], true); ?><a class="file-row <?= $podeVisualizar ? 'arquivo-preview' : '' ?>" href="<?= e(arquivoUrl($arquivo['arquivo'])) ?>" <?= $podeVisualizar ? 'data-preview="' . e(arquivoUrl($arquivo['arquivo'])) . '"' : 'target="_blank" rel="noopener"' ?> data-nome="<?= e($arquivo['nome_original']) ?>"><span>#</span><div><strong><?= e($arquivo['nome_original']) ?></strong><small><?= $podeVisualizar ? 'Visualizar arquivo' : 'Abrir arquivo' ?></small></div></a><?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </article>
        </section>

        <article class="form-card timeline-card">
            <div class="form-card-header"><div><h2>Histórico</h2><p>Movimentações registradas automaticamente.</p></div></div>
            <div class="timeline">
                <?php foreach ($movimentacoes as $mov): ?>
                    <div class="timeline-item"><span class="timeline-dot"></span><div><strong><?= e($mov['descricao']) ?></strong><p><?= e($mov['usuario']) ?> • <?= e(date('d/m/Y H:i', strtotime($mov['criado_em']))) ?></p></div></div>
                <?php endforeach; ?>
            </div>
        </article>
    </main>
        <!-- ==============================================================
            MODAL - ALTERAÇÃO DE STATUS
            Só aparece quando o usuário clicar em "Alterar status".
            ============================================================== -->
        <dialog class="status-modal" id="statusModal">

            <form action="<?= url('modulos/processos/api/alterar_status.php') ?>" method="post">

                <!-- Identifica qual processo será alterado -->
                <?= campoCsrf() ?>
                <input type="hidden" name="processo_id" value="<?= e($processo['id']) ?>">

                <div class="status-modal-header">
                    <div>
                        <h2>Alterar status</h2>
                        <p>Status atual: <?= e(nomeStatus($processo['status'])) ?></p>
                    </div>

                    <button type="button" class="status-modal-close" data-status-close>
                        ×
                    </button>
                </div>

                <div class="form-field">
                    <span>Novo status *</span>

                    <select name="novo_status" required>
                        <option value="">Selecione</option>
                        <option value="ABERTO">Aberto</option>
                        <option value="EM_ANDAMENTO">Em andamento</option>
                        <option value="AGUARDANDO_CONCESSIONARIA">Aguardando concessionária</option>
                        <option value="PENDENTE">Pendente</option>
                        <option value="PARADO">Parado</option>
                        <option value="CONCLUIDO">Concluído</option>
                    </select>
                </div>

                <div class="form-field">
                    <span>Descrição / motivo *</span>

                    <textarea
                        name="observacao_status"
                        rows="5"
                        maxlength="2000"
                        required
                        placeholder="Descreva o que foi feito, por que o processo foi pausado ou o motivo da conclusão."
                    ></textarea>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-status-close>
                        Cancelar
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Confirmar alteração
                    </button>
                </div>

            </form>

        </dialog>

        <!-- ==============================================================
        MODAL - NOVA ATUALIZAÇÃO / MOVIMENTAÇÃO
        ============================================================== -->

    <dialog class="status-modal" id="updateModal">

        <form
            action="<?= url('modulos/processos/api/adicionar_movimentacao.php') ?>"
            method="post"
            enctype="multipart/form-data"
        >

            <?= campoCsrf() ?>
            <input
                type="hidden"
                name="processo_id"
                value="<?= e($processo['id']) ?>"
            >

            <div class="status-modal-header">

                <div>
                    <h2>Nova atualização</h2>
                    <p><?= e($processo['id']) ?></p>
                </div>

                <button
                    type="button"
                    class="status-modal-close"
                    data-update-close
                >
                    ×
                </button>

            </div>


            <div class="form-field">

                <span>Tipo da atualização *</span>

                <select name="tipo" required>

                    <option value="">Selecione</option>

                    <option value="ATENDIMENTO_PRESENCIAL">
                        Atendimento presencial
                    </option>

                    <option value="CONTATO_CONCESSIONARIA">
                        Contato com concessionária
                    </option>

                    <option value="PROTOCOLO">
                        Novo protocolo
                    </option>

                    <option value="RETORNO">
                        Retorno / acompanhamento
                    </option>

                    <option value="DOCUMENTO">
                        Documento recebido
                    </option>

                    <option value="OBSERVACAO">
                        Observação
                    </option>

                </select>

            </div>

            <div class="form-field">
                <span>Novo protocolo</span>

                <input
                    type="text"
                    name="novo_protocolo"
                    maxlength="100"
                    placeholder="Digite o novo protocolo"
                >
            </div>


            <div class="form-field">

                <span>Descrição da atualização *</span>

                <textarea
                    name="descricao"
                    rows="6"
                    maxlength="3000"
                    required
                    placeholder="Descreva o atendimento, retorno, contato realizado ou nova informação do processo."
                ></textarea>

            </div>


            <div class="form-field">

                <span>Próximo retorno / compromisso</span>

                <input
                    type="date"
                    name="data_retorno"
                >

            </div>

            <div class="form-field">
                <label>
                    <input
                        type="checkbox"
                        name="atualizar_prazo"
                        value="1"
                    >

                    Atualizar também o prazo principal do processo
                </label>
            </div>

            <div class="form-field">

            <span>Status após atualização</span>

            <select name="novo_status">
                <option value="">Manter status atual</option>
                <option value="ABERTO">Aberto</option>
                <option value="EM_ANDAMENTO">Em andamento</option>
                <option value="AGUARDANDO_CONCESSIONARIA">Aguardando concessionária</option>
                <option value="PENDENTE">Pendente</option>
                <option value="PARADO">Parado</option>
                <option value="CONCLUIDO">Concluído</option>
            </select>

        </div>


            <div class="form-field">

                <span>Anexar documento</span>

             <label class="custom-file-upload">
                <span class="custom-file-button">Selecionar arquivo</span>
                <span class="custom-file-name">Nenhum arquivo selecionado</span>

                <input
                    type="file"
                    name="arquivo[]"
                    accept=".pdf,application/pdf"
                    hidden
                >
            </label>

                <small>
                    Opcional. Utilize para comprovantes, agendamentos ou documentos recebidos.
                </small>

            </div>


            <div class="form-actions">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-update-close
                >
                    Cancelar
                </button>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Salvar atualização
                </button>

            </div>

        </form>

    </dialog>

    <?php require __DIR__ . '/../../nucleo/layout/rodape.php'; ?>
</div>
<div class="sidebar-backdrop" data-sidebar-close></div>
<script src="<?= url('assets/js/app.js') ?>"></script>
<!-- Visualizador interno de PDF e imagens -->
<script src="<?= url('assets/js/visualizador_arquivos.js') ?>"></script>
<!-- Controle do modal de alteração de status -->
<script src="<?= url('assets/js/status_modal.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const modal = document.getElementById('updateModal');
    const abrir = document.querySelector('[data-update-open]');
    const fechar = document.querySelectorAll('[data-update-close]');

    if (!modal || !abrir) {
        return;
    }

    abrir.addEventListener('click', function () {
        modal.showModal();
    });

    fechar.forEach(function (botao) {
        botao.addEventListener('click', function () {
            modal.close();
        });
    });

});
</script>
</body>
</html>
