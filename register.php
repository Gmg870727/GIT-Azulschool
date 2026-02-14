<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/Auth.php';

$auth = new Auth();
$message = null;
$type = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $auth->register(
        $_POST['full_name'] ?? '',
        $_POST['email'] ?? '',
        $_POST['password'] ?? ''
    );

    $message = $result['message'];
    $type = $result['ok'] ? 'success' : 'error';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro | Gimnasio</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="container">
    <h1>Registro de usuario</h1>

    <form method="post" action="">
        <label for="full_name">Nombre completo</label>
        <input type="text" id="full_name" name="full_name" required>

        <label for="email">Correo</label>
        <input type="email" id="email" name="email" required>

        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" minlength="8" required>

        <button type="submit">Registrar</button>
    </form>

    <?php if ($message): ?>
        <div class="alert alert-<?= $type === 'success' ? 'success' : 'error'; ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div class="small-links">
        <a href="/index.php">Volver al login</a>
    </div>
</div>
</body>
</html>
