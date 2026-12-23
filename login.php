<?php
define('PAGINA_PUBLICA', true);
require_once __DIR__ . '/nucleo/iniciar.php';

if (isset($_GET['sair'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . url('login.php'));
    exit;
}

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $stmt = $pdo->prepare('SELECT usuario, senha FROM usuarios WHERE usuario = ?');
    $stmt->execute([limparTexto($_POST['usuario'] ?? '')]);
    $conta = $stmt->fetch();
    if ($conta && password_verify((string) ($_POST['senha'] ?? ''), $conta['senha'])) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = $conta['usuario'];
        header('Location: ' . url('inicio.php'));
        exit;
    }
    $erro = 'Usuário ou senha inválidos.';
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Concessões — Entrar</title>
    <link rel="stylesheet" href="<?= url('assets/css/base.css') ?>">
    <style>
        body { min-height: 100vh; display: grid; place-items: center; background: linear-gradient(135deg, #0c2f55, #051526); }
        form { width: min(360px, 90vw); padding: 34px; border-radius: 18px; background: #fff; display: grid; gap: 14px; }
        h1 { font-size: 24px; margin: 0; color: #0d2d50; }
        input, button { padding: 13px; border-radius: 10px; border: 1px solid #c9d5e3; font: inherit; }
        button { border: 0; background: #1764df; color: #fff; font-weight: 700; cursor: pointer; }
        p { margin: 0; color: #b42318; }
    </style>
</head>
<body>
    <form method="post">
        <h1>Concessões</h1>
        <?php if ($erro): ?><p><?= e($erro) ?></p><?php endif; ?>
        <?= campoCsrf() ?>
        <input name="usuario" placeholder="Usuário" aria-label="Usuário" required autofocus>
        <input name="senha" type="password" placeholder="Senha" aria-label="Senha" required>
        <button>Entrar</button>
    </form>
</body>
</html>
