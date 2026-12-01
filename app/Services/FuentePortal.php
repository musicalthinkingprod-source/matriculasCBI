<?php

namespace App\Services;

use App\Contracts\FuenteMatricula;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Datos reales: la base del portal (cbicole_portal).
 *
 *  - Lee y escribe SOLO las tablas mat_* (el portal es dueño del esquema).
 *  - Las tablas oficiales (ESTUDIANTES…) no se tocan: el portal copia los datos
 *    cuando la familia firma.
 *  - La familia entra solo si su inscripción tiene orden de matrícula.
 *
 * Clave de sesión: "I-{id}" (id de mat_inscripciones).
 */
class FuentePortal implements FuenteMatricula
{
    /** Estados en los que la familia puede entrar (debe coincidir con AvanceMatricula del portal). */
    private const HABILITADOS = ['orden_matricula', 'enviada', 'en_revision', 'lista_firma', 'matriculado'];

    public function __construct(private DriveMatriculas $drive)
    {
    }

    public function identificar(string $documento, string $codigoOrden): ?array
    {
        $ins = DB::table('mat_inscripciones')
            ->where('anio', config('matriculas.anio'))
            ->where('documento', $documento)
            ->where('codigo_orden', $codigoOrden)
            ->first();

        if (! $ins) {
            return null;
        }

        $habilitado = in_array($ins->estado, self::HABILITADOS, true);
        $motivos = $habilitado ? [] : [match ($ins->estado) {
            'no_admitido', 'desistio' => 'Esta inscripción no tiene un proceso de matrícula activo. Comuníquese con la secretaría del colegio.',
            default => 'El proceso de admisión aún no ha terminado. El colegio le avisará cuando se emita la orden de matrícula.',
        }];

        if ($habilitado) {
            if (! $ins->familia_ingreso_at) {
                $this->evento($ins->id, 'familia_ingreso', 'La familia ingresó por primera vez a la página de matrículas.', $ins->estado);
            }
            DB::table('mat_inscripciones')->where('id', $ins->id)->update(['familia_ingreso_at' => now()]);

            // Lo que tenía el colegio al entrar, para mostrar después qué cambió la familia
            session(["ficha_original.I-{$ins->id}" => json_decode($ins->datos ?? '[]', true) ?: []]);
        }

        $d = json_decode($ins->datos ?? '[]', true) ?: [];
        $nombre = trim(implode(' ', array_filter([$d['NOMBRE1'] ?? null, $d['NOMBRE2'] ?? null, $d['APELLIDO1'] ?? null, $d['APELLIDO2'] ?? null])));

        return [
            'clave'           => "I-{$ins->id}",
            'tipo'            => $ins->tipo,
            'codigo'          => $ins->CODIGO,
            'nombre'          => $nombre ?: $ins->nombre_completo,
            'grado_actual'    => null,
            'grado_matricula' => $ins->grado,
            'habilitado'      => $habilitado,
            'motivos'         => $motivos,
        ];
    }

    public function ficha(string $clave): array
    {
        return session("ficha_original.$clave") ?? $this->datos($this->fila($clave));
    }

    public function estado(string $clave): array
    {
        $ins = $this->fila($clave);

        $documentos = [];
        foreach (DB::table('mat_documentos')->where('inscripcion_id', $ins->id)->get() as $doc) {
            $documentos[$doc->clave] = [
                'archivo' => $doc->nombre_archivo,
                'kb'      => (int) ceil(((int) $doc->tamano) / 1024),
                'fecha'   => \Carbon\Carbon::parse($doc->updated_at)->format('d/m/Y H:i'),
                'estado'  => $doc->estado,
                'motivo'  => $doc->motivo_rechazo,
            ];
        }

        return [
            'datos'      => $this->datos($ins),
            'pasos'      => json_decode($ins->pasos ?? '[]', true) ?: [],
            'documentos' => $documentos,
            'enviada_en' => $ins->enviada_at,
            'proceso'    => $ins->estado,     // enviada, en_revision, lista_firma, matriculado…
            'codigo'     => $ins->CODIGO,
        ];
    }

    public function guardar(string $clave, array $datos, ?string $paso = null): void
    {
        DB::transaction(function () use ($clave, $datos, $paso) {
            $ins = $this->fila($clave, true);
            $actual = $this->datos($ins);
            $pasos = json_decode($ins->pasos ?? '[]', true) ?: [];
            $nuevoPaso = $paso && empty($pasos[$paso]);
            if ($paso) {
                $pasos[$paso] = true;
            }

            $todo = array_merge($actual, $datos);
            $nombre = implode(' ', array_filter([$todo['APELLIDO1'] ?? null, $todo['APELLIDO2'] ?? null, $todo['NOMBRE1'] ?? null, $todo['NOMBRE2'] ?? null]));

            $cambios = [
                'datos'           => json_encode($todo, JSON_UNESCAPED_UNICODE),
                'pasos'           => json_encode($pasos),
                'nombre_completo' => mb_substr($nombre ?: $ins->nombre_completo, 0, 160),
                'updated_at'      => now(),
            ];

            // Tipo y número de documento: con el número se ingresa, así que solo
            // se cambia si no lo tiene otra inscripción del mismo año.
            $numero = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) ($todo['NUM_DOC'] ?? '')));
            if ($numero !== '' && $numero !== $ins->documento
                && ! DB::table('mat_inscripciones')->where('anio', $ins->anio)->where('documento', $numero)->where('id', '<>', $ins->id)->exists()) {
                $cambios['documento'] = $numero;
                $this->evento($ins->id, 'familia_documento_id', "La familia cambió el número de documento ({$ins->documento} → {$numero}).", $ins->estado);
            }
            if ($tipo = config('matriculas.tipo_documento_codigo', [])[$todo['TIPO_DOC'] ?? ''] ?? null) {
                $cambios['documento_tipo'] = $tipo;
            }

