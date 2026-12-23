<?php
/**
 * LINKS DE INTERNET — funcoes e listas do modulo
 * -----------------------------------------------------------------------------
 * Carregado pelas paginas e APIs do modulo, depois de nucleo/iniciar.php.
 * Tabelas: links_internet, links_chamados, links_chamado_movimentacoes
 * (criadas por banco/estrutura.sql).
 */

// Operadoras usadas hoje. O logo fica em assets/img/operadoras/<arquivo>.png (ou .jpg, .svg, .webp).
// Operadora nova: acrescente aqui e coloque o logo na pasta.
const LINKS_OPERADORAS = [
    'Operadora Alfa' => 'alfa',
    'Operadora Beta' => 'beta',
    'Operadora Gama' => 'gama',
    'Delta Fibra' => 'delta',
    'Delta Rádio' => 'delta',
    'Órbita Satélite' => 'orbita',
];

const LINKS_SITUACOES = [
    'ATIVO' => 'Ativo', 'EM_INSTALACAO' => 'Em instalação', 'SUSPENSO' => 'Suspenso', 'CANCELADO' => 'Cancelado',
];
const LINKS_MOTIVOS = [
    'SEM_CONEXAO' => 'Sem conexão', 'LENTIDAO' => 'Lentidão', 'INSTABILIDADE' => 'Instabilidade',
    'MUDANCA_ENDERECO' => 'Mudança de endereço', 'UPGRADE' => 'Upgrade / alteração de plano',
    'FINANCEIRO' => 'Financeiro / fatura', 'CANCELAMENTO' => 'Cancelamento', 'OUTRO' => 'Outro',
];
const LINKS_STATUS_CHAMADO = [
    'ABERTO' => 'Aberto', 'EM_ATENDIMENTO' => 'Em atendimento',
    'AGUARDANDO_OPERADORA' => 'Aguardando operadora', 'RESOLVIDO' => 'Resolvido', 'CANCELADO' => 'Cancelado',
];
const LINKS_STATUS_FECHADOS = ['RESOLVIDO', 'CANCELADO'];

/** Nome amigavel de um codigo (tipo, uso, situacao, motivo, status). */
function linksNome(array $lista, ?string $codigo): string
{
    return $lista[(string) $codigo] ?? (string) $codigo;
}

/** Cor do selo de situacao do link (classes de components.css). */
function linksClasseSituacao(?string $situacao): string
{
    return match ((string) $situacao) {
        'ATIVO' => 'status-green',
        'EM_INSTALACAO' => 'status-blue',
        'SUSPENSO' => 'status-orange',
        default => 'status-red',
    };
}

/** Cor do selo de status do chamado. */
function linksClasseChamado(?string $status): string
{
    return match ((string) $status) {
        'ABERTO' => 'status-blue',
        'EM_ATENDIMENTO', 'AGUARDANDO_OPERADORA' => 'status-orange',
        'RESOLVIDO' => 'status-green',
        default => 'status-red',
    };
}

/** Data e hora "14/12/2026 15:30". */
function linksDataHora(?string $valor): string
{
    $ts = $valor ? strtotime($valor) : false;
    return $ts ? date('d/m/Y H:i', $ts) : '—';
}

