<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class Auth
{
    private PDO $db;
    private array $config;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->config = require __DIR__ . '/../config.php';

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public function register(string $name, string $email, string $password): array
    {
        $name = trim($name);
        $email = trim(strtolower($email));

        if ($name === '' || $email === '' || $password === '') {
            return ['ok' => false, 'message' => 'Todos los campos son obligatorios.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'El correo electrónico no es válido.'];
        }

        if (strlen($password) < 8) {
            return ['ok' => false, 'message' => 'La contraseña debe tener mínimo 8 caracteres.'];
        }

        $existing = $this->db->prepare('SELECT id FROM users WHERE email = :email');
        $existing->execute(['email' => $email]);

        if ($existing->fetch()) {
            return ['ok' => false, 'message' => 'Ya existe una cuenta con ese correo.'];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)'
        );

        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'staff',
        ]);

        return ['ok' => true, 'message' => 'Usuario registrado correctamente.'];
    }

    public function login(string $email, string $password): array
    {
        $email = trim(strtolower($email));

        if ($email === '' || $password === '') {
            return ['ok' => false, 'message' => 'Correo y contraseña son obligatorios.'];
        }

        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['ok' => false, 'message' => 'Credenciales inválidas.'];
        }

        $lockedUntil = $user['locked_until'] ? strtotime((string) $user['locked_until']) : null;
        if ($lockedUntil && $lockedUntil > time()) {
            return [
                'ok' => false,
                'message' => 'Cuenta bloqueada temporalmente por 3 intentos fallidos. Intenta más tarde.',
            ];
        }

        if (!password_verify($password, $user['password_hash'])) {
            return $this->registerFailedAttempt((int) $user['id'], (int) $user['failed_attempts']);
        }

        $this->resetFailedAttempts((int) $user['id']);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];

        return ['ok' => true, 'message' => 'Inicio de sesión exitoso.'];
    }

    public function requestPasswordReset(string $email): array
    {
        $email = trim(strtolower($email));
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['ok' => true, 'message' => 'Si el correo existe, se generó un enlace de recuperación.'];
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = (new DateTimeImmutable())
            ->modify(sprintf('+%d minutes', (int) $this->config['security']['reset_token_expiry_minutes']))
            ->format('Y-m-d H:i:s');

        $this->db->prepare('DELETE FROM password_resets WHERE user_id = :user_id')->execute([
            'user_id' => (int) $user['id'],
        ]);

        $insert = $this->db->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)'
        );

        $insert->execute([
            'user_id' => (int) $user['id'],
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
        ]);

        $resetLink = $this->config['app']['base_url'] . '/reset-password.php?token=' . urlencode($token);

        return [
            'ok' => true,
            'message' => 'Solicitud registrada. Usa este enlace de prueba para restablecer: ' . $resetLink,
        ];
    }

    public function resetPassword(string $token, string $newPassword): array
    {
        if ($token === '' || strlen($newPassword) < 8) {
            return ['ok' => false, 'message' => 'Token inválido o contraseña menor a 8 caracteres.'];
        }

        $stmt = $this->db->prepare(
            'SELECT pr.id, pr.user_id, pr.expires_at
             FROM password_resets pr
             WHERE pr.token_hash = :token_hash
             LIMIT 1'
        );
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
        $reset = $stmt->fetch();

        if (!$reset) {
            return ['ok' => false, 'message' => 'Token no válido.'];
        }

        if (strtotime((string) $reset['expires_at']) < time()) {
            $this->db->prepare('DELETE FROM password_resets WHERE id = :id')->execute(['id' => (int) $reset['id']]);
            return ['ok' => false, 'message' => 'El token expiró.'];
        }

        $this->db->prepare(
            'UPDATE users
             SET password_hash = :password_hash, failed_attempts = 0, locked_until = NULL
             WHERE id = :id'
        )->execute([
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => (int) $reset['user_id'],
        ]);

        $this->db->prepare('DELETE FROM password_resets WHERE id = :id')->execute(['id' => (int) $reset['id']]);

        return ['ok' => true, 'message' => 'Contraseña actualizada correctamente.'];
    }

    public function requireAuth(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: /index.php');
            exit;
        }
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    private function registerFailedAttempt(int $userId, int $currentAttempts): array
    {
        $attempts = $currentAttempts + 1;
        $maxAttempts = (int) $this->config['security']['max_login_attempts'];

        if ($attempts >= $maxAttempts) {
            $lockedUntil = (new DateTimeImmutable())
                ->modify(sprintf('+%d minutes', (int) $this->config['security']['lockout_minutes']))
                ->format('Y-m-d H:i:s');

            $stmt = $this->db->prepare(
                'UPDATE users SET failed_attempts = :attempts, locked_until = :locked_until WHERE id = :id'
            );

            $stmt->execute([
                'attempts' => $attempts,
                'locked_until' => $lockedUntil,
                'id' => $userId,
            ]);

            return [
                'ok' => false,
                'message' => 'Cuenta bloqueada por 3 intentos fallidos. Recupera contraseña o espera 15 minutos.',
            ];
        }

        $stmt = $this->db->prepare('UPDATE users SET failed_attempts = :attempts WHERE id = :id');
        $stmt->execute([
            'attempts' => $attempts,
            'id' => $userId,
        ]);

        return [
            'ok' => false,
            'message' => sprintf('Credenciales inválidas. Intento %d de %d.', $attempts, $maxAttempts),
        ];
    }

    private function resetFailedAttempts(int $userId): void
    {
        $stmt = $this->db->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $userId]);
    }
}
