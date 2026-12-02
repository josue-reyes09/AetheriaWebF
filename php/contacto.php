<?php
declare(strict_types=1);

/**
 * Clase Contacto
 * Representa una solicitud enviada desde el formulario y la guarda en MySQL.
 * Solo usa INSERT (el usuario de BD no tiene otros permisos).
 */
class Contacto
{
    private string $nombre;
    private string $correo;
    private string $telefono;
    private string $servicio;
    private string $mensaje;

    public function __construct(
        string $nombre,
        string $correo,
        string $telefono,
        string $servicio,
        string $mensaje
    ) {
        $this->nombre   = $nombre;
        $this->correo   = $correo;
        $this->telefono = $telefono;
        $this->servicio = $servicio;
        $this->mensaje  = $mensaje;
    }

    public function getNombre(): string   { return $this->nombre; }
    public function getCorreo(): string   { return $this->correo; }
    public function getTelefono(): string { return $this->telefono; }
    public function getServicio(): string { return $this->servicio; }
    public function getMensaje(): string  { return $this->mensaje; }

    /**
     * Inserta el registro con una sentencia preparada.
     * No hace SELECT ni UPDATE: josueadmin solo tiene INSERT.
     *
     * @throws PDOException si falla la inserción
     */
    public function guardar(PDO $pdo): bool
    {
        $sql = 'INSERT INTO contactos (nombre, correo, telefono, servicio, mensaje)
                VALUES (:nombre, :correo, :telefono, :servicio, :mensaje)';

        $stmt = $pdo->prepare($sql);

        return $stmt->execute([
            ':nombre'   => $this->nombre,
            ':correo'   => $this->correo,
            ':telefono' => $this->telefono,
            ':servicio' => $this->servicio,
            ':mensaje'  => $this->mensaje,
        ]);
    }
}