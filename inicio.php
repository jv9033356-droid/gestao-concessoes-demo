<?php
/**
 * TELA INICIAL — escolha da area
 * -----------------------------------------------------------------------------
 * Primeira tela ao abrir o painel (ver DirectoryIndex no .htaccess da raiz).
 *   Agua e Luz         -> index.php (dashboard Saneamento / Energia)
 *   Links de internet  -> modulos/links/index.php
 */

define('SEM_BANCO', true);
require_once __DIR__ . '/nucleo/iniciar.php';
require_once __DIR__ . '/modulos/links/funcoes.php';

// Logos das operadoras (uma vez cada, mesmo que duas usem o mesmo arquivo).
$logosOperadoras = [];
foreach (array_keys(LINKS_OPERADORAS) as $operadora) {
    $logo = linksOperadoraLogo($operadora);
    if ($logo !== null) {
        $logosOperadoras[$logo] = $operadora;
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#06182b">
    <title>Concessões — Início</title>
    <link rel="stylesheet" href="<?= url('assets/css/base.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/inicio.css') ?>">
</head>
<body class="inicio">
    <main class="inicio-conteudo">
        <header class="inicio-topo">
            <span class="inicio-marca"><i></i><i></i><i></i></span>
            <div>
                <strong>Concessões</strong>
                <small>Gestão que conecta resultados</small>
            </div>
        </header>

        <h1>O que você quer acessar?</h1>

        <nav class="inicio-opcoes">
            <a class="inicio-card inicio-agua" href="<?= url('index.php') ?>">
                <span class="inicio-fundo" style="background-image:url('<?= url('assets/img/inicio/fundo-agua-luz.jpg') ?>')"></span>
                <span class="inicio-logos inicio-logos-op inicio-logos-concess">
                    <img src="<?= url('assets/img/inicio/saneamento-logo.svg') ?>" alt="Saneamento">
                    <img src="<?= url('assets/img/inicio/energia-logo.svg') ?>" alt="Energia">
                </span>
                <span class="inicio-texto">
                    <small>SANEAMENTO · ENERGIA</small>
                    <strong>Água e Luz</strong>
                    <span>Processos, instalações e documentos das concessionárias.</span>
                </span>
                <span class="inicio-entrar">Entrar →</span>
            </a>

            <a class="inicio-card inicio-links" href="<?= url('modulos/links/index.php') ?>">
                <span class="inicio-fundo" style="background-image:url('<?= url('assets/img/links/fundo-links.jpg') ?>')"></span>
                <span class="inicio-logos inicio-logos-op">
                    <?php foreach ($logosOperadoras as $logo => $operadora): ?>
                        <img src="<?= e($logo) ?>" alt="<?= e($operadora) ?>">
                    <?php endforeach; ?>
                </span>
                <span class="inicio-texto">
                    <small>OPERADORAS DE INTERNET</small>
                    <strong>Links de internet</strong>
                    <span>Links por empresa e endereço, faturas e chamados.</span>
                </span>
                <span class="inicio-entrar">Entrar →</span>
            </a>
        </nav>
    </main>
</body>
</html>
