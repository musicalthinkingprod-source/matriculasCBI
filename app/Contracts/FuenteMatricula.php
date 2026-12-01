<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

/**
 * Origen y destino de los datos de matrícula.
 *
 *  - FuenteDemo:   datos de prueba, todo en la sesión.
 *  - FuentePortal: base del portal (mat_inscripciones, mat_documentos) y
 *                  Google Drive para los archivos.
 */
interface FuenteMatricula
{
    /**
     * Identifica a un estudiante por documento (TI o RC) y el código de orden de
     * matrícula que el colegio le envió a la familia (K7QM-4TZP).
     *
     * Devuelve null si no existe, o un arreglo con:
     *  clave, tipo (antiguo|nuevo), codigo, nombre, grado_actual,
     *  grado_matricula, habilitado (bool), motivos (string[])
     */
    public function identificar(string $documento, string $codigoOrden): ?array;

    /** Datos que tenía el colegio cuando la familia ingresó (para mostrar qué cambió). */
    public function ficha(string $clave): array;

    /**
     * Lo que lleva la familia: datos (campo => valor), pasos (paso => true),
     * documentos (clave => archivo, kb, fecha, estado, motivo) y enviada_en.
     */
    public function estado(string $clave): array;

    /** Guarda datos del formulario; si se indica $paso, lo marca como completo. */
    public function guardar(string $clave, array $datos, ?string $paso = null): void;

    /** Sube (o reemplaza) un documento. */
    public function guardarDocumento(string $clave, string $documento, string $nombreDocumento, UploadedFile $archivo): void;

    public function quitarDocumento(string $clave, string $documento): void;

    public function enviar(string $clave): void;
}
