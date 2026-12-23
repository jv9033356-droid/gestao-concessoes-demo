<?php
require_once __DIR__ . '/../nucleo/iniciar.php';
require_once __DIR__ . '/../nucleo/google_calendar.php';

$estado = $_SESSION['google_state'] ?? '';
unset($_SESSION['google_state']);
if (!isset($_GET['code']) || $estado === '' || !hash_equals($estado, (string) ($_GET['state'] ?? ''))) {
    http_response_code(400);
    exit('Autorização do Google inválida. Tente conectar novamente.');
}

try {
    $token = novoClienteGoogle()->fetchAccessTokenWithAuthCode((string) $_GET['code']);
    if (isset($token['error'])) {
        throw new RuntimeException($token['error_description'] ?? $token['error']);
    }
    file_put_contents(GOOGLE_TOKEN_FILE, json_encode($token, JSON_PRETTY_PRINT));
    header('Location: ' . url('index.php?google=conectado'));
    exit;
} catch (Throwable $erro) {
    error_log('Google Agenda - falha ao conectar: ' . $erro->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar com a Google Agenda.');
}
