<?php
/**
 * API - ALTERAR STATUS DO PROCESSO
 * -----------------------------------------------------------------------------
 * Recebe o novo status e a justificativa informada no modal.
 *
 * Responsabilidades:
 * 1. Validar os dados recebidos;
 * 2. Localizar o processo no MariaDB;
 * 3. Alterar o status;
 * 4. Atualizar a data de modificação;
 * 5. Registrar a mudança no histórico;
 * 6. Voltar para a tela do processo.
 */

require_once __DIR__ . '/../../../nucleo/iniciar.php';
require_once __DIR__ . '/../../../nucleo/google_calendar.php';


/* ==========================================================================
   PERMITE SOMENTE ENVIO VIA POST
   ========================================================================== */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('modulos/processos/index.php'));
    exit;
}
exigirCsrf();


/* ==========================================================================
   PROCESSAMENTO
   ========================================================================== */

try {

    // ID do processo que será alterado.
    $processoId = limparTexto(
        $_POST['processo_id'] ?? ''
    );

    // Novo status selecionado no modal.
    $novoStatus = strtoupper(
        limparTexto($_POST['novo_status'] ?? '')
    );

    // Motivo / descrição obrigatória da alteração.
    $observacaoStatus = limparTexto(
        $_POST['observacao_status'] ?? ''
    );


    /* ----------------------------------------------------------------------
       VALIDAÇÕES
       ---------------------------------------------------------------------- */

    if ($processoId === '') {
        throw new RuntimeException('Processo não informado.');
    }

    if ($novoStatus === '') {
        throw new RuntimeException('Selecione o novo status.');
    }

    if ($observacaoStatus === '') {
        throw new RuntimeException('Informe o motivo da alteração.');
    }


    // Lista oficial de status permitidos no sistema.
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


   /* ==========================================================================
   ALTERAÇÃO DE STATUS NO MARIADB
   ========================================================================== */

$pdo->beginTransaction();

try {

    /* ----------------------------------------------------------------------
       1. LOCALIZA O PROCESSO PELO CÓDIGO
       ---------------------------------------------------------------------- */

    $stmt = $pdo->prepare("
        SELECT
            id,
            status
        FROM processos
        WHERE codigo = ?
        LIMIT 1
    ");

    $stmt->execute([$processoId]);

    $processoBanco = $stmt->fetch();

    if (!$processoBanco) {
        throw new RuntimeException('Processo não encontrado.');
    }

    $processoBancoId = (int) $processoBanco['id'];
    $statusAnterior = $processoBanco['status'];


    /* ----------------------------------------------------------------------
       2. ATUALIZA O STATUS
       ---------------------------------------------------------------------- */

    $stmt = $pdo->prepare("
        UPDATE processos
        SET
            status = ?,
            atualizado_em = CURRENT_TIMESTAMP
        WHERE id = ?
    ");

    $stmt->execute([
        $novoStatus,
        $processoBancoId
    ]);


    /* ----------------------------------------------------------------------
       3. MONTA A DESCRIÇÃO DO HISTÓRICO
       ---------------------------------------------------------------------- */

    $descricaoHistorico =
        'Status alterado de ' .
        nomeStatus($statusAnterior) .
        ' para ' .
        nomeStatus($novoStatus) .
        '. Motivo: ' .
        $observacaoStatus;


    /* ----------------------------------------------------------------------
       4. REGISTRA A MOVIMENTAÇÃO NO BANCO
       ---------------------------------------------------------------------- */

    $stmt = $pdo->prepare("
        INSERT INTO processo_movimentacoes (
            processo_id,
            tipo,
            descricao,
            usuario,
            status_anterior,
            status_novo
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $processoBancoId,
        'ALTERACAO_STATUS',
        $descricaoHistorico,
        $_SESSION['usuario'],
        $statusAnterior,
        $novoStatus
    ]);


    /* ----------------------------------------------------------------------
       5. CONFIRMA AS ALTERAÇÕES
       ---------------------------------------------------------------------- */

    $pdo->commit();

    /* ==========================================================================
    REMOVE COMPROMISSOS FUTUROS DO GOOGLE QUANDO O PROCESSO FOR CONCLUÍDO
    ========================================================================== */

    if ($novoStatus === 'CONCLUIDO') {

        try {

            $stmt = $pdo->prepare("
                SELECT
                    id,
                    google_event_id
                FROM google_calendar_eventos
                WHERE processo_id = ?
                AND data_evento >= CURDATE()
                AND sync_status = 'SINCRONIZADO'
            ");

            $stmt->execute([
                $processoBancoId
            ]);

            $eventosGoogle = $stmt->fetchAll();

            foreach ($eventosGoogle as $eventoGoogle) {

                try {

                    excluirEventoGoogleCalendar(
                        $eventoGoogle['google_event_id']
                    );

                    $stmtUpdate = $pdo->prepare("
                        UPDATE google_calendar_eventos
                        SET
                            sync_status = 'REMOVIDO',
                            sincronizado_em = NOW()
                        WHERE id = ?
                    ");

                    $stmtUpdate->execute([
                        $eventoGoogle['id']
                    ]);

                } catch (Throwable $erroEvento) {

                    error_log(
                        'Erro ao remover evento Google ' .
                        $eventoGoogle['google_event_id'] .
                        ': ' .
                        $erroEvento->getMessage()
                    );
                }
            }

        } catch (Throwable $erroGoogle) {

            error_log(
                'Erro ao encerrar eventos Google do processo ' .
                $processoId .
                ': ' .
                $erroGoogle->getMessage()
            );
        }
    }

} catch (Throwable $erroBanco) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw $erroBanco;
}


    /* ----------------------------------------------------------------------
       RETORNA PARA O PROCESSO
       ---------------------------------------------------------------------- */

    header(
        'Location: ' . url('modulos/processos/ver.php') . '?id=' .
        urlencode($processoId) .
        '&status_atualizado=1'
    );

    exit;


} catch (Throwable $erro) {

    /*
     * Em caso de erro, volta para o processo e envia a mensagem
     * pela URL para tratarmos visualmente depois.
     */

    $processoId = $processoId ?? '';

    header(
        'Location: ' . url('modulos/processos/ver.php') . '?id=' .
        urlencode($processoId) .
        '&erro=' .
        urlencode($erro->getMessage())
    );

    exit;
}