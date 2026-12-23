<?php
/**
 * API - SALVAR NOVO PROCESSO
 * -----------------------------------------------------------------------------
 * Recebe o POST do formulário, valida os campos, salva anexos, grava o processo
 * no MariaDB e cria a primeira movimentação do histórico.
 */
require_once __DIR__ . '/../../../nucleo/iniciar.php';
require_once __DIR__ . '/../../../nucleo/google_calendar.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('modulos/processos/novo.php'));
    exit;
}
exigirCsrf();

try {

    $empresaId = (int) ($_POST['empresa_id'] ?? 0);

    $concessionaria = strtoupper(
        limparTexto($_POST['concessionaria'] ?? '')
    );

    $unidade = limparTexto(
        $_POST['unidade'] ?? ''
    );

    $numeroInstalacao = limparTexto(
        $_POST['numero_instalacao'] ?? ''
    );

    $titulo = limparTexto($_POST['titulo'] ?? '');
    $tipo = limparTexto($_POST['tipo'] ?? '');
    $dataAbertura = limparTexto($_POST['data_abertura'] ?? '');
    $protocoloNumero = limparTexto($_POST['protocolo_numero'] ?? '');
    $protocoloObservacao = limparTexto($_POST['protocolo_observacao'] ?? '');
    $prazo = limparTexto($_POST['prazo'] ?? '');
    $status = strtoupper(limparTexto($_POST['status'] ?? 'ABERTO'));
    $responsavel = limparTexto($_POST['responsavel'] ?? '');
    $motivo = limparTexto($_POST['motivo'] ?? '');
    $observacoes = limparTexto($_POST['observacoes'] ?? '');

    if ($empresaId <= 0) {
        throw new RuntimeException('Selecione a empresa.');
    }

    // Validação mínima necessária para um processo útil.
    if (!in_array($concessionaria, ['ENERGIA', 'SANEAMENTO'], true)) {
        throw new RuntimeException('Selecione ENERGIA ou SANEAMENTO.');
    }

    if ($unidade === '' || $titulo === '' || $tipo === '' || $dataAbertura === '' || $responsavel === '' || $motivo === '') {
        throw new RuntimeException('Preencha todos os campos obrigatórios.');
    }

    $statusPermitidos = ['ABERTO', 'EM_ANDAMENTO', 'AGUARDANDO_CONCESSIONARIA', 'PENDENTE', 'PARADO', 'CONCLUIDO'];
    if (!in_array($status, $statusPermitidos, true)) {
        $status = 'ABERTO';
    }


    /**
     * GERA O PRÓXIMO CÓDIGO DIRETAMENTE PELO MARIADB
     * Ex.: PROC-000002 -> PROC-000003
     */
    $stmt = $pdo->query("
        SELECT COALESCE(
            MAX(CAST(SUBSTRING(codigo, 6) AS UNSIGNED)),
            0
        ) AS ultimo_numero
        FROM processos
    ");

    $ultimoNumero = (int) $stmt->fetchColumn();

    $id = 'PROC-' . str_pad(
        (string) ($ultimoNumero + 1),
        6,
        '0',
        STR_PAD_LEFT
    );

    // Primeiro salvamos os anexos em uma pasta exclusiva do processo.
    $documentos = salvarUploads($_FILES['documentos'] ?? [], $concessionaria, $id, 'documentos');
    $protocolosArquivos = salvarUploads($_FILES['protocolos'] ?? [], $concessionaria, $id, 'protocolos');

    /* ==========================================================================
   GRAVAÇÃO NO MARIADB
   --------------------------------------------------------------------------
   A partir desta etapa, o processo é gravado diretamente no banco MariaDB.
   ========================================================================== */

$pdo->beginTransaction();

try {

    /* ----------------------------------------------------------------------
    1. VALIDA A EMPRESA
    ---------------------------------------------------------------------- */

    $stmt = $pdo->prepare("
        SELECT
            id,
            nome
        FROM empresas
        WHERE id = ?
        AND ativo = 1
        LIMIT 1
    ");

    $stmt->execute([
        $empresaId
    ]);

    $empresaBanco = $stmt->fetch();

    if (!$empresaBanco) {
        throw new RuntimeException('Empresa não encontrada ou inativa.');
    }

    $empresaId = (int) $empresaBanco['id'];
    $empresaNome = $empresaBanco['nome'];

    /* ----------------------------------------------------------------------
       1. LOCALIZA A CONCESSIONÁRIA
       ---------------------------------------------------------------------- */

    $stmt = $pdo->prepare("
        SELECT id
        FROM concessionarias
        WHERE nome = ?
        LIMIT 1
    ");

    $stmt->execute([$concessionaria]);

    $concessionariaId = $stmt->fetchColumn();

    if (!$concessionariaId) {
        throw new RuntimeException('Concessionária não encontrada no banco.');
    }


    /* ----------------------------------------------------------------------
       2. LOCALIZA OU CADASTRA A UNIDADE / PRÉDIO
       ---------------------------------------------------------------------- */

    $stmt = $pdo->prepare("
        SELECT id
        FROM unidades
        WHERE nome = ?
        LIMIT 1
    ");

    $stmt->execute([$unidade]);

    $unidadeId = $stmt->fetchColumn();

    if (!$unidadeId) {

        $stmt = $pdo->prepare("
            INSERT INTO unidades (nome)
            VALUES (?)
        ");

        $stmt->execute([$unidade]);

        $unidadeId = (int) $pdo->lastInsertId();
    }


    /* ----------------------------------------------------------------------
       3. CADASTRA O PROCESSO
       ---------------------------------------------------------------------- */
        $stmt = $pdo->prepare("
            INSERT INTO processos (
                codigo,
                empresa_id,
                concessionaria_id,
                unidade_id,
                numero_instalacao,
                titulo,
                tipo,
                data_abertura,
                prazo,
                status,
                responsavel,
                motivo,
                observacoes
           ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
        ");

        $stmt->execute([
            $id,
            $empresaId,
            $concessionariaId,
            $unidadeId,
            $numeroInstalacao !== '' ? $numeroInstalacao : null,
            $titulo,
            $tipo,
            $dataAbertura,
            $prazo !== '' ? $prazo : null,
            $status,
            $responsavel,
            $motivo,
            $observacoes !== '' ? $observacoes : null
        ]);
            

    $processoBancoId = (int) $pdo->lastInsertId();


    /* ----------------------------------------------------------------------
       4. CADASTRA O PROTOCOLO INICIAL
       ---------------------------------------------------------------------- */

    $protocoloBancoId = null;

    if (
        $protocoloNumero !== '' ||
        $protocoloObservacao !== '' ||
        !empty($protocolosArquivos)
    ) {

        $stmt = $pdo->prepare("
            INSERT INTO processo_protocolos (
                processo_id,
                numero,
                observacao
            ) VALUES (?, ?, ?)
        ");

        $stmt->execute([
            $processoBancoId,
            $protocoloNumero !== '' ? $protocoloNumero : null,
            $protocoloObservacao !== '' ? $protocoloObservacao : null
        ]);

        $protocoloBancoId = (int) $pdo->lastInsertId();
    }


    /* ----------------------------------------------------------------------
       5. CADASTRA OS DOCUMENTOS GERAIS
       ---------------------------------------------------------------------- */

    $stmtDocumento = $pdo->prepare("
        INSERT INTO processo_documentos (
            processo_id,
            protocolo_id,
            categoria,
            nome_original,
            arquivo,
            tamanho
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($documentos as $arquivo) {

        $stmtDocumento->execute([
            $processoBancoId,
            null,
            'DOCUMENTO',
            $arquivo['nome_original'],
            $arquivo['arquivo'],
            $arquivo['tamanho']
        ]);
    }


    /* ----------------------------------------------------------------------
       6. CADASTRA OS ARQUIVOS DO PROTOCOLO
       ---------------------------------------------------------------------- */

    foreach ($protocolosArquivos as $arquivo) {

        $stmtDocumento->execute([
            $processoBancoId,
            $protocoloBancoId,
            'PROTOCOLO',
            $arquivo['nome_original'],
            $arquivo['arquivo'],
            $arquivo['tamanho']
        ]);
    }


    /* ----------------------------------------------------------------------
       7. REGISTRA A CRIAÇÃO NO HISTÓRICO DO BANCO
       ---------------------------------------------------------------------- */

    $descricaoCriacao =
        'Processo criado para ' .
        $concessionaria .
        ' - ' .
        $unidade .
        '. Status inicial: ' .
        nomeStatus($status) .
        '.';

    $stmt = $pdo->prepare("
        INSERT INTO processo_movimentacoes (
            processo_id,
            tipo,
            descricao,
            usuario,
            status_novo
        ) VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $processoBancoId,
        'CRIACAO',
        $descricaoCriacao,
        $responsavel,
        $status
    ]);


    // Confirma todas as gravações no banco.
    $pdo->commit();

    /**
     * SINCRONIZA O PRAZO COM O GOOGLE CALENDAR
     * -----------------------------------------------------------------------------
     * A sincronização acontece somente depois do commit do banco.
     * Se o Google falhar, o processo continua salvo normalmente.
     */
    if ($prazo !== '') {

        try {

            $tituloGoogle =
                '[' . $concessionaria . '] ' .
                $titulo;

            $descricaoGoogle =
                'Processo: ' . $id . PHP_EOL .
                'Concessionária: ' . $concessionaria . PHP_EOL .
                'Unidade: ' . $unidade . PHP_EOL .
                'Tipo: ' . $tipo . PHP_EOL .
                'Responsável: ' . $responsavel . PHP_EOL .
                'Status: ' . nomeStatus($status);

            $eventoGoogle = criarEventoGoogleCalendar(
                $tituloGoogle,
                $descricaoGoogle,
                $prazo
            );

            $stmt = $pdo->prepare("
                INSERT INTO google_calendar_eventos (
                    processo_id,
                    movimentacao_id,
                    origem,
                    google_event_id,
                    data_evento,
                    sync_status,
                    sincronizado_em
                ) VALUES (
                    ?, NULL, 'PRAZO', ?, ?, 'SINCRONIZADO', NOW()
                )
            ");

            $stmt->execute([
                $processoBancoId,
                $eventoGoogle->getId(),
                $prazo
            ]);

        } catch (Throwable $erroGoogle) {

            /**
             * O processo NÃO deve falhar caso o Google falhe.
             * Registramos no log do PHP para investigar depois.
             */
            error_log(
                'Erro Google Calendar no processo ' .
                $id .
                ': ' .
                $erroGoogle->getMessage()
            );
        }
    }

} catch (Throwable $erroBanco) {

    // Se alguma etapa falhar, desfaz tudo que foi gravado nesta operação.
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw $erroBanco;
}

    header('Location: ' . url('index.php') . '?salvo=' . urlencode($id));
    exit;

} catch (Throwable $erro) {
    header('Location: ' . url('modulos/processos/novo.php') . '?erro=' . urlencode($erro->getMessage()));
    exit;
}
