<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/Auth.php';

$auth = new Auth();
$message = null;
$type = 'error';
$token = $_GET['token'] ?? $_POST['token'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $auth->resetPassword($token, $_POST['password'] ?? '');
    $message = $result['message'];
    $type = $result['ok'] ? 'success' : 'error';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva contraseña | Gimnasio</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="container">
    <h1>Restablecer contraseña</h1>

    <form method="post" action="">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">

        <label for="password">Nueva contraseña</label>
        <input type="password" id="password" name="password" minlength="8" required>
        <button type="submit">Actualizar contraseña</button>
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
