<?php
/**
 * BARRA SUPERIOR
 * -----------------------------------------------------------------------------
 * Por enquanto a busca ainda é visual; vamos ligá-la depois que tivermos mais
 * processos reais para testar filtros e pesquisa.
 */
?>
<header class="topbar">
    <button class="icon-button mobile-menu-button" type="button" data-sidebar-open aria-label="Abrir menu">
        ☰
    </button>

    <div class="topbar-search">
        <span class="search-icon" aria-hidden="true">⌕</span>
        <input type="search" placeholder="Buscar processos, documentos, protocolos..." disabled>
    </div>

    <div class="topbar-actions">
        <button class="icon-button notification-button" type="button" disabled aria-label="Notificações">
            ♢
            <span class="notification-badge">0</span>
        </button>

        <div class="user-box">
            <div class="avatar"><?= e(mb_strtoupper(mb_substr((string) $_SESSION['usuario'], 0, 1))) ?></div>
            <div class="user-copy">
                <strong><?= e($_SESSION['usuario']) ?></strong>
                <small><a href="<?= url('login.php?sair=1') ?>">Sair</a></small>
            </div>
        </div>
    </div>
</header>
