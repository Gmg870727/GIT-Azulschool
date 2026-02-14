<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/Auth.php';

$auth = new Auth();
$message = null;
$type = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $auth->login($_POST['email'] ?? '', $_POST['password'] ?? '');
    $message = $result['message'];
    $type = $result['ok'] ? 'success' : 'error';

    if ($result['ok']) {
        header('Location: /dashboard.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Gimnasio</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="container">
    <h1>Administración de Gimnasio</h1>
    <h2>Iniciar sesión</h2>

    <form method="post" action="">
        <label for="email">Correo</label>
        <input type="email" id="email" name="email" required>

        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Entrar</button>
    </form>

    <?php if ($message): ?>
        <div class="alert alert-<?= $type === 'success' ? 'success' : 'error'; ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div class="small-links">
        <a href="/register.php">Crear cuenta</a>
        <a href="/forgot-password.php">¿Olvidaste tu contraseña?</a>
    </div>
</div>
</body>
</html>
