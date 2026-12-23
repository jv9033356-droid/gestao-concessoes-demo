<?php
/**
 * FUNÇÕES COMPARTILHADAS
 * -----------------------------------------------------------------------------
 * Centraliza funções reutilizadas pela interface, formatação de status/datas
 * e tratamento seguro de uploads.
 */

require_once __DIR__ . '/config.php';

/**
 * Endereco de qualquer arquivo do painel, a partir da raiz do projeto.
 * Ex.: url('modulos/processos/ver.php?id=PROC-000001'), url('assets/css/base.css').
 * Funciona em qualquer pasta (raiz ou modulos/...), sem ../ no HTML.
 */
function url(string $caminho = ''): string
{
    $base = defined('BASE_URL') ? BASE_URL : '/';
    return $base . ltrim($caminho, '/');
}

/** Endereco do logo de uma empresa (caminho gravado em empresas.logo). */
function logoUrl(?string $caminho): string
{
    $caminho = trim((string) $caminho);
    if ($caminho === '' || preg_match('#^(https?:)?//#i', $caminho)) {
        return $caminho;
    }
    // Logos gravados em uploads/ passam pela entrega protegida; os demais pelo url().
    return str_starts_with(ltrim($caminho, '/'), 'uploads/') ? arquivoUrl(ltrim($caminho, '/')) : url($caminho);
}

/**
 * Endereco de um documento salvo em uploads/ (o caminho gravado no banco).
 * A pasta uploads/ e bloqueada; o documento abre por nucleo/arquivo.php.
 */
function arquivoUrl(?string $caminhoGravado): string
{
    return url('nucleo/arquivo.php?caminho=' . rawurlencode((string) $caminhoGravado));
}

/** Limpa uma string recebida do formulário. */
function limparTexto(?string $valor): string
{
    return trim((string) $valor);
}

/** Escapa texto antes de exibir no HTML (a unica funcao de escape do painel). */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Traduz códigos internos de status para nomes amigáveis. */
function nomeStatus(string $status): string
{
    $mapa = [
        'ABERTO' => 'Aberto',
        'EM_ANDAMENTO' => 'Em andamento',
        'AGUARDANDO_CONCESSIONARIA' => 'Aguardando concessionária',
        'PENDENTE' => 'Pendente',
        'PARADO' => 'Parado',
        'CONCLUIDO' => 'Concluído',
    ];

    return $mapa[$status] ?? $status;
}

/** Classe CSS usada para colorir o status. */
function classeStatus(string $status): string
{
    return match ($status) {
        'CONCLUIDO' => 'status-green',
        'PARADO', 'PENDENTE' => 'status-red',
        'AGUARDANDO_CONCESSIONARIA' => 'status-orange',
        default => 'status-blue',
    };
}

/** Formata uma data YYYY-MM-DD para DD/MM/YYYY. */
function dataBr(?string $data): string
{
    if (!$data) {
        return '—';
    }

    $partes = explode('-', $data);
    return count($partes) === 3 ? ($partes[2] . '/' . $partes[1] . '/' . $partes[0]) : $data;
}

/** Calcula a situação textual de um prazo em relação à data atual. */
function resumoPrazo(?string $prazo): array
{
    if (!$prazo) {
        return ['texto' => 'Sem prazo', 'classe' => 'deadline-neutral'];
    }

    try {
        $hoje = new DateTimeImmutable('today');
        $dataPrazo = new DateTimeImmutable($prazo);
        $dias = (int) $hoje->diff($dataPrazo)->format('%r%a');
    } catch (Throwable) {
        return ['texto' => 'Prazo inválido', 'classe' => 'deadline-neutral'];
    }

    if ($dias < 0) {
        return ['texto' => 'Vencido há ' . abs($dias) . ' dia(s)', 'classe' => 'deadline-danger'];
    }

    if ($dias === 0) {
        return ['texto' => 'Vence hoje', 'classe' => 'deadline-danger'];
    }

    if ($dias <= 5) {
        return ['texto' => 'Em ' . $dias . ' dia(s)', 'classe' => 'deadline-warning'];
    }

    return ['texto' => 'Em ' . $dias . ' dia(s)', 'classe' => 'deadline-neutral'];
}

