<?php
/**
 * INICIALIZACAO COMUM
 * -----------------------------------------------------------------------------
 * Toda pagina e toda API do painel comeca com:
 *
 *     require_once __DIR__ . '/../../nucleo/iniciar.php';   (ajuste os ../)
 *
 * Carrega, nesta ordem: configuracao, funcoes, sessao, login (se ligado) e banco.
 * Para paginas que nao usam banco, defina SEM_BANCO antes do require.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/funcoes.php';

// Endereco base do painel, calculado sozinho (funciona com qualquer nome de pasta).
if (!defined('BASE_URL')) {
    $script = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
    $raiz = str_replace('\\', '/', (string) realpath(APP_ROOT));
    $nome = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    $relativo = ($raiz !== '' && str_starts_with($script, $raiz)) ? substr($script, strlen($raiz)) : '';
    $base = ($relativo !== '' && str_ends_with($nome, $relativo))
        ? substr($nome, 0, strlen($nome) - strlen($relativo))
        : '';
    // Codifica cada parte do caminho (ex.: "Nova pasta" -> "Nova%20pasta").
    $base = implode('/', array_map('rawurlencode', explode('/', rtrim($base, '/'))));
    define('BASE_URL', $base . '/');
}

// Sessao: a mesma para todo o painel (CSRF, login).
if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Login.
if (EXIGIR_LOGIN && !defined('PAGINA_PUBLICA') && PHP_SAPI !== 'cli' && empty($_SESSION['usuario'])) {
    $destino = url('login.php');
    if (str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Login necessario.']);
        exit;
    }
    header('Location: ' . $destino, true, 303);
    exit;
}

if (!defined('SEM_BANCO')) {
    require_once __DIR__ . '/banco.php';
}
