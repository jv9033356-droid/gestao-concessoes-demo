<?php
require_once __DIR__ . '/../nucleo/iniciar.php';
require_once __DIR__ . '/../nucleo/google_calendar.php';

$client = novoClienteGoogle();
$client->setPrompt('consent');
$_SESSION['google_state'] = bin2hex(random_bytes(16));
$client->setState($_SESSION['google_state']);

header('Location: ' . $client->createAuthUrl());
exit;
