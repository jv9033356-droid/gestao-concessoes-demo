<?php
/**
 * ENTREGA DE DOCUMENTOS DOS PROCESSOS
 * -----------------------------------------------------------------------------
 * A pasta uploads/ e bloqueada para o navegador. Os documentos so abrem por aqui:
 *     nucleo/arquivo.php?caminho=uploads/energia/PROC-000003/documentos/arquivo.pdf
 * Valida que o arquivo esta dentro de uploads/ e respeita o login (quando ligado).
 */

define('SEM_BANCO', true);
require_once __DIR__ . '/iniciar.php';

$caminho = (string) ($_GET['caminho'] ?? '');
$raiz = realpath(UPLOAD_DIR);
$arquivo = $caminho !== '' ? realpath(APP_ROOT . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $caminho)) : false;

if (!$raiz || !$arquivo || !is_file($arquivo) || !str_starts_with($arquivo, $raiz . DIRECTORY_SEPARATOR)) {
    http_response_code(404);
    exit('Arquivo nao encontrado.');
}

$tipos = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
];
$extensao = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));
$visualizavel = in_array($extensao, ['pdf', 'jpg', 'jpeg', 'png'], true);
$nome = preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($arquivo));

header('Content-Type: ' . ($tipos[$extensao] ?? 'application/octet-stream'));
header('Content-Disposition: ' . ($visualizavel ? 'inline' : 'attachment') . '; filename="' . $nome . '"');
header('Content-Length: ' . filesize($arquivo));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0');
readfile($arquivo);