/** Token de seguranca dos formularios do modulo. */
function linksCsrf(): string
{
    if (empty($_SESSION['links_csrf'])) {
        $_SESSION['links_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['links_csrf'];
}

/** Recusa o envio se o token nao conferir (formulario antigo ou de outro site). */
function linksExigirCsrf(): void
{
    $enviado = (string) ($_POST['csrf'] ?? '');
    if (empty($_SESSION['links_csrf']) || !hash_equals($_SESSION['links_csrf'], $enviado)) {
        http_response_code(403);
        exit('Sessão do formulário expirada. Volte, atualize a página e tente de novo.');
    }
}

/** Quem fez a acao (login do painel, quando houver). */
function linksUsuario(): string
{
    return (string) ($_SESSION['usuario'] ?? 'Painel');
}

/** Redireciona para uma pagina do modulo. */
function linksIr(string $pagina, array $parametros = []): void
{
    header('Location: ' . url('modulos/links/' . $pagina) . ($parametros ? '?' . http_build_query($parametros) : ''), true, 303);
    exit;
}

/** Le um texto do POST, limitado ao tamanho da coluna. */
function linksTexto(string $campo, int $maximo): ?string
{
    $valor = trim((string) ($_POST[$campo] ?? ''));
    return $valor === '' ? null : mb_substr($valor, 0, $maximo);
}

/** Le a velocidade em Mega (numero inteiro) do POST. */
function linksMega(string $campo): ?int
{
    $valor = preg_replace('/\D/', '', (string) ($_POST[$campo] ?? ''));
    return $valor === '' ? null : min((int) $valor, 1000000);
}

/** Le um valor em reais do POST: aceita "199,90", "1.299,90" ou "199.90". */
function linksReais(string $campo): ?string
{
    $valor = preg_replace('/[^0-9,.]/', '', (string) ($_POST[$campo] ?? ''));
    if ($valor === '') {
        return null;
    }
    if (str_contains($valor, ',')) {
        $valor = str_replace(['.', ','], ['', '.'], $valor);
    }
    return is_numeric($valor) ? number_format(min((float) $valor, 99999999), 2, '.', '') : null;
}

/** 199.9 -> "R$ 199,90" */
function linksMoeda($valor): string
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

/** 500 -> "500 Mega"; 1000 -> "1 Giga" */
function linksVelocidade($mega): string
{
    $mega = (int) $mega;
    return $mega >= 1000 && $mega % 1000 === 0 ? ($mega / 1000) . ' Giga' : $mega . ' Mega';
}

/** Le um codigo do POST e confere se esta na lista. */
function linksCodigo(string $campo, array $lista, ?string $padrao = null): ?string
{
    $valor = strtoupper(trim((string) ($_POST[$campo] ?? '')));
    return array_key_exists($valor, $lista) ? $valor : $padrao;
}

/** Le uma data AAAA-MM-DD do POST. */
function linksData(string $campo): ?string
{
    $valor = trim((string) ($_POST[$campo] ?? ''));
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    return $d && $d->format('Y-m-d') === $valor ? $valor : null;
}

/**
 * Carencia (fidelidade) do contrato: calcula quando termina a partir do inicio + meses.
 * Devolve null se faltar um dos dois; senao estado (em | vencendo | livre), texto e classe do selo.
 * "vencendo" = termina nos proximos LINKS_CARENCIA_AVISO_DIAS dias.
 */
const LINKS_CARENCIA_AVISO_DIAS = 60;

function linksCarencia(?string $inicio, $meses): ?array
{
    $meses = (int) $meses;
    $ini = $inicio ? DateTimeImmutable::createFromFormat('!Y-m-d', substr($inicio, 0, 10)) : false;
    if (!$ini || $meses <= 0) {
        return null;
    }
    $fim = $ini->modify('+' . $meses . ' months');
    $dias = (int) (new DateTimeImmutable('today'))->diff($fim)->format('%r%a');

    if ($dias <= 0) {
        return ['estado' => 'livre', 'classe' => 'ok', 'fim' => $fim, 'dias' => $dias,
            'texto' => 'Livre de carência', 'detalhe' => 'Desde ' . $fim->format('d/m/Y') . ' · pode cancelar ou renegociar sem multa'];
    }
    if ($dias <= LINKS_CARENCIA_AVISO_DIAS) {
        return ['estado' => 'vencendo', 'classe' => 'alerta', 'fim' => $fim, 'dias' => $dias,
            'texto' => 'Carência acaba em ' . $dias . ($dias === 1 ? ' dia' : ' dias'), 'detalhe' => 'Termina em ' . $fim->format('d/m/Y') . ' · hora de negociar'];
    }
    return ['estado' => 'em', 'classe' => 'info', 'fim' => $fim, 'dias' => $dias,
        'texto' => 'Em carência até ' . $fim->format('m/Y'), 'detalhe' => 'Termina em ' . $fim->format('d/m/Y') . ' · cancelar antes gera multa'];
}

/** Nome do arquivo do logo de uma operadora (sem extensao). */
function linksOperadoraArquivo(string $operadora): string
{
    if (isset(LINKS_OPERADORAS[$operadora])) {
        return LINKS_OPERADORAS[$operadora];
    }
    $base = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', mb_strtolower(trim($operadora))) ?: '';
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $base), '-');
}

/** Endereco do logo da operadora, ou null se o arquivo ainda nao foi colocado. */
function linksOperadoraLogo(string $operadora): ?string
{
    $arquivo = linksOperadoraArquivo($operadora);
    foreach (['png', 'svg', 'webp', 'jpg', 'jpeg'] as $extensao) {
        $relativo = 'assets/img/operadoras/' . $arquivo . '.' . $extensao;
        if ($arquivo !== '' && is_file(APP_ROOT . '/' . $relativo)) {
            return url($relativo);
        }
    }
    return null;
}

/** Logo da operadora; sem arquivo, mostra as iniciais num circulo colorido. */
function linksOperadoraMarca(string $operadora, string $tamanho = ''): string
{
    $classe = 'lk-marca' . ($tamanho !== '' ? ' lk-marca-' . $tamanho : '');
    $logo = linksOperadoraLogo($operadora);
    if ($logo) {
        return '<span class="' . $classe . '"><img src="' . e($logo) . '" alt="' . e($operadora) . '" loading="lazy"></span>';
    }
    $palavras = preg_split('/\s+/', trim($operadora)) ?: [];
    $iniciais = count($palavras) >= 2
        ? mb_substr($palavras[0], 0, 1) . mb_substr($palavras[1], 0, 1)
        : mb_substr($palavras[0] ?? '?', 0, 2);
    $iniciais = mb_strtoupper($iniciais);
    $tom = abs(crc32(mb_strtolower($operadora))) % 360;
    return '<span class="' . $classe . ' lk-marca-texto" style="--lk-tom:' . $tom . '">' . e($iniciais) . '</span>';
}

/** Cor da bolinha de situacao (verde, azul, laranja, vermelho). */
function linksPontoSituacao(?string $situacao): string
{
    return match ((string) $situacao) {
        'ATIVO' => 'ok',
        'EM_INSTALACAO' => 'info',
        'SUSPENSO' => 'alerta',
        default => 'erro',
    };
}

