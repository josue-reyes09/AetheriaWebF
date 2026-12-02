<?php
// Uso (solo consola):  php generar_hash.php "MiNuevaClave"
// Imprime el hash para insertarlo en la tabla administradores.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (!isset($argv[1]) || $argv[1] === '') {
    fwrite(STDERR, "Uso: php generar_hash.php <contraseña>\n");
    exit(1);
}
echo password_hash($argv[1], PASSWORD_DEFAULT), PHP_EOL;