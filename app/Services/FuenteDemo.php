<?php

namespace App\Services;

use App\Contracts\FuenteMatricula;
use Illuminate\Http\UploadedFile;

/**
 * Datos de prueba. Los casos cubren: antiguo habilitado, antiguo bloqueado
 * por cartera, antiguo de grado 11 (egresa) y nuevo preinscrito desde Admisión.
 */
class FuenteDemo implements FuenteMatricula
{
    public const CASOS = [
        'A-2201' => [
            'documento' => '1012345678', 'nacimiento' => '2015-03-14', 'codigo_orden' => 'DEMO-A221',
            'tipo' => 'antiguo', 'codigo' => 2201, 'grado_actual' => 4,
            'retenciones' => [],
            'ficha' => [
                'APELLIDO1' => 'RODRÍGUEZ', 'APELLIDO2' => 'GÓMEZ', 'NOMBRE1' => 'SOFÍA', 'NOMBRE2' => 'VALENTINA',
                'FECH_NACIMIENTO' => '2015-03-14', 'LUG_NACIMIENTO' => 'BOGOTÁ', 'TIPO_DOC' => 'TARJETA DE IDENTIDAD',
                'NUM_DOC' => '1012345678', 'LUG_EXPED' => 'BOGOTÁ', 'DIRECCION' => 'CRA 10 # 113-46 APTO 203',
                'BARRIO' => 'SANTA BÁRBARA', 'ESTRATO' => '3', 'ACUDIENTE' => 'MAMÁ',
                'RH' => 'O+', 'EPS' => 'COMPENSAR', 'GAFAS' => 'NO', 'ALERG' => 'NINGUNA', 'ENFER' => '',
                'MADRE' => 'LAURA GÓMEZ PÉREZ', 'CC_MADRE' => '52345678', 'CEL_MADRE' => '3101234567',
                'EMAIL_MADRE' => 'laura.gomez@ejemplo.com', 'CASA_MADRE' => 'CRA 10 # 113-46 APTO 203',
                'TEL_MADRE' => '', 'EMP_MADRE' => 'COMPENSAR', 'DIREMP_MADRE' => '', 'TELEMP_MADRE' => '',
                'PADRE' => 'ANDRÉS RODRÍGUEZ LÓPEZ', 'CC_PADRE' => '80123456', 'CEL_PADRE' => '3157654321',
                'EMAIL_PADRE' => '', 'CASA_PADRE' => '', 'TEL_PADRE' => '', 'EMP_PADRE' => '',
                'DIREMP_PADRE' => '', 'TELEMP_PADRE' => '',
                'INS_PJ' => 'CBI', 'ANO_PJ' => '2018', 'INS_J' => 'CBI', 'ANO_J' => '2019', 'INS_T' => 'CBI', 'ANO_T' => '2020',
                'INS_1' => 'CBI', 'ANO_1' => '2022', 'INS_2' => 'CBI', 'ANO_2' => '2023', 'INS_3' => 'CBI', 'ANO_3' => '2024',
                'INS_4' => 'CBI', 'ANO_4' => '2026',
            ],
        ],
        'A-1874' => [
            'documento' => '1023456789', 'nacimiento' => '2013-08-02', 'codigo_orden' => 'DEMO-A187',
            'tipo' => 'antiguo', 'codigo' => 1874, 'grado_actual' => 7,
            'retenciones' => ['RET_CART'],
            'ficha' => ['APELLIDO1' => 'MARTÍNEZ', 'APELLIDO2' => 'RUIZ', 'NOMBRE1' => 'JUAN', 'NOMBRE2' => 'DAVID'],
        ],
        'A-0951' => [
            'documento' => '1034567890', 'nacimiento' => '2009-11-21', 'codigo_orden' => 'DEMO-A095',
            'tipo' => 'antiguo', 'codigo' => 951, 'grado_actual' => 11,
            'retenciones' => [],
            'ficha' => ['APELLIDO1' => 'CASTRO', 'APELLIDO2' => '', 'NOMBRE1' => 'MARIANA', 'NOMBRE2' => ''],
        ],
        'N-ADM0042' => [
            'documento' => '1098765432', 'nacimiento' => '2021-05-20', 'codigo_orden' => 'DEMO-N042',
            'tipo' => 'nuevo', 'codigo' => null, 'grado_matricula' => 0,
            'retenciones' => [],
            'ficha' => [
                'APELLIDO1' => 'PINEDA', 'APELLIDO2' => 'SUÁREZ', 'NOMBRE1' => 'TOMÁS', 'NOMBRE2' => '',
                'FECH_NACIMIENTO' => '2021-05-20', 'TIPO_DOC' => 'REGISTRO CIVIL', 'NUM_DOC' => '1098765432',
            ],
        ],
        'N-ADM0057' => [
            'documento' => '1101234567', 'nacimiento' => '2023-09-10', 'codigo_orden' => 'DEMO-N057',
            'tipo' => 'nuevo', 'codigo' => null, 'grado_matricula' => -2,
            'retenciones' => [],
            'ficha' => [
                'APELLIDO1' => 'LÓPEZ', 'APELLIDO2' => 'ARIAS', 'NOMBRE1' => 'EMMA', 'NOMBRE2' => '',
                'FECH_NACIMIENTO' => '2023-09-10', 'TIPO_DOC' => 'REGISTRO CIVIL', 'NUM_DOC' => '1101234567',
            ],
        ],
    ];

