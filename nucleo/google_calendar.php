<?php

/**
 * INTEGRAÇÃO CENTRAL COM GOOGLE CALENDAR
 * -----------------------------------------------------------------------------
 * Responsável por:
 * - carregar credenciais;
 * - carregar/renovar token;
 * - criar eventos;
 * - atualizar eventos;
 * - excluir eventos.
 */

/** Cliente configurado com as chaves do .env. Falha se a integração estiver desligada. */
function novoClienteGoogle(): Google\Client
{
    $autoload = APP_ROOT . '/vendor/autoload.php';
    if (GOOGLE_CLIENT_ID === '' || !is_file($autoload)) {
        throw new RuntimeException('Integração com a Google Agenda desligada.');
    }
    require_once $autoload;

    $client = new Google\Client();
    $client->setClientId(GOOGLE_CLIENT_ID);
    $client->setClientSecret(GOOGLE_CLIENT_SECRET);
    $client->setRedirectUri(GOOGLE_REDIRECT_URI);
    $client->setAccessType('offline');
    $client->addScope(Google\Service\Calendar::CALENDAR);
    return $client;
}

/** Cliente autenticado, com o token renovado quando necessário. */
function obterClienteGoogleCalendar(): Google\Client
{
    $client = novoClienteGoogle();
    $tokenFile = GOOGLE_TOKEN_FILE;
    $token = is_file($tokenFile) ? json_decode((string) file_get_contents($tokenFile), true) : null;
    if (!is_array($token)) {
        throw new RuntimeException('Conecte a Google Agenda antes de usar.');
    }

    $client->setAccessToken($token);


    /**
     * RENOVA O TOKEN AUTOMATICAMENTE SE EXPIRAR
     */
    if ($client->isAccessTokenExpired()) {

        $refreshToken = $client->getRefreshToken();

        if (!$refreshToken) {
            throw new RuntimeException(
                'Token expirado e refresh_token não disponível. Reconecte o Google Calendar.'
            );
        }

        $novoToken = $client->fetchAccessTokenWithRefreshToken(
            $refreshToken
        );

        if (isset($novoToken['error'])) {
            throw new RuntimeException(
                $novoToken['error_description']
                ?? $novoToken['error']
            );
        }

        // Preserva o refresh_token original.
        $novoToken['refresh_token'] =
            $novoToken['refresh_token']
            ?? $refreshToken;

        file_put_contents(
            $tokenFile,
            json_encode(
                $novoToken,
                JSON_PRETTY_PRINT |
                JSON_UNESCAPED_SLASHES
            )
        );

        $client->setAccessToken($novoToken);
    }

    return $client;
}


/**
 * CRIA EVENTO NO GOOGLE CALENDAR
 *
 * Como atualmente o sistema trabalha apenas com DATA,
 * o compromisso será criado como evento de dia inteiro.
 */
function criarEventoGoogleCalendar(
    string $titulo,
    string $descricao,
    string $data,
    string $calendarId = 'primary'
): Google\Service\Calendar\Event {

    $client = obterClienteGoogleCalendar();

    $service = new Google\Service\Calendar($client);

    /**
     * No Google Calendar, evento de dia inteiro usa:
     *
     * início = dia do compromisso
     * fim    = dia seguinte
     *
     * O campo "end" é exclusivo.
     */
    $dataFim = date(
        'Y-m-d',
        strtotime($data . ' +1 day')
    );

    $evento = new Google\Service\Calendar\Event([
        'summary' => $titulo,

        'description' => $descricao,

        'start' => [
            'date' => $data,
        ],

        'end' => [
            'date' => $dataFim,
        ],

        'reminders' => [
            'useDefault' => true,
        ],
    ]);

    return $service->events->insert(
        $calendarId,
        $evento
    );
}


/**
 * ATUALIZA UM EVENTO JÁ EXISTENTE
 */
function atualizarEventoGoogleCalendar(
    string $googleEventId,
    string $titulo,
    string $descricao,
    string $data,
    string $calendarId = 'primary'
): Google\Service\Calendar\Event {

    $client = obterClienteGoogleCalendar();

    $service = new Google\Service\Calendar($client);

    $evento = $service->events->get(
        $calendarId,
        $googleEventId
    );

    $dataFim = date(
        'Y-m-d',
        strtotime($data . ' +1 day')
    );

    $evento->setSummary($titulo);

    $evento->setDescription($descricao);

    $evento->setStart(
        new Google\Service\Calendar\EventDateTime([
            'date' => $data,
        ])
    );

    $evento->setEnd(
        new Google\Service\Calendar\EventDateTime([
            'date' => $dataFim,
        ])
    );

    return $service->events->update(
        $calendarId,
        $googleEventId,
        $evento
    );
}


/**
 * EXCLUI UM EVENTO DO GOOGLE CALENDAR
 */
function excluirEventoGoogleCalendar(
    string $googleEventId,
    string $calendarId = 'primary'
): void {

    $client = obterClienteGoogleCalendar();

    $service = new Google\Service\Calendar($client);

    $service->events->delete(
        $calendarId,
        $googleEventId
    );
}