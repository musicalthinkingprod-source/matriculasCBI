<?php

namespace App\Services;

use App\Contracts\FuenteMatricula;
use Illuminate\Http\UploadedFile;

/**
 * Solicitud de matrícula en curso de una familia. Dónde se guarda lo decide la
 * fuente activa: la sesión (FuenteDemo) o la base del portal (FuentePortal).
 */
class Solicitud
{
    public function __construct(private FuenteMatricula $fuente)
    {
    }

    public function ingreso(): ?array
    {
        return session('ingreso');
    }

    private function clave(): string
    {
        return $this->ingreso()['clave'];
    }

    /** Se consulta una vez por petición (en el portal es una lectura a la base). */
    private ?array $estadoCache = null;

    private function estado(): array
    {
        return $this->estadoCache ??= $this->fuente->estado($this->clave());
    }

    private function olvidar(): void
    {
        $this->estadoCache = null;
    }

    /**
     * Datos originales (portal o preinscripción). Si el portal ya tiene datos
     * de la madre, el padre o el acudiente, se dan por registrados.
     */
    public function original(): array
    {
        $ficha = $this->fuente->ficha($this->clave());
        foreach (['REG_MADRE' => 'MADRE', 'REG_PADRE' => 'PADRE', 'REGISTRA_ACUD' => 'ACUD'] as $marca => $nombre) {
            if (! isset($ficha[$marca]) && ($ficha[$nombre] ?? '') !== '') {
                $ficha[$marca] = 'SÍ';
            }
        }

        return $ficha;
    }

    /** Datos actuales = originales + lo que la familia ha diligenciado. */
    public function datos(): array
    {
        return array_merge($this->original(), $this->estado()['datos']);
    }

    /** Campos cuyo valor difiere del que tenía el colegio. */
    public function cambios(): array
    {
        $original = $this->original();
        $cambios = [];
        foreach ($this->estado()['datos'] as $campo => $valor) {
            if (! array_key_exists($campo, $original) && (string) $valor === '') {
                continue;
            }
            if ((string) ($original[$campo] ?? '') !== (string) $valor) {
                $cambios[$campo] = $original[$campo] ?? '';
            }
        }

        return $cambios;
    }

    public function guardarPaso(string $paso, array $datos): void
    {
        $this->fuente->guardar($this->clave(), $datos, $paso);
        $this->olvidar();
    }

    /** Guarda datos sueltos sin marcar ningún paso como completo. */
    public function guardarDatos(array $datos): void
    {
        $this->fuente->guardar($this->clave(), $datos);
        $this->olvidar();
    }

    public function pasoCompleto(string $paso): bool
    {
        return ! empty($this->estado()['pasos'][$paso]);
    }

    public function documentos(): array
    {
        return $this->estado()['documentos'];
    }

    /** Sube (o reemplaza) el documento $clave con el archivo de la familia. */
    public function guardarDocumento(string $clave, UploadedFile $archivo): void
    {
        $nombre = $this->documentosRequeridos()[$clave]['nombre'] ?? $clave;
        $this->fuente->guardarDocumento($this->clave(), $clave, $nombre, $archivo);
        $this->olvidar();
    }

    public function quitarDocumento(string $clave): void
    {
        $this->fuente->quitarDocumento($this->clave(), $clave);
        $this->olvidar();
    }

    /**
     * Ya enviada, la familia solo puede volver a subir lo que secretaría
     * rechazó (o lo que nunca subió).
     */
    public function puedeSubir(string $clave): bool
    {
        if (! $this->enviada()) {
            return true;
        }
        $doc = $this->documentos()[$clave] ?? null;

        return ! $doc || $doc['estado'] === 'rechazado';
    }

    /**
     * Documentos que aplican a este estudiante según tipo, grado de
     * matrícula y edad (ver reglas en config/matriculas.php). 'req' queda
     * normalizado a bool.
     */
    public function documentosRequeridos(): array
    {
        $tipo = $this->ingreso()['tipo'];
        $grado = $this->ingreso()['grado_matricula'];
        $edad = $this->edad();
        $datos = $this->datos();

        // Documentos del estudiante + los de quien firma el pagaré (si ya se sabe quién es)
        $candidatos = [];
        foreach (config('matriculas.documentos') as $clave => $d) {
            $candidatos[$clave] = $d + ['grupo' => 'Estudiante'];
        }
        if (! empty($datos['FIRMA_CONTRATO'])) {
            foreach (config('matriculas.documentos_firmante') as $clave => $d) {
                $candidatos["firmante_$clave"] = $d + ['grupo' => 'Firmante'];
            }
        }

        $documentos = [];
        foreach ($candidatos as $clave => $d) {
            if (! in_array($tipo, $d['aplica'] ?? ['nuevo', 'antiguo'])
                || (isset($d['grado_min']) && $grado < $d['grado_min'])
                || (isset($d['grado_max']) && $grado > $d['grado_max'])
                || (isset($d['edad_min']) && $edad !== null && $edad < $d['edad_min'])
                || (isset($d['edad_max']) && $edad !== null && $edad > $d['edad_max'])) {
                continue;
            }
            foreach ($d['si'] ?? [] as $campo => $valor) {
                if (($datos[$campo] ?? '') !== $valor) {
                    continue 2;
                }
            }
            $req = $d['req'] ?? false;
            $d['req'] = is_array($req) ? in_array($tipo, $req) : (bool) $req;
            $documentos[$clave] = $d;
        }

        return $documentos;
    }

