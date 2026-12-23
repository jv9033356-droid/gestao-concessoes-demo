<?php
/**
 * CABEÇALHO HTML COMPARTILHADO (nucleo/layout)
 * -----------------------------------------------------------------------------
 * $pageTitle: título da página.
 * $extraStyles: CSS adicionais específicos de cada tela.
 */
if (!isset($pageTitle)) {
    $pageTitle = 'Painel de Concessionárias';
}

$extraStyles = $extraStyles ?? [];
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0d2d50">
    <meta name="description" content="Painel interno de gestão de processos de energia e saneamento">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <link rel="stylesheet" href="<?= url('assets/css/base.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/layout.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/components.css?v=20260924-2') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/responsive.css?v=demo-1') ?>">

    <?php foreach ($extraStyles as $style): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars(url($style), ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <script>window.APP_BASE = <?= json_encode(url(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>; window.APP_CSRF = <?= json_encode(tokenCsrf()) ?>;</script>
</head>
<body>
