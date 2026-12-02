<?php
declare(strict_types=1);
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/conexion_admin.php';
require_once __DIR__ . '/administrador.php';
iniciarSesionSegura();

/* 1. Solo POST: si alguien abre auth.php por la URL (GET) regresa al login */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: login.php');
    exit();
}

/* 2. Recibir datos */
$usuario  = trim((string)($_POST['usuario']  ?? ''));
$password = (string)($_POST['password'] ?? '');

if ($usuario === '' || $password === '') {
    header('Location: login.php?error=2');
    exit();
}

/* 3. Validar contra la base de datos (password_verify) */
try {
    $admin = Administrador::autenticar(ConexionAdmin::obtener(), $usuario, $password);
} catch (PDOException $e) {
    error_log('[Aetheria] Error login: ' . $e->getMessage());
    header('Location: login.php?error=5');
    exit();
}

/* 4. Acceso correcto: crear sesión */
if ($admin !== null) {
    session_regenerate_id(true);                      // evita fijación de sesión
    $_SESSION['admin_id']        = $admin->getId();
    $_SESSION['admin_nombre']    = $admin->getNombre();
    $_SESSION['admin_actividad'] = time();
    header('Location: panel.php');
    exit();
}

/* 5. Falla: pausa contra fuerza bruta y regreso con alerta GET */
usleep(600000);
header('Location: login.php?error=1');
exit();