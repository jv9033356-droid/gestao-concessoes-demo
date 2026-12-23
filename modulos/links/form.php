<?php
/**
 * LINKS DE INTERNET — cadastro e edicao
 * -----------------------------------------------------------------------------
 * form.php          -> novo link
 * form.php?id=12    -> editar o link 12
 */

require_once __DIR__ . '/../../nucleo/iniciar.php';
require_once __DIR__ . '/funcoes.php';

$id = (int) ($_GET['id'] ?? 0);
$link = [
    'id' => 0, 'empresa_id' => (int) ($_GET['empresa_id'] ?? 0), 'unidade_id' => null, 'operadora' => '',
    'situacao' => 'ATIVO', 'velocidade_mega' => '', 'valor_mensal' => '', 'suporte_telefone' => '', 'observacoes' => '',
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM links_internet WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $encontrado = $stmt->fetch();
    if (!$encontrado) {
        http_response_code(404);
        exit('Link não encontrado.');
    }
    $link = array_merge($link, $encontrado);
}

$editando = $id > 0;
$pageTitle = $editando ? 'Editar link' : 'Novo link';
$activeMenu = 'links';
$extraStyles = ['assets/css/modulos/links.css'];

$empresas = $pdo->query('SELECT id, nome FROM empresas WHERE ativo = 1 ORDER BY nome')->fetchAll();
$unidades = $pdo->query('SELECT id, nome FROM unidades WHERE ativo = 1 ORDER BY nome')->fetchAll();
$operadoraOutra = $link['operadora'] !== '' && !isset(LINKS_OPERADORAS[$link['operadora']]);

$v = static fn(string $campo): string => e($link[$campo] ?? '');

