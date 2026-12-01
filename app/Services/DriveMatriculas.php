<?php

namespace App\Services;

use Google\Client as GoogleClient;
use Google\Service\Drive as GoogleDrive;
use Google\Service\Drive\DriveFile;

/**
 * Google Drive para los documentos de matrícula. Usa la misma cuenta de
 * servicio y la misma carpeta raíz que el portal («Documentos matrículas»):
 *
 *   Documentos matrículas / Matrículas 2027 / Nuevos / INS-0001 APELLIDOS NOMBRES / …
 *
 * La estructura debe coincidir con App\Support\MatriculaDrive del portal.
 */
class DriveMatriculas
{
    private ?GoogleDrive $service = null;

    private function service(): GoogleDrive
    {
        if ($this->service) {
            return $this->service;
        }

        $credenciales = (string) config('matriculas.drive.credenciales');
        if (! is_file($credenciales)) {
            $credenciales = base_path($credenciales);
        }

        $client = new GoogleClient();
        $client->setAuthConfig($credenciales);
        $client->addScope(GoogleDrive::DRIVE);
        if ($subject = config('matriculas.drive.suplantar')) {
            $client->setSubject($subject);
        }

        // Certificados SSL de Laragon en Windows (igual que el portal)
        $cacert = 'C:/laragon/etc/ssl/cacert.pem';
        if (is_file($cacert)) {
            $client->setHttpClient(new \GuzzleHttp\Client(['verify' => $cacert]));
        }

        return $this->service = new GoogleDrive($client);
    }

    /** ID de la carpeta $nombre dentro de $padre; la crea si no existe. */
    public function carpeta(string $nombre, string $padre): string
    {
        $q = sprintf(
            "name = '%s' and '%s' in parents and mimeType = 'application/vnd.google-apps.folder' and trashed = false",
            str_replace(['\\', "'"], ['\\\\', "\\'"], $nombre),
            $padre
        );
        $existe = $this->service()->files->listFiles([
            'q' => $q, 'fields' => 'files(id)', 'pageSize' => 1,
            'supportsAllDrives' => true, 'includeItemsFromAllDrives' => true,
        ])->getFiles()[0] ?? null;

        if ($existe) {
            return $existe->getId();
        }

        return $this->service()->files->create(new DriveFile([
            'name' => $nombre, 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => [$padre],
        ]), ['fields' => 'id', 'supportsAllDrives' => true])->getId();
    }

    /** Carpeta del estudiante: Matrículas {año} / Nuevos|Antiguos / {nombre}. */
    public function carpetaEstudiante(int $anio, string $tipo, string $nombre): string
    {
        $raiz = config('matriculas.drive.carpeta');
        if (! $raiz) {
            throw new \RuntimeException('Falta configurar MATRICULA_DRIVE_CARPETA en el .env.');
        }
        $anioId = $this->carpeta("Matrículas {$anio}", $raiz);
        $tipoId = $this->carpeta($tipo === 'antiguo' ? 'Antiguos' : 'Nuevos', $anioId);

        return $this->carpeta($nombre, $tipoId);
    }

    public function subir(string $contenido, string $nombre, string $mime, string $carpeta): string
    {
        return $this->service()->files->create(new DriveFile(['name' => $nombre, 'parents' => [$carpeta]]), [
            'data' => $contenido, 'mimeType' => $mime, 'uploadType' => 'multipart',
            'fields' => 'id', 'supportsAllDrives' => true,
        ])->getId();
    }

    public function borrar(string $fileId): void
    {
        $this->service()->files->delete($fileId, ['supportsAllDrives' => true]);
    }
}
