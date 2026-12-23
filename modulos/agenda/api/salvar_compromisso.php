<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../nucleo/iniciar.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
    exit;
}
exigirCsrf();

$data = trim((string) ($_POST['data'] ?? ''));
$descricao = trim((string) ($_POST['descricao'] ?? ''));

$dataValida = DateTimeImmutable::createFromFormat('!Y-m-d', $data);

if (
    !$dataValida ||
    $dataValida->format('Y-m-d') !== $data ||
    $descricao === '' ||
    strlen($descricao) > 8000
) {
    http_response_code(422);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Informe uma data válida e uma descrição de até 2000 caracteres.'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO agenda_compromissos
            (data_compromisso, descricao)
        VALUES
            (:data, :descricao)
    ");

    $stmt->execute([
        ':data' => $data,
        ':descricao' => $descricao
    ]);

    echo json_encode([
        'sucesso' => true,
        'id' => (int) $pdo->lastInsertId(),
        'mensagem' => 'Compromisso salvo com sucesso.'
    ]);

} catch (Throwable $erro) {
    error_log('Erro ao salvar compromisso: ' . $erro->getMessage());

    http_response_code(500);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Não foi possível salvar o compromisso.'
    ]);
}
