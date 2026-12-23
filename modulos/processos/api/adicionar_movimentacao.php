<?php
/**
 * API - ADICIONAR MOVIMENTAÇÃO AO PROCESSO
 * -----------------------------------------------------------------------------
 * Registra uma nova atualização no histórico do processo e,
 * opcionalmente, salva um documento PDF vinculado ao processo.
 */

require_once __DIR__ . '/../../../nucleo/iniciar.php';
require_once __DIR__ . '/../../../nucleo/google_calendar.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('modulos/processos/index.php'));
    exit;
}
exigirCsrf();


try {

    /* ======================================================================
       DADOS RECEBIDOS
       ====================================================================== */

    $processoId = limparTexto(
        $_POST['processo_id'] ?? ''
    );

    $tipo = strtoupper(
        limparTexto($_POST['tipo'] ?? '')
    );

    $descricao = limparTexto(
        $_POST['descricao'] ?? ''
    );

    $dataRetorno = limparTexto(
        $_POST['data_retorno'] ?? ''
    );

    $novoProtocolo = limparTexto(
    $_POST['novo_protocolo'] ?? ''
    );

    $atualizarPrazo = isset($_POST['atualizar_prazo']);

    $novoStatus = strtoupper(
        limparTexto($_POST['novo_status'] ?? '')
    );


    /* ======================================================================
       VALIDAÇÕES
       ====================================================================== */

    if ($processoId === '') {
        throw new RuntimeException('Processo não informado.');
    }

    if ($tipo === '') {
        throw new RuntimeException('Selecione o tipo da atualização.');
    }

    if ($descricao === '') {
        throw new RuntimeException('Informe a descrição da atualização.');
    }


    $tiposPermitidos = [
        'ATENDIMENTO_PRESENCIAL',
        'CONTATO_CONCESSIONARIA',
        'PROTOCOLO',
        'RETORNO',
        'DOCUMENTO',
        'OBSERVACAO'
    ];

    if (!in_array($tipo, $tiposPermitidos, true)) {
        throw new RuntimeException('Tipo de atualização inválido.');
    }


    /* ======================================================================
       LOCALIZA O PROCESSO
       ====================================================================== */

    $stmt = $pdo->prepare("
       SELECT
            p.id,
            p.codigo,
            p.status,
            c.nome AS concessionaria
        FROM processos p

        INNER JOIN concessionarias c
            ON c.id = p.concessionaria_id

        WHERE p.codigo = ?

        LIMIT 1
    ");

    $stmt->execute([$processoId]);

    $processoBanco = $stmt->fetch();

    if (!$processoBanco) {
        throw new RuntimeException('Processo não encontrado.');
    }


    $processoBancoId = (int) $processoBanco['id'];
    $concessionaria = $processoBanco['concessionaria'];
    $statusAtual = $processoBanco['status'];


    /* ======================================================================
       MONTA A DESCRIÇÃO QUE APARECERÁ NO HISTÓRICO
       ====================================================================== */

    $descricaoHistorico = $descricao;

    if ($dataRetorno !== '') {

        $dataRetornoFormatada = date(
            'd/m/Y',
            strtotime($dataRetorno)
        );

        $descricaoHistorico .=
            ' Próximo retorno / compromisso: ' .
            $dataRetornoFormatada .
            '.';
    }


    /* ======================================================================
       SALVA O ARQUIVO, SE INFORMADO
       ====================================================================== */

    $documentos = [];

    if (
        isset($_FILES['arquivo']) &&
        !empty($_FILES['arquivo']['name'][0])
    ) {

        $documentos = salvarUploads(
            $_FILES['arquivo'],
            $concessionaria,
            $processoId,
            'documentos'
        );
    }


    /* ======================================================================
       GRAVAÇÃO NO MARIADB
       ====================================================================== */

    $pdo->beginTransaction();

    try {

        /* ------------------------------------------------------------------
           1. REGISTRA A MOVIMENTAÇÃO
           ------------------------------------------------------------------ */

       $stmt = $pdo->prepare("
            INSERT INTO processo_movimentacoes (
                processo_id,
                tipo,
                descricao,
                usuario,
                data_retorno
            ) VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $processoBancoId,
            $tipo,
            $descricaoHistorico,
            $_SESSION['usuario'],
            $dataRetorno !== '' ? $dataRetorno : null
        ]);

        $movimentacaoBancoId = (int) $pdo->lastInsertId();

        /* NOVO PROTOCOLO */
        if ($tipo === 'PROTOCOLO' && $novoProtocolo !== '') {

            $stmt = $pdo->prepare("
                INSERT INTO processo_protocolos (
                    processo_id,
                    numero,
                    observacao
                ) VALUES (?, ?, ?)
            ");

            $stmt->execute([
                $processoBancoId,
                $novoProtocolo,
                $descricao
            ]);
        }


        /* ATUALIZA PRAZO PRINCIPAL */
        if ($atualizarPrazo && $dataRetorno !== '') {

            $stmt = $pdo->prepare("
                UPDATE processos
                SET prazo = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $dataRetorno,
                $processoBancoId
            ]);
        }


        /* ATUALIZA STATUS */
        if ($novoStatus !== '' && $novoStatus !== $statusAtual) {

            $statusPermitidos = [
                'ABERTO',
                'EM_ANDAMENTO',
                'AGUARDANDO_CONCESSIONARIA',
                'PENDENTE',
                'PARADO',
                'CONCLUIDO'
            ];

            if (!in_array($novoStatus, $statusPermitidos, true)) {
                throw new RuntimeException('Status inválido.');
            }

            $stmt = $pdo->prepare("
                UPDATE processos
                SET status = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $novoStatus,
                $processoBancoId
            ]);
        }


        /* ------------------------------------------------------------------
           2. CADASTRA O DOCUMENTO, SE EXISTIR
           ------------------------------------------------------------------ */

        if (!empty($documentos)) {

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
        }


        /* ------------------------------------------------------------------
           3. ATUALIZA A DATA DE ALTERAÇÃO DO PROCESSO
           ------------------------------------------------------------------ */

        $stmt = $pdo->prepare("
            UPDATE processos
            SET atualizado_em = CURRENT_TIMESTAMP
            WHERE id = ?
        ");

        $stmt->execute([
            $processoBancoId
        ]);


        /* ------------------------------------------------------------------
           4. CONFIRMA
           ------------------------------------------------------------------ */

        $pdo->commit();

        /* ======================================================================
        SINCRONIZA COM O GOOGLE CALENDAR
        ====================================================================== */

        if ($dataRetorno !== '') {

            // O retorno corresponde à movimentação recém-criada.
            // Sua falha não deve impedir a sincronização do prazo principal.
            try {
                $tituloGoogle = '[' . $concessionaria . '] Retorno - ' . $processoId;
                $descricaoGoogle =
                    'Processo: ' . $processoId . PHP_EOL .
                    'Tipo da atualização: ' . $tipo . PHP_EOL .
                    'Descrição: ' . $descricao;

                $eventoGoogle = criarEventoGoogleCalendar(
                    $tituloGoogle,
                    $descricaoGoogle,
                    $dataRetorno
                );

                $stmt = $pdo->prepare("
                    INSERT INTO google_calendar_eventos (
                        processo_id, movimentacao_id, origem,
                        google_event_id, data_evento, sync_status, sincronizado_em
                    ) VALUES (?, ?, 'RETORNO', ?, ?, 'SINCRONIZADO', NOW())
                ");
                $stmt->execute([
                    $processoBancoId,
                    $movimentacaoBancoId,
                    $eventoGoogle->getId(),
                    $dataRetorno
                ]);
            } catch (Throwable $erroGoogleRetorno) {
                error_log(
                    'Erro Google Calendar RETORNO no processo ' .
                    $processoId . ': ' . $erroGoogleRetorno->getMessage()
                );
            }

            if ($atualizarPrazo) {
                // Mantém UM vínculo de PRAZO ativo por processo.
                // Se ainda não houver vínculo, cria o evento que faltava.
                try {
                    $stmt = $pdo->prepare("
                        SELECT id, google_event_id
                        FROM google_calendar_eventos
                        WHERE processo_id = ?
                          AND origem = 'PRAZO'
                          AND sync_status = 'SINCRONIZADO'
                        ORDER BY id DESC
                        LIMIT 1
                    ");
                    $stmt->execute([$processoBancoId]);
                    $prazoGoogle = $stmt->fetch(PDO::FETCH_ASSOC);

                    $tituloPrazo = '[' . $concessionaria . '] Prazo - ' . $processoId;
                    $descricaoPrazo =
                        'Prazo principal atualizado pelo sistema.' . PHP_EOL .
                        'Processo: ' . $processoId . PHP_EOL .
                        'Motivo da atualização: ' . $descricao;

                    if ($prazoGoogle && !empty($prazoGoogle['google_event_id'])) {
                        atualizarEventoGoogleCalendar(
                            $prazoGoogle['google_event_id'],
                            $tituloPrazo,
                            $descricaoPrazo,
                            $dataRetorno
                        );

                        $stmt = $pdo->prepare("
                            UPDATE google_calendar_eventos
                            SET data_evento = ?,
                                sync_status = 'SINCRONIZADO',
                                sincronizado_em = NOW()
                            WHERE id = ?
                        ");
                        $stmt->execute([$dataRetorno, $prazoGoogle['id']]);
                    } else {
                        // Antes de usar este fallback em um processo real,
                        // conferir que não há evento PRAZO órfão na agenda.
                        $novoPrazoGoogle = criarEventoGoogleCalendar(
                            $tituloPrazo,
                            $descricaoPrazo,
                            $dataRetorno
                        );

                        $stmt = $pdo->prepare("
                            INSERT INTO google_calendar_eventos (
                                processo_id, movimentacao_id, origem,
                                google_event_id, data_evento, sync_status, sincronizado_em
                            ) VALUES (?, NULL, 'PRAZO', ?, ?, 'SINCRONIZADO', NOW())
                        ");
                        $stmt->execute([
                            $processoBancoId,
                            $novoPrazoGoogle->getId(),
                            $dataRetorno
                        ]);
                    }
                } catch (Throwable $erroGooglePrazo) {
                    error_log(
                        'Erro Google Calendar PRAZO no processo ' .
                        $processoId . ': ' . $erroGooglePrazo->getMessage()
                    );
                }
            }
        }

    } catch (Throwable $erroBanco) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $erroBanco;
    }


    /* ======================================================================
       VOLTA PARA O MESMO PROCESSO
       ====================================================================== */

    header(
        'Location: ' . url('modulos/processos/ver.php') . '?id=' .
        urlencode($processoId) .
        '&atualizacao_salva=1'
    );

    exit;


} catch (Throwable $erro) {

    $processoId = $processoId ?? '';

    header(
        'Location: ' . url('modulos/processos/ver.php') . '?id=' .
        urlencode($processoId) .
        '&erro=' .
        urlencode($erro->getMessage())
    );

    exit;
}