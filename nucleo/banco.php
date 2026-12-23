<?php
/**
 * CONEXAO COM O BANCO DE DADOS
 * -----------------------------------------------------------------------------
 * Conexao PDO com o MariaDB. Os dados de acesso ficam em nucleo/config.php.
 * Disponibiliza a variavel $pdo, como antes.
 */

require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORTA . ';dbname=' . DB_NOME . ';charset=utf8mb4',
        DB_USUARIO,
        DB_SENHA,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $erro) {
    // Nao mostra detalhes do banco na tela; o detalhe vai para o log do Apache.
    error_log('Painel concessionarias - falha no banco: ' . $erro->getMessage());
    http_response_code(500);
    exit('Erro ao conectar com o banco de dados.');
}
