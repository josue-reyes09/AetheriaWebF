<?php
declare(strict_types=1);
require_once __DIR__ . '/sesion.php';
iniciarSesionSegura();

if (haySesion()) {
    header('Location: panel.php');
    exit();
}

// Alertas por GET: lista cerrada, nunca se imprime lo que venga en la URL
$errores = [
    '1' => 'Credenciales incorrectas.',
    '2' => 'Escribe usuario y contraseña.',
    '3' => 'Debes iniciar sesión para entrar al panel.',
    '4' => 'Tu sesión expiró por inactividad. Ingresa de nuevo.',
    '5' => 'No se pudo verificar el acceso. Intenta más tarde.',
];
$mensajeError  = $errores[parametroGet('error')] ?? '';
$mensajeSalida = parametroGet('salida') !== '' ? 'Sesión cerrada correctamente.' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Acceso administrativo - Aetheria</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body class="admin">
    <nav class="navbar navbar-dark navbar-aetheria">
        <div class="container">
            <span class="navbar-brand mb-0 h1">Aetheria · Acceso administrativo</span>
        </div>
    </nav>

    <main class="container py-5">
        <div class="card login-card mx-auto shadow">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Iniciar sesión</h1>

                <?php if ($mensajeError !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($mensajeError) ?></div>
                <?php endif; ?>
                <?php if ($mensajeSalida !== ''): ?>
                    <div class="alert alert-success" role="status"><?= e($mensajeSalida) ?></div>
                <?php endif; ?>

                <!-- Credenciales SOLO por POST: no quedan en la URL ni en el historial -->
                <form action="auth.php" method="POST" autocomplete="off">
                    <div class="mb-3">
                        <label for="usuario" class="form-label">Usuario</label>
                        <input id="usuario" name="usuario" type="text" class="form-control" maxlength="50" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Contraseña</label>
                        <input id="password" name="password" type="password" class="form-control" maxlength="100" required>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-aetheria flex-fill">Ingresar</button>
                        <a href="../index.html" class="btn btn-outline-secondary flex-fill">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
root@compatito:/var/www/html/AetheriaWebF/php# cat logout.php
<?php
declare(strict_types=1);
require_once __DIR__ . '/sesion.php';
iniciarSesionSegura();

destruirSesion();   // vacía $_SESSION, borra la cookie y elimina la sesión del servidor

header('Location: login.php?salida=1');
exit();