<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/Auth.php';

$auth = new Auth();
$auth->requireAuth();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Gimnasio</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="container">
    <h1>Bienvenido, <?= htmlspecialchars((string) $_SESSION['user_name'], ENT_QUOTES, 'UTF-8'); ?></h1>
    <p>Login funcional con bloqueo por 3 intentos, recuperación de contraseña y base inicial.</p>
    <a href="/logout.php">Cerrar sesión</a>
</div>
</body>
</html>
