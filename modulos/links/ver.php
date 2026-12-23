<?php
/**
 * LINKS DE INTERNET — ficha do link
 * -----------------------------------------------------------------------------
 * Cabecalho com o logo da operadora, blocos com o essencial e os chamados.
 * Historico/atualizacao de chamado e abertura de chamado abrem em janelas.
 */

require_once __DIR__ . '/../../nucleo/iniciar.php';
require_once __DIR__ . '/funcoes.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT l.*, e.nome AS empresa, COALESCE(l.endereco, u.nome) AS unidade
    FROM links_internet l
    INNER JOIN empresas e ON e.id = l.empresa_id
    LEFT JOIN unidades u ON u.id = l.unidade_id
    WHERE l.id = ?
    LIMIT 1
');
$stmt->execute([$id]);
$link = $stmt->fetch();
if (!$link) {
    http_response_code(404);
    exit('Link não encontrado.');
}

$stmt = $pdo->prepare("
    SELECT * FROM links_chamados
    WHERE link_id = ?
    ORDER BY (status IN ('RESOLVIDO', 'CANCELADO')), aberto_em DESC, id DESC
");
$stmt->execute([$id]);
$chamados = $stmt->fetchAll();

$movimentacoes = [];
if ($chamados) {
    $ids = array_map(static fn($c) => (int) $c['id'], $chamados);
    $stmt = $pdo->prepare('SELECT * FROM links_chamado_movimentacoes WHERE chamado_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY criado_em DESC, id DESC');
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $mov) {
        $movimentacoes[(int) $mov['chamado_id']][] = $mov;
    }
}

$abertos = count(array_filter($chamados, static fn($c) => !in_array($c['status'], LINKS_STATUS_FECHADOS, true)));
$abrirJanela = (int) ($_GET['chamado'] ?? 0);
$csrf = linksCsrf();
$mensagemOk = ['link' => 'Link salvo.', 'chamado' => 'Chamado aberto.', 'atualizacao' => 'Chamado atualizado.'][(string) ($_GET['ok'] ?? '')] ?? '';


$pageTitle = $link['operadora'] . ' — ' . $link['empresa'];
$activeMenu = 'links';
$extraStyles = ['assets/css/modulos/links.css'];

require __DIR__ . '/../../nucleo/layout/cabecalho.php';
?>

