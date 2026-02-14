# Sistema base en PHP para administrar un gimnasio

Proyecto inicial profesional y operativo con:

- Base de datos MySQL inicial.
- Registro de usuarios.
- Inicio de sesión.
- Recuperación de contraseña con token temporal.
- Bloqueo automático de cuenta después de **3 intentos fallidos**.

## 1) Crear base de datos

```bash
mysql -u root -p < database/schema.sql
```

## 2) Configurar conexión

Edita `config.php` con tus credenciales MySQL y URL base.

## 3) Ejecutar localmente

```bash
php -S 0.0.0.0:8000
```

Luego abre: `http://localhost:8000`.

## 4) Flujo incluido

1. Crear cuenta en `/register.php`.
2. Iniciar sesión en `/index.php`.
3. Si fallas 3 veces, la cuenta queda bloqueada 15 minutos.
4. Recuperar acceso con `/forgot-password.php` y luego `/reset-password.php?token=...`.

## Seguridad aplicada

- Hash de contraseñas con `password_hash`.
- Verificación con `password_verify`.
- Tokens de recuperación aleatorios (`random_bytes`) guardados como hash SHA-256.
- Contador de errores y bloqueo temporal por usuario.
