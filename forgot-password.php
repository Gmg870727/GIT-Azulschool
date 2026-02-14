<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/Auth.php';

$auth = new Auth();
$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $auth->requestPasswordReset($_POST['email'] ?? '');
    $message = $result['message'];
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña | Gimnasio</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="container">
    <h1>Recuperar contraseña</h1>

    <form method="post" action="">
        <label for="email">Correo de tu cuenta</label>
        <input type="email" id="email" name="email" required>
        <button type="submit">Generar enlace</button>
    </form>

    <?php if ($message): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div class="small-links">
        <a href="/index.php">Volver al login</a>
    </div>
</div>
</body>
</html>