    /** Falta definir quién firma el pagaré o su situación laboral. */
    public function firmantePendiente(): bool
    {
        $datos = $this->datos();

        return empty($datos['FIRMA_CONTRATO']) || empty($datos['FIRMA_VINCULACION']);
    }

    /** "LAURA GÓMEZ PÉREZ (madre)" — quien firma el pagaré, para mostrar. */
    public function firmante(): ?string
    {
        $persona = $this->personas()[$this->datos()['FIRMA_CONTRATO'] ?? ''] ?? null;

        return $persona ? trim($persona['nombre'] . ' (' . mb_strtolower($this->datos()['FIRMA_CONTRATO']) . ')') : null;
    }

    /** Nombre y cédula de madre, padre y acudiente tal como están diligenciados. */
    public function personas(): array
    {
        $d = $this->datos();

        return [
            'MADRE'     => ['nombre' => $d['MADRE'] ?? '', 'cedula' => $d['CC_MADRE'] ?? ''],
            'PADRE'     => ['nombre' => $d['PADRE'] ?? '', 'cedula' => $d['CC_PADRE'] ?? ''],
            'ACUDIENTE' => ['nombre' => $d['ACUD'] ?? '', 'cedula' => $d['CC_ACUD'] ?? ''],
        ];
    }

    /** Edad actual según la fecha de nacimiento diligenciada (o la registrada). */
    public function edad(): ?int
    {
        $nacimiento = $this->datos()['FECH_NACIMIENTO'] ?? null;

        return $nacimiento ? \Carbon\Carbon::parse($nacimiento)->age : null;
    }

    /** Pasos de la solicitud, en orden, con su estado. */
    public function pasos(): array
    {
        $especiales = [
            'historial'  => ['titulo' => 'Historial académico', 'ruta' => route('matricula.historial')],
            'documentos' => ['titulo' => 'Documentos', 'ruta' => route('matricula.documentos')],
        ];

        $pasos = [];
        foreach (config('matriculas.orden') as $clave) {
            $pasos[$clave] = $especiales[$clave]
                ?? ['titulo' => config("matriculas.pasos.$clave.titulo"), 'ruta' => route('matricula.paso', $clave)];
        }

        foreach ($pasos as $clave => &$p) {
            $p['completo'] = $clave === 'documentos' ? $this->documentosCompletos() : $this->pasoCompleto($clave);
        }

        return $pasos;
    }

    /** Ruta del paso anterior (o inicio si es el primero). */
    public function anterior(string $paso): string
    {
        $pasos = $this->pasos();
        $claves = array_keys($pasos);
        $i = array_search($paso, $claves);

        return $i ? $pasos[$claves[$i - 1]]['ruta'] : route('matricula.inicio');
    }

    public function documentosCompletos(): bool
    {
        if ($this->firmantePendiente()) {
            return false;
        }
        $cargados = $this->documentos();
        foreach ($this->documentosRequeridos() as $clave => $doc) {
            if ($doc['req'] && (empty($cargados[$clave]) || $cargados[$clave]['estado'] === 'rechazado')) {
                return false;
            }
        }

        return true;
    }

    public function lista(): bool
    {
        return collect($this->pasos())->every(fn ($p) => $p['completo']);
    }

    public function enviar(): void
    {
        $this->fuente->enviar($this->clave());
        $this->olvidar();
    }

    /** En qué va la matrícula del lado del colegio: enviada, en_revision, lista_firma, matriculado. */
    public function proceso(): string
    {
        return $this->estado()['proceso'] ?? 'orden_matricula';
    }

    /** Código del estudiante (los nuevos lo reciben cuando secretaría autoriza). */
    public function codigo(): ?int
    {
        return $this->estado()['codigo'] ?? null;
    }

    public function enviada(): ?string
    {
        return $this->estado()['enviada_en'];
    }
}