<div class="app-shell">
    <main class="main-content links-page">
        <a class="back-link" href="<?= url('modulos/links/index.php') ?>">← Voltar aos links</a>

        <section class="lk-cabecalho">
            <?= linksOperadoraMarca($link['operadora'], 'xg') ?>
            <div>
                <span class="eyebrow"><?= e($link['empresa']) ?> · <?= e($link['unidade'] ?: 'Unidade não informada') ?></span>
                <h1><?= e($link['operadora']) ?></h1>
                <div class="lk-sub">Link de internet de <?= e($link['empresa']) ?></div>
            </div>
            <div class="lk-cabecalho-acoes">
                <span class="lk-selo <?= e(linksPontoSituacao($link['situacao'])) ?>"><span class="lk-ponto <?= e(linksPontoSituacao($link['situacao'])) ?>"></span><?= e(linksNome(LINKS_SITUACOES, $link['situacao'])) ?></span>
                <a class="lk-btn" href="<?= url('modulos/links/form.php') ?>?id=<?= (int) $link['id'] ?>">Editar</a>
                <button class="lk-btn lk-btn-primario" type="button" data-abrir-janela="janela-novo-chamado">＋ Abrir chamado</button>
            </div>
        </section>

        <?php if ($mensagemOk !== ''): ?><div class="lk-aviso ok"><?= e($mensagemOk) ?></div><?php endif; ?>
        <?php if (!empty($_GET['erro'])): ?><div class="lk-aviso erro"><strong>Não foi possível salvar.</strong> <?= e($_GET['erro']) ?></div><?php endif; ?>

        <section class="lk-blocos">
            <div class="lk-bloco"><small>Endereço</small><strong><?= e($link['unidade'] ?: 'Não informado') ?></strong><span><?= e($link['empresa']) ?></span></div>
            <div class="lk-bloco"><small>Velocidade e fatura</small><strong><?= $link['velocidade_mega'] ? e(linksVelocidade($link['velocidade_mega'])) : 'Velocidade não informada' ?></strong><span><?= $link['valor_mensal'] !== null ? e(linksMoeda($link['valor_mensal'])) . ' por mês' : 'Valor não informado' ?></span></div>
            <?php $carencia = linksCarencia($link['inicio_contrato'] ?? null, $link['carencia_meses'] ?? null); ?>
            <div class="lk-bloco"><small>Contrato e carência</small><strong><?= $carencia ? e($carencia['texto']) : 'Não informada' ?></strong><span><?= $carencia ? e($carencia['detalhe']) : 'Preencha em Editar' ?></span><?php if ($carencia && !empty($link['inicio_contrato'])): ?><span>Início <?= e(date('d/m/Y', strtotime($link['inicio_contrato']))) ?> · <?= (int) $link['carencia_meses'] ?> meses</span><?php endif; ?></div> 
            <div class="lk-bloco"><small>Suporte técnico</small><strong><?php if ($link['suporte_telefone']): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $link['suporte_telefone'])) ?>"><?= e($link['suporte_telefone']) ?></a><?php else: ?>Não informado<?php endif; ?></strong><span>Para abrir chamado na operadora</span></div>
            <div class="lk-bloco"><small>Chamados</small><strong><?= $abertos ? $abertos . ' em aberto' : 'Nenhum em aberto' ?></strong><span><?= count($chamados) ?> no total</span></div>
        </section>

        <?php if (!empty($link['observacoes'])): ?><div class="lk-obs"><?= nl2br(e($link['observacoes'])) ?></div><?php endif; ?>

        <div class="lk-secao-titulo">
            <h2>Chamados</h2>
            <span><?= $abertos ? $abertos . ' em aberto · ' : '' ?><?= count($chamados) ?> no total</span>
        </div>

        <?php if (!$chamados): ?>
            <div class="lk-vazio"><strong>Nenhum chamado</strong>Quando o link der problema, use “Abrir chamado” para registrar o protocolo da operadora.</div>
        <?php endif; ?>

        <div class="lk-chamados">
            <?php foreach ($chamados as $chamado): $cid = (int) $chamado['id']; $fechado = in_array($chamado['status'], LINKS_STATUS_FECHADOS, true); $ultima = $movimentacoes[$cid][0] ?? null; ?>
                <article class="lk-chamado <?= $fechado ? 'fechado' : '' ?>">
                    <span class="lk-selo <?= e(['ABERTO' => 'info', 'EM_ATENDIMENTO' => 'alerta', 'AGUARDANDO_OPERADORA' => 'alerta', 'RESOLVIDO' => 'ok'][$chamado['status']] ?? 'erro') ?>"><?= e(linksNome(LINKS_STATUS_CHAMADO, $chamado['status'])) ?></span>
                    <div class="lk-chamado-info">
                        <strong><?= e(linksNome(LINKS_MOTIVOS, $chamado['motivo'])) ?><?= $chamado['protocolo'] ? ' · ' . e($chamado['protocolo']) : '' ?></strong>
                        <span>Aberto em <?= e(linksDataHora($chamado['aberto_em'])) ?><?= $chamado['prazo'] ? ' · prazo ' . e(dataBr($chamado['prazo'])) : '' ?><?= $chamado['resolvido_em'] ? ' · encerrado ' . e(linksDataHora($chamado['resolvido_em'])) : '' ?></span>
                        <?php if ($ultima): ?><em>Última: <?= e($ultima['descricao']) ?></em><?php endif; ?>
                    </div>
                    <button class="lk-btn" type="button" data-abrir-janela="janela-chamado-<?= $cid ?>"><?= $fechado ? 'Ver histórico' : 'Atualizar' ?></button>
                </article>

                <dialog class="lk-janela" id="janela-chamado-<?= $cid ?>" <?= $abrirJanela === $cid && !empty($_GET['erro']) ? 'data-abrir' : '' ?>>
                    <div class="lk-janela-topo">
                        <div>
                            <h2><?= e(linksNome(LINKS_MOTIVOS, $chamado['motivo'])) ?><?= $chamado['protocolo'] ? ' · ' . e($chamado['protocolo']) : '' ?></h2>
                            <p><?= e($link['operadora']) ?> · aberto em <?= e(linksDataHora($chamado['aberto_em'])) ?><?= $chamado['responsavel'] ? ' · ' . e($chamado['responsavel']) : '' ?></p>
                        </div>
                        <button class="lk-fechar" type="button" data-fechar-janela aria-label="Fechar">×</button>
                    </div>
                    <div class="lk-janela-corpo">
                        <p style="margin:0 0 16px;color:#cbd5e1"><?= nl2br(e($chamado['descricao'])) ?></p>
                        <ul class="lk-linha-tempo">
                            <?php foreach ($movimentacoes[$cid] ?? [] as $mov): ?>
                                <li>
                                    <strong><?= e(linksDataHora($mov['criado_em'])) ?> · <?= e($mov['usuario'] ?: 'Painel') ?><?= $mov['status_novo'] && $mov['status_novo'] !== $mov['status_anterior'] ? ' · ' . e(linksNome(LINKS_STATUS_CHAMADO, $mov['status_novo'])) : '' ?></strong>
                                    <p><?= nl2br(e($mov['descricao'])) ?></p>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <form class="lk-form" action="<?= url('modulos/links/api/atualizar_chamado.php') ?>" method="post">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="chamado_id" value="<?= $cid ?>">
                            <label class="lk-campo"><span>Nova atualização</span><textarea name="descricao" maxlength="5000" required placeholder="Ex.: técnico agendado para amanhã de manhã"></textarea></label>
                            <label class="lk-campo"><span>Status</span>
                                <select name="status">
                                    <?php foreach (LINKS_STATUS_CHAMADO as $codigo => $nome): ?>
                                        <option value="<?= e($codigo) ?>" <?= $chamado['status'] === $codigo ? 'selected' : '' ?>><?= e($nome) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <div class="lk-form-acoes"><button class="lk-btn lk-btn-primario" type="submit">Registrar</button></div>
                        </form>
                    </div>
                </dialog>
            <?php endforeach; ?>
        </div>

        <dialog class="lk-janela" id="janela-novo-chamado" <?= isset($_GET['novo']) ? 'data-abrir' : '' ?>>
            <div class="lk-janela-topo">
                <div>
                    <h2>Abrir chamado</h2>
                    <p><?= e($link['operadora']) ?><?= $link['suporte_telefone'] ? ' · suporte ' . e($link['suporte_telefone']) : '' ?></p>
                </div>
                <button class="lk-fechar" type="button" data-fechar-janela aria-label="Fechar">×</button>
            </div>
            <div class="lk-janela-corpo">
                <form class="lk-form" action="<?= url('modulos/links/api/salvar_chamado.php') ?>" method="post">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="link_id" value="<?= (int) $link['id'] ?>">
                    <div class="lk-form-grade">
                        <label class="lk-campo"><span>Motivo *</span>
                            <select name="motivo" required>
                                <option value="">Selecione</option>
                                <?php foreach (LINKS_MOTIVOS as $codigo => $nome): ?><option value="<?= e($codigo) ?>"><?= e($nome) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                        <label class="lk-campo"><span>Protocolo da operadora</span><input name="protocolo" type="text" maxlength="100"></label>
                        <label class="lk-campo"><span>Aberto em *</span><input name="aberto_em" type="datetime-local" required value="<?= date('Y-m-d\TH:i') ?>"></label>
                        <label class="lk-campo"><span>Prazo da operadora</span><input name="prazo" type="date"></label>
                        <label class="lk-campo inteiro"><span>Responsável</span><input name="responsavel" type="text" maxlength="120" placeholder="Quem está acompanhando"></label>
                        <label class="lk-campo inteiro"><span>O que aconteceu *</span><textarea name="descricao" maxlength="5000" required placeholder="O problema e o que foi pedido à operadora"></textarea></label>
                    </div>
                    <div class="lk-form-acoes">
                        <button class="lk-btn" type="button" data-fechar-janela>Cancelar</button>
                        <button class="lk-btn lk-btn-primario" type="submit">Abrir chamado</button>
                    </div>
                </form>
            </div>
        </dialog>
    </main>
    <?php require __DIR__ . '/../../nucleo/layout/rodape.php'; ?>
</div>
<div class="sidebar-backdrop" data-sidebar-close></div>
<script src="<?= url('assets/js/app.js') ?>"></script>
<script src="<?= url('assets/js/modulos/links.js') ?>"></script>
</body>
</html>