/** Normaliza a estrutura de $_FILES quando o campo aceita múltiplos arquivos. */
function normalizarArquivos(array $files): array
{
    if (!isset($files['name'])) {
        return [];
    }

    // Campo simples: converte para a mesma estrutura usada pelos múltiplos.
    if (!is_array($files['name'])) {
        return [[
            'name' => $files['name'],
            'type' => $files['type'] ?? '',
            'tmp_name' => $files['tmp_name'] ?? '',
            'error' => $files['error'] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'] ?? 0,
        ]];
    }

    $resultado = [];
    foreach ($files['name'] as $indice => $nome) {
        $resultado[] = [
            'name' => $nome,
            'type' => $files['type'][$indice] ?? '',
            'tmp_name' => $files['tmp_name'][$indice] ?? '',
            'error' => $files['error'][$indice] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'][$indice] ?? 0,
        ];
    }

    return $resultado;
}

/**
 * Salva arquivos enviados e devolve os metadados usados para registro no banco.
 * Extensões aceitas: PDF, imagens e documentos comuns de escritório.
 */
function salvarUploads(array $files, string $concessionaria, string $processoId, string $categoria): array
{
    $permitidas = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
    $arquivosSalvos = [];
    $arquivos = normalizarArquivos($files);

    $pastaConcessionaria = strtolower($concessionaria) === 'saneamento' ? 'saneamento' : 'energia';
    $pastaRelativa = 'uploads/' . $pastaConcessionaria . '/' . $processoId . '/' . $categoria;
    $pastaAbsoluta = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $pastaRelativa);

    if (!is_dir($pastaAbsoluta)) {
        mkdir($pastaAbsoluta, 0775, true);
    }

    foreach ($arquivos as $arquivo) {
        if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if (($arquivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Falha ao receber o arquivo "' . ($arquivo['name'] ?? 'sem nome') . '".');
        }

        if ((int) ($arquivo['size'] ?? 0) > MAX_UPLOAD_BYTES) {
            throw new RuntimeException('O arquivo "' . ($arquivo['name'] ?? '') . '" excede 10 MB.');
        }

        $nomeOriginal = basename((string) ($arquivo['name'] ?? 'arquivo'));
        $extensao = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));

        if (!in_array($extensao, $permitidas, true)) {
            throw new RuntimeException('Formato não permitido em "' . $nomeOriginal . '".');
        }

        $nomeGerado = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extensao;
        $destino = $pastaAbsoluta . DIRECTORY_SEPARATOR . $nomeGerado;

        if (!move_uploaded_file((string) $arquivo['tmp_name'], $destino)) {
            throw new RuntimeException('Não foi possível salvar "' . $nomeOriginal . '".');
        }

        $arquivosSalvos[] = [
            'nome_original' => $nomeOriginal,
            'arquivo' => $pastaRelativa . '/' . $nomeGerado,
            'categoria' => $categoria,
            'tamanho' => (int) $arquivo['size'],
            'enviado_em' => date('c'),
        ];
    }

    return $arquivosSalvos;
}

function logoConcessionaria(?string $concessionaria): string
{
    $nome = strtoupper(trim((string) $concessionaria));

    return match ($nome) {
        'ENERGIA' => url('assets/img/dashboard/energia-logo.svg'),
        'SANEAMENTO' => url('assets/img/dashboard/saneamento-logo.svg'),
        default => url('assets/img/dashboard/energia-logo.svg'),
    };
}

/** Token de segurança dos formulários (CSRF). */
function tokenCsrf(): string
{
    return $_SESSION['csrf_painel'] ??= bin2hex(random_bytes(32));
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(tokenCsrf()) . '">';
}

function exigirCsrf(): void
{
    if (!hash_equals((string) ($_SESSION['csrf_painel'] ?? '-'), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Sessão do formulário expirada. Volte, atualize a página e tente de novo.');
    }
}