require __DIR__ . '/../../nucleo/layout/cabecalho.php';
require __DIR__ . '/../../nucleo/layout/menu.php';
$voltarUrl = $editando ? url('modulos/links/ver.php') . '?id=' . $id : url('modulos/links/index.php');
?>
<div class="app-shell">
    <?php require __DIR__ . '/../../nucleo/layout/topo.php'; ?>
    <main class="main-content links-page">
        <a class="back-link" href="<?= $voltarUrl ?>">← <?= $editando ? 'Voltar ao link' : 'Voltar aos links' ?></a>
        <section class="lk-cabecalho">
            <div>
                <span class="eyebrow">CADASTRO</span>
                <h1><?= $editando ? 'Editar link' : 'Novo link de internet' ?></h1>
                <div class="lk-sub">Qual operadora atende qual empresa e endereço.</div>
            </div>
        </section>

        <?php if (!empty($_GET['erro'])): ?><div class="lk-aviso erro"><strong>Não foi possível salvar.</strong> <?= e($_GET['erro']) ?></div><?php endif; ?>

        <form class="lk-form" action="<?= url('modulos/links/api/salvar_link.php') ?>" method="post">
            <input type="hidden" name="csrf" value="<?= e(linksCsrf()) ?>">
            <input type="hidden" name="id" value="<?= (int) $link['id'] ?>">

            <section class="lk-painel">
                <h2>Operadora *</h2>
                <p>Escolha a operadora do link.</p>
                <div class="lk-operadoras">
                    <?php foreach (LINKS_OPERADORAS as $nome => $arquivo): ?>
                        <div class="lk-operadora-opcao">
                            <input type="radio" name="operadora" id="op-<?= e(md5($nome)) ?>" value="<?= e($nome) ?>" required <?= $link['operadora'] === $nome ? 'checked' : '' ?>>
                            <label for="op-<?= e(md5($nome)) ?>"><?= linksOperadoraMarca($nome, 'g') ?><?= e($nome) ?></label>
                        </div>
                    <?php endforeach; ?>
                    <div class="lk-operadora-opcao">
                        <input type="radio" name="operadora" id="op-outra" value="OUTRA" <?= $operadoraOutra ? 'checked' : '' ?>>
                        <label for="op-outra"><span class="lk-marca lk-marca-g lk-marca-texto" style="--lk-tom:215">+</span>Outra</label>
                    </div>
                </div>
                <label class="lk-campo" id="campo-operadora-outra" style="margin-top:14px;max-width:360px" <?= $operadoraOutra ? '' : 'hidden' ?>>
                    <span>Nome da operadora</span>
                    <input name="operadora_outra" type="text" maxlength="80" value="<?= $operadoraOutra ? $v('operadora') : '' ?>">
                </label>
            </section>

            <section class="lk-painel">
                <h2>Onde fica</h2>
                <p>Empresa e endereço atendidos por este link.</p>
                <div class="lk-form-grade tres">
                    <label class="lk-campo"><span>Empresa *</span>
                        <select name="empresa_id" required>
                            <option value="">Selecione</option>
                            <?php foreach ($empresas as $empresa): ?>
                                <option value="<?= (int) $empresa['id'] ?>" <?= (int) $link['empresa_id'] === (int) $empresa['id'] ? 'selected' : '' ?>><?= e($empresa['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="lk-campo"><span>Endereço</span>
                        <input name="endereco" type="text" maxlength="200" value="<?= $v('endereco') ?>" placeholder="Ex.: Rua Exemplo, 100">
                    </label>
                    <label class="lk-campo"><span>Situação *</span>
                        <select name="situacao" required>
                            <?php foreach (LINKS_SITUACOES as $codigo => $nome): ?>
                                <option value="<?= e($codigo) ?>" <?= $link['situacao'] === $codigo ? 'selected' : '' ?>><?= e($nome) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </section>

            <section class="lk-painel">
                <h2>Opcional</h2>
                <p>Pode deixar em branco e preencher depois.</p>
                <div class="lk-form-grade">
                    <label class="lk-campo"><span>Velocidade (Mega)</span><input name="velocidade_mega" type="text" inputmode="numeric" maxlength="7" value="<?= $v('velocidade_mega') ?>" placeholder="Ex.: 500"></label>
                    <label class="lk-campo"><span>Valor da fatura por mês (R$)</span><input name="valor_mensal" type="text" inputmode="decimal" maxlength="14" value="<?= $link['valor_mensal'] !== '' && $link['valor_mensal'] !== null ? e(number_format((float) $link['valor_mensal'], 2, ',', '.')) : '' ?>" placeholder="Ex.: 199,90"></label>
                    <label class="lk-campo"><span>Início do contrato</span><input name="inicio_contrato" type="date" value="<?= e(substr((string) ($link['inicio_contrato'] ?? ''), 0, 10)) ?>"></label>
                    <label class="lk-campo"><span>Carência / fidelidade (meses)</span><input name="carencia_meses" type="text" inputmode="numeric" maxlength="3" value="<?= $v('carencia_meses') ?>" placeholder="Ex.: 12, 24 ou 36"></label>     
                    <label class="lk-campo"><span>Telefone do suporte técnico</span><input name="suporte_telefone" type="text" maxlength="40" value="<?= $v('suporte_telefone') ?>" placeholder="Número para ligar quando o link cai"></label>
                    <label class="lk-campo"><span>Observações</span><textarea name="observacoes" maxlength="5000" placeholder="Qualquer anotação sobre este link"><?= $v('observacoes') ?></textarea></label>
                </div>
            </section>

            <div class="lk-form-acoes">
                <a class="lk-btn" href="<?= $voltarUrl ?>">Cancelar</a>
                <button class="lk-btn lk-btn-primario" type="submit"><?= $editando ? 'Salvar alterações' : 'Cadastrar link' ?></button>
            </div>
        </form>
    </main>
    <?php require __DIR__ . '/../../nucleo/layout/rodape.php'; ?>
</div>
<div class="sidebar-backdrop" data-sidebar-close></div>
<script src="<?= url('assets/js/app.js') ?>"></script>
<script>
    // "Outra" mostra o campo com o nome da operadora.
    document.querySelectorAll('input[name="operadora"]').forEach(function (r) {
        r.addEventListener('change', function () {
            var outra = document.getElementById('op-outra').checked;
            var campo = document.getElementById('campo-operadora-outra');
            campo.hidden = !outra;
            campo.querySelector('input').required = outra;
        });
    });
</script>
<script src="<?= url('assets/js/modulos/links.js') ?>"></script>
</body>
</html>
