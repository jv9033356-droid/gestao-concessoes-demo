<?php
/**
 * TELA DE CADASTRO DE NOVO PROCESSO
 * -----------------------------------------------------------------------------
 * Esta página só apresenta o formulário. A gravação acontece separadamente em
 * api/salvar.php, mantendo interface e processamento desacoplados.
 */
require_once __DIR__ . '/../../nucleo/iniciar.php';

/* --------------------------------------------------------------------------
   EMPRESAS ATIVAS
   -------------------------------------------------------------------------- */

$stmtEmpresas = $pdo->query("
    SELECT
        id,
        nome
    FROM empresas
    WHERE ativo = 1
    ORDER BY nome
");

$empresas = $stmtEmpresas->fetchAll();

$pageTitle = 'Novo Processo';
$activeMenu = 'processos';
$extraStyles = ['assets/css/forms.css'];

require __DIR__ . '/../../nucleo/layout/cabecalho.php';
require __DIR__ . '/../../nucleo/layout/menu.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../../nucleo/layout/topo.php'; ?>

    <main class="main-content">
        <section class="page-heading">
            <div>
                <a class="back-link" href="<?= url('index.php') ?>">← Voltar ao dashboard</a>
                <span class="eyebrow">CADASTRO</span>
                <h1>Novo processo</h1>
                <p>Registre a solicitação, protocolo e documentos para acompanhar todo o histórico no painel.</p>
            </div>
        </section>

        <?php if (!empty($_GET['erro'])): ?>
            <div class="alert alert-danger"><strong>Não foi possível salvar.</strong><span><?= e($_GET['erro']) ?></span></div>
        <?php endif; ?>

        <form class="process-form" action="<?= url('modulos/processos/api/salvar.php') ?>" method="post" enctype="multipart/form-data">
            <?= campoCsrf() ?>
            <section class="form-card">
                <div class="form-card-header"><span class="step-number">1</span><div><h2>Identificação do processo</h2><p>Defina concessionária, prédio e assunto.</p></div></div>

                <div class="form-grid three-columns">
                    <label class="form-field">
                        <span>Empresa *</span>

                        <select name="empresa_id" required>
                            <option value="">Selecione</option>

                            <?php foreach ($empresas as $empresa): ?>
                                <option value="<?= (int) $empresa['id'] ?>">
                                    <?= e($empresa['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="form-field">
                        <span>Concessionária *</span>
                        <select name="concessionaria" required>
                            <option value="">Selecione</option>
                            <option value="ENERGIA">ENERGIA</option>
                            <option value="SANEAMENTO">SANEAMENTO</option>
                        </select>
                    </label>

                    <label class="form-field">
                        <span>Unidade / prédio *</span>
                        <input name="unidade" type="text" maxlength="120" required placeholder="Ex.: Matriz, Filial Norte, Depósito">
                    </label>

                    <label class="form-field">
                        <span>Número da instalação / fornecimento</span>
                        <input
                            name="numero_instalacao"
                            type="text"
                            maxlength="50"
                            placeholder="Ex.: 000000001"
                        >
                    </label>

                    <label class="form-field">
                        <span>Data de abertura *</span>
                        <input name="data_abertura" type="date" value="<?= date('Y-m-d') ?>" required>
                    </label>

                    <label class="form-field span-two">
                        <span>Título / identificação *</span>
                        <input name="titulo" type="text" maxlength="160" required placeholder="Ex.: Aumento de carga - Matriz">
                    </label>

                    <label class="form-field">
                        <span>Tipo da solicitação *</span>

                        <input
                            name="tipo"
                            type="text"
                            maxlength="120"
                            required
                            placeholder="Ex.: Aumento de carga, ligação nova, troca de medidor..."
                        >
                    </label>
                 
                </div>
            </section>

            <section class="form-card">
                <div class="form-card-header"><span class="step-number">2</span><div><h2>Protocolo e acompanhamento</h2><p>Cadastre as informações usadas para cobrar e acompanhar a concessionária.</p></div></div>

                <div class="form-grid three-columns">
                    <label class="form-field">
                        <span>Número do protocolo</span>
                        <input name="protocolo_numero" type="text" maxlength="100" placeholder="Ex.: DEMO-00001">
                    </label>

                    <label class="form-field">
                        <span>Prazo / previsão</span>
                        <input name="prazo" type="date">
                    </label>

                    <label class="form-field">
                        <span>Status inicial *</span>
                        <select name="status" required>
                            <option value="ABERTO">Aberto</option>
                            <option value="EM_ANDAMENTO">Em andamento</option>
                            <option value="AGUARDANDO_CONCESSIONARIA">Aguardando concessionária</option>
                            <option value="PENDENTE">Pendente</option>
                            <option value="PARADO">Parado</option>
                            <option value="CONCLUIDO">Concluído</option>
                        </select>
                    </label>

                    <label class="form-field span-three">
                        <span>Responsável interno *</span>
                        <input name="responsavel" type="text" maxlength="120" required placeholder="Nome de quem está acompanhando">
                    </label>

                    <!-- ==============================================================
                        ANOTAÇÃO DO PROTOCOLO
                        ----------------------------------------------------------------
                        Campo livre para registrar informações que não estão no arquivo:
                        nome do atendente, orientação recebida, prazo informado,
                        canal do atendimento, observações da ligação etc.
                        ============================================================== -->
                    <label class="form-field span-three">
                        <span>Anotação do protocolo</span>

                        <textarea
                            name="protocolo_observacao"
                            rows="4"
                            maxlength="2000"
                            placeholder="Ex.: Atendimento realizado por telefone. Atendente informou prazo de 5 dias úteis para análise e orientou retornar após 27/09."
                        ></textarea>

                        <small>
                            Use este campo quando precisar registrar informações do atendimento além do número do protocolo.
                        </small>
                    </label>
                </div>
            </section>

            <section class="form-card">
                <div class="form-card-header"><span class="step-number">3</span><div><h2>Descrição</h2><p>Explique por que o processo foi aberto e o que precisa ser resolvido.</p></div></div>

                <div class="form-grid">
                    <label class="form-field">
                        <span>Motivo / descrição *</span>
                        <textarea name="motivo" rows="6" maxlength="3000" required placeholder="Descreva a situação, o pedido feito à concessionária e o objetivo do processo."></textarea>
                    </label>

                    <label class="form-field">
                        <span>Observações internas</span>
                        <textarea name="observacoes" rows="4" maxlength="2000" placeholder="Informações adicionais para o acompanhamento interno."></textarea>
                    </label>
                </div>
            </section>

            <section class="form-card">
                <div class="form-card-header"><span class="step-number">4</span><div><h2>Documentos e protocolo</h2><p>Você pode anexar PDFs, imagens e arquivos de escritório de até 10 MB cada.</p></div></div>

                <div class="upload-grid">
                    <label class="upload-box">
                        <span class="upload-icon">＋</span>
                        <strong>Documentos do processo</strong>
                        <small>Conta, requerimento, projeto, foto, planilha...</small>
                        <input type="file" name="documentos[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                        <span class="file-feedback" data-file-feedback>Nenhum arquivo selecionado</span>
                    </label>

                    <label class="upload-box">
                        <span class="upload-icon">#</span>
                        <strong>Comprovante / arquivo do protocolo</strong>
                        <small>PDF, print ou documento recebido da concessionária.</small>
                        <input type="file" name="protocolos[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                        <span class="file-feedback" data-file-feedback>Nenhum arquivo selecionado</span>
                    </label>
                </div>
            </section>

            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= url('index.php') ?>">Cancelar</a>
                <button class="btn btn-primary" type="submit">Salvar processo</button>
            </div>
        </form>
    </main>

    <?php require __DIR__ . '/../../nucleo/layout/rodape.php'; ?>
</div>

<div class="sidebar-backdrop" data-sidebar-close></div>
<script src="<?= url('assets/js/app.js') ?>"></script>
<script src="<?= url('assets/js/novo_processo.js') ?>"></script>
</body>
</html>
