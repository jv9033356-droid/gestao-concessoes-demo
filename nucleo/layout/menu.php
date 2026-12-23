<?php
/**
 * MENU LATERAL
 * -----------------------------------------------------------------------------
 * A variável $activeMenu define qual item aparece selecionado.
 */
?>
<aside class="sidebar" id="sidebar" aria-label="Navegação principal">
    <div class="brand">
        <div class="brand-symbol" aria-hidden="true">
            <span></span><span></span><span></span>
        </div>
        <div>
            <strong>Concessões</strong>
            <small>Gestão que conecta resultados</small>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a class="nav-item" href="<?= url('inicio.php') ?>">
            <span class="nav-icon">◧</span>
            <span>Início</span>
        </a>
        <a class="nav-item <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= url('index.php') ?>">
            <span class="nav-icon">⌂</span>
            <span>Dashboard</span>
        </a>

        <a class="nav-item <?= ($activeMenu ?? '') === 'processos' ? 'active' : '' ?>" href="<?= url('modulos/processos/index.php') ?>">
            <span class="nav-icon">▤</span>
            <span>Processos</span>
        </a>  
        
        <a class="nav-item <?= ($activeMenu ?? '') === 'instalacoes' ? 'active' : '' ?>" href="<?= url('modulos/instalacoes/index.php') ?>">
            <span class="nav-icon">▦</span>
            <span>Instalações e Fornecimentos</span>
        </a>

        <!--
        <a class="nav-item is-disabled" href="#" aria-disabled="true" title="Será implementado em outra etapa">
            <span class="nav-icon">▦</span>
            <span>Concessionárias</span>
        </a>

        <a class="nav-item is-disabled" href="#" aria-disabled="true" title="Será implementado em outra etapa">
            <span class="nav-icon">▧</span>
            <span>Documentos</span>
        </a>

        <a class="nav-item is-disabled" href="#" aria-disabled="true" title="Será implementado em outra etapa">
            <span class="nav-icon">▥</span>
            <span>Relatórios</span>
        </a>

        <a class="nav-item is-disabled" href="#" aria-disabled="true" title="Será implementado em outra etapa">
            <span class="nav-icon">⚙</span>
            <span>Configurações</span>
        </a>
        -->
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-line"></div>
        <p>Infraestrutura hoje.<br>Um futuro melhor amanhã.</p>
        <small>ENERGIA • SANEAMENTO</small>
    </div>
</aside>