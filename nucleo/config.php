<?php
/**
 * CONFIGURAÇÃO
 * -----------------------------------------------------------------------------
 * As credenciais vêm do arquivo .env, que não é versionado.
 * Use o .env.example como modelo.
 */
if (defined('APP_ROOT')) {
    return;
}

date_default_timezone_set('America/Sao_Paulo');

define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . '/uploads');
define('DOCUMENTOS_DIR', APP_ROOT . '/privado');
define('MAX_UPLOAD_BYTES', 10 * 1024 * 1024);

$arquivoEnv = APP_ROOT . '/.env';
$env = is_file($arquivoEnv) ? parse_ini_file($arquivoEnv, false, INI_SCANNER_RAW) : false;
if (!$env) {
    http_response_code(500);
    exit('Configure o arquivo .env a partir do .env.example.');
}

define('DB_HOST', $env['DB_HOST'] ?? '127.0.0.1');
define('DB_PORTA', $env['DB_PORT'] ?? '3306');
define('DB_NOME', $env['DB_NAME'] ?? '');
define('DB_USUARIO', $env['DB_USER'] ?? '');
define('DB_SENHA', $env['DB_PASS'] ?? '');

define('EXIGIR_LOGIN', true);

// Google Agenda (opcional). Vazio = integração desligada.
define('GOOGLE_CLIENT_ID', $env['GOOGLE_CLIENT_ID'] ?? '');
define('GOOGLE_CLIENT_SECRET', $env['GOOGLE_CLIENT_SECRET'] ?? '');
define('GOOGLE_REDIRECT_URI', $env['GOOGLE_REDIRECT_URI'] ?? '');
define('GOOGLE_TOKEN_FILE', DOCUMENTOS_DIR . '/google_token.json');
