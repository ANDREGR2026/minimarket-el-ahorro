<?php

require_once __DIR__ . '/../database/Conexion.php';

/**
 * Acceso a datos de los archivos subidos (imagenes y documentos).
 * Solo guarda los metadatos: el archivo fisico vive en storage/archivos/.
 */
class Archivo
{
    private $conexion;

    public function __construct()
    {
        $this->conexion = Conexion::conectar();
    }

    /**
     * Registra los metadatos de un archivo y devuelve su id.
     */
    public function registrar($datos)
    {
        $stmt = $this->conexion->prepare("
            INSERT INTO archivos
                (nombre_original, nombre_servidor, tipo_mime, extension, ruta_archivo, tamanio, id_usuario)
            VALUES
                (:original, :servidor, :mime, :extension, :ruta, :tamanio, :usuario)
        ");
        $stmt->execute([
            ':original'  => $datos['nombre_original'],
            ':servidor'  => $datos['nombre_servidor'],
            ':mime'      => $datos['tipo_mime'],
            ':extension' => $datos['extension'],
            ':ruta'      => $datos['ruta_archivo'],
            ':tamanio'   => $datos['tamanio'],
            ':usuario'   => $datos['id_usuario'],
        ]);

        return (int) $this->conexion->lastInsertId();
    }

    /**
     * Lista los archivos, del mas reciente al mas antiguo.
     */
    public function listar($busqueda = '')
    {
        $sql = "
            SELECT
                a.id_archivo, a.nombre_original, a.tipo_mime, a.extension,
                a.tamanio, a.fecha_registro, u.nombre AS usuario
            FROM archivos a
            INNER JOIN usuarios u ON u.id_usuario = a.id_usuario
            WHERE 1 = 1
        ";
        $parametros = [];

        if ($busqueda !== '') {
            $sql .= " AND a.nombre_original LIKE :busqueda";
            $parametros[':busqueda'] = '%' . $busqueda . '%';
        }

        $sql .= " ORDER BY a.fecha_registro DESC, a.id_archivo DESC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll();
    }

    public function obtener($id)
    {
        $stmt = $this->conexion->prepare("SELECT * FROM archivos WHERE id_archivo = :id");
        $stmt->execute([':id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public function eliminar($id)
    {
        $stmt = $this->conexion->prepare("DELETE FROM archivos WHERE id_archivo = :id");
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