    private const MOTIVOS = [
        'RET_CART' => 'Pendiente por cartera (pensiones o costos educativos).',
        'RET_ACAD' => 'Pendiente por situación académica.',
        'RET_CONV' => 'Pendiente por convivencia.',
        'RET_RECT' => 'Pendiente por decisión de rectoría.',
    ];

    public function identificar(string $documento, string $codigoOrden): ?array
    {
        foreach (self::CASOS as $clave => $caso) {
            if ($caso['documento'] !== $documento || $caso['codigo_orden'] !== $codigoOrden) {
                continue;
            }

            $motivos = array_map(fn ($r) => self::MOTIVOS[$r], $caso['retenciones']);

            if ($caso['tipo'] === 'antiguo' && $caso['grado_actual'] >= 11) {
                $motivos[] = 'El estudiante cursa grado once; no aplica renovación de matrícula.';
            }

            $f = $caso['ficha'];

            return [
                'clave'           => $clave,
                'tipo'            => $caso['tipo'],
                'codigo'          => $caso['codigo'],
                'nombre'          => trim("{$f['NOMBRE1']} {$f['NOMBRE2']} {$f['APELLIDO1']} {$f['APELLIDO2']}"),
                'grado_actual'    => $caso['grado_actual'] ?? null,
                'grado_matricula' => $caso['grado_matricula'] ?? min(11, $caso['grado_actual'] + 1),
                'habilitado'      => empty($motivos),
                'motivos'         => $motivos,
            ];
        }

        return null;
    }

    public function ficha(string $clave): array
    {
        return self::CASOS[$clave]['ficha'] ?? [];
    }

    // ─── Estado en la sesión (nada se guarda en la base) ─────────────────────

    public function estado(string $clave): array
    {
        $guardado = session("solicitud.$clave", []);

        return [
            'datos'      => array_merge($this->ficha($clave), $guardado['datos'] ?? []),
            'pasos'      => $guardado['pasos'] ?? [],
            'documentos' => $guardado['documentos'] ?? [],
            'enviada_en' => $guardado['enviada_en'] ?? null,
            'proceso'    => ! empty($guardado['enviada_en']) ? 'enviada' : 'orden_matricula',
            'codigo'     => self::CASOS[$clave]['codigo'] ?? null,
        ];
    }

    public function guardar(string $clave, array $datos, ?string $paso = null): void
    {
        $e = session("solicitud.$clave", []);
        $e['datos'] = array_merge($e['datos'] ?? [], $datos);
        if ($paso) {
            $e['pasos'][$paso] = true;
        }
        session(["solicitud.$clave" => $e]);
    }

    /** Solo registra nombre y tamaño: en la demo el archivo no se guarda. */
    public function guardarDocumento(string $clave, string $documento, string $nombreDocumento, UploadedFile $archivo): void
    {
        $e = session("solicitud.$clave", []);
        $e['documentos'][$documento] = [
            'archivo' => $archivo->getClientOriginalName(),
            'kb'      => (int) ceil($archivo->getSize() / 1024),
            'fecha'   => now()->format('d/m/Y H:i'),
            'estado'  => 'pendiente',
            'motivo'  => null,
        ];
        $e['pasos']['documentos'] = true;
        session(["solicitud.$clave" => $e]);
    }

    public function quitarDocumento(string $clave, string $documento): void
    {
        session()->forget("solicitud.$clave.documentos.$documento");
    }

    public function enviar(string $clave): void
    {
        session(["solicitud.$clave.enviada_en" => now()->toDateTimeString()]);
    }
}