            DB::table('mat_inscripciones')->where('id', $ins->id)->update($cambios);

            if ($nuevoPaso) {
                $titulo = config("matriculas.pasos.$paso.titulo") ?? ['historial' => 'Historial académico'][$paso] ?? $paso;
                $this->evento($ins->id, 'familia_paso', "La familia completó «{$titulo}».", $ins->estado);
            }
        });
    }

    public function guardarDocumento(string $clave, string $documento, string $nombreDocumento, UploadedFile $archivo): void
    {
        $ins = $this->fila($clave);

        $carpeta = $ins->drive_folder_id;
        if (! $carpeta) {
            $etiqueta = $ins->CODIGO ?: 'INS-' . str_pad((string) $ins->id, 4, '0', STR_PAD_LEFT);
            $carpeta = $this->drive->carpetaEstudiante((int) $ins->anio, $ins->tipo, "{$etiqueta} {$ins->nombre_completo}");
            DB::table('mat_inscripciones')->where('id', $ins->id)->update(['drive_folder_id' => $carpeta]);
        }

        $ext = strtolower($archivo->getClientOriginalExtension()) ?: 'pdf';
        $mime = $archivo->getMimeType() ?: 'application/octet-stream';
        $nuevoId = $this->drive->subir($archivo->getContent(),
            mb_substr("{$documento} - {$nombreDocumento}", 0, 150) . ".{$ext}", $mime, $carpeta);

        $anterior = DB::table('mat_documentos')->where('inscripcion_id', $ins->id)->where('clave', $documento)->first();

        try {
            $fila = [
                'nombre_archivo' => mb_substr($archivo->getClientOriginalName(), 0, 200),
                'drive_file_id'  => $nuevoId,
                'mime'           => $mime,
                'tamano'         => $archivo->getSize(),
                'estado'         => 'pendiente',
                'motivo_rechazo' => null,
                'revisado_por'   => null,
                'revisado_at'    => null,
                'subido_por'     => 'familia',
                'updated_at'     => now(),
            ];
            if ($anterior) {
                DB::table('mat_documentos')->where('id', $anterior->id)->update($fila);
            } else {
                DB::table('mat_documentos')->insert($fila + ['inscripcion_id' => $ins->id, 'clave' => $documento, 'created_at' => now()]);
            }
        } catch (\Throwable $e) {
            try { $this->drive->borrar($nuevoId); } catch (\Throwable) {}
            throw $e;
        }

        if ($anterior?->drive_file_id) {
            try { $this->drive->borrar($anterior->drive_file_id); } catch (\Throwable) {}
        }

        $pasos = json_decode($ins->pasos ?? '[]', true) ?: [];
        $pasos['documentos'] = true;
        DB::table('mat_inscripciones')->where('id', $ins->id)->update(['pasos' => json_encode($pasos)]);

        $this->evento($ins->id, 'familia_documento',
            ($anterior ? 'La familia reemplazó' : 'La familia subió') . " «{$nombreDocumento}».", $ins->estado);
    }

    public function quitarDocumento(string $clave, string $documento): void
    {
        $ins = $this->fila($clave);
        $doc = DB::table('mat_documentos')->where('inscripcion_id', $ins->id)->where('clave', $documento)->first();
        if (! $doc || $doc->estado === 'aprobado') {
            return;   // lo aprobado por secretaría no se quita desde aquí
        }

        DB::table('mat_documentos')->where('id', $doc->id)->delete();
        if ($doc->drive_file_id) {
            try { $this->drive->borrar($doc->drive_file_id); } catch (\Throwable) {}
        }
        $this->evento($ins->id, 'familia_documento', "La familia quitó el documento «{$documento}».", $ins->estado);
    }

    public function enviar(string $clave): void
    {
        $ins = $this->fila($clave);
        $nuevo = $ins->estado === 'orden_matricula' ? 'enviada' : $ins->estado;

        DB::table('mat_inscripciones')->where('id', $ins->id)->update([
            'estado' => $nuevo, 'enviada_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('mat_inscripcion_eventos')->insert([
            'inscripcion_id' => $ins->id, 'accion' => 'familia_envio',
            'estado_anterior' => $ins->estado, 'estado_nuevo' => $nuevo,
            'observacion' => 'La familia envió la solicitud de matrícula.', 'usuario' => 'familia', 'created_at' => now(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────

    private function fila(string $clave, bool $bloquear = false): object
    {
        $id = (int) substr($clave, 2);
        $q = DB::table('mat_inscripciones')->where('id', $id);

        return ($bloquear ? $q->lockForUpdate() : $q)->first() ?? abort(404);
    }

    private function datos(object $ins): array
    {
        return json_decode($ins->datos ?? '[]', true) ?: [];
    }

    private function evento(int $id, string $accion, string $texto, ?string $estado): void
    {
        DB::table('mat_inscripcion_eventos')->insert([
            'inscripcion_id' => $id, 'accion' => $accion, 'estado_anterior' => $estado, 'estado_nuevo' => $estado,
            'observacion' => $texto, 'usuario' => 'familia', 'created_at' => now(),
        ]);
    }
}
