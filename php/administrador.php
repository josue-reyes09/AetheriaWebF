<?php
declare(strict_types=1);

/**
 * Clase Administrador
 * Representa a un usuario autorizado del panel y valida sus credenciales
 * contra la tabla `administradores` usando password_verify().
 */
class Administrador
{
    public function __construct(
        private int $id,
        private string $usuario,
        private string $nombre
    ) {}

    public function getId(): int         { return $this->id; }
    public function getUsuario(): string { return $this->usuario; }
    public function getNombre(): string  { return $this->nombre; }

    /**
     * Devuelve el Administrador si usuario y contraseña son correctos; null si no.
     *
     * @throws PDOException si falla la consulta
     */
    public static function autenticar(PDO $pdo, string $usuario, string $password): ?self
    {
        $stmt = $pdo->prepare(
            'SELECT id, usuario, nombre, password_hash
               FROM administradores
              WHERE usuario = :usuario
              LIMIT 1'
        );
        $stmt->execute([':usuario' => $usuario]);
        $fila = $stmt->fetch();

        // Si el usuario no existe se verifica contra un hash falso, para que
        // la respuesta tarde lo mismo y no revele qué usuarios existen.
        $hash = $fila['password_hash'] ?? password_hash('relleno', PASSWORD_DEFAULT);
        $valida = password_verify($password, $hash);

        if ($fila === false || !$valida) {
            return null;
        }

        return new self((int)$fila['id'], (string)$fila['usuario'], (string)$fila['nombre']);
    }
}