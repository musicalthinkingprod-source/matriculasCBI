<?php

namespace App\Http\Controllers;

use App\Services\Solicitud;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class MatriculaController extends Controller
{
    public function __construct(private Solicitud $solicitud)
    {
    }

    public function inicio()
    {
        return view('matricula.inicio', ['solicitud' => $this->solicitud]);
    }

    public function paso(string $paso)
    {
        $config = config("matriculas.pasos.$paso") ?? abort(404);

        return view('matricula.paso', [
            'solicitud' => $this->solicitud,
            'paso'      => $paso,
            'config'    => $config,
            'datos'     => $this->solicitud->datos(),
            'original'  => $this->solicitud->original(),
        ]);
    }

    public function guardarPaso(Request $request, string $paso)
    {
        $config = config("matriculas.pasos.$paso") ?? abort(404);
        if ($bloqueo = $this->bloqueadaSiEnviada()) {
            return $bloqueo;
        }

        $reglas = [];
        $nombres = [];
        foreach ($config['campos'] as $campo => $c) {
            $reglas[$campo] = $this->reglas($c);
            $nombres[$campo] = mb_strtolower($c['label']);
        }

        // Campos ocultos por su condición (p. ej. padre no registrado) se vacían
        // antes de validar, para que un dato viejo oculto no bloquee el paso
        $todos = array_merge($this->solicitud->datos(), $request->only(array_keys($config['campos'])));
        foreach ($config['campos'] as $campo => $c) {
            if (isset($c['mostrar_si']) && ! $this->cumple($c['mostrar_si'], $todos)) {
                $request->merge([$campo => null]);
            }
        }

        $validos = $request->validate($reglas, $this->mensajes(), $nombres);

        $datos = [];
        foreach ($config['campos'] as $campo => $c) {
            $v = trim((string) ($validos[$campo] ?? ''));
            $datos[$campo] = ($c['tipo'] ?? 'text') === 'email' ? mb_strtolower($v) : mb_strtoupper($v);
        }

        if ($errores = $this->reglasDeFamilia(array_merge($todos, $datos), $paso)) {
            return back()->withInput()->withErrors($errores);
        }

        // Si quien iba a firmar el pagaré deja de estar registrado, se debe elegir de nuevo
        $aviso = null;
        $firma = $todos['FIRMA_CONTRATO'] ?? '';
        $marca = ['MADRE' => 'REG_MADRE', 'PADRE' => 'REG_PADRE', 'ACUDIENTE' => 'REGISTRA_ACUD'][$firma] ?? null;
        if ($marca && array_key_exists($marca, $datos) && $datos[$marca] !== 'SÍ') {
            $datos['FIRMA_CONTRATO'] = '';
            $aviso = ' Vuelva a indicar quién firma el pagaré en «Documentos».';
        }

        $this->solicitud->guardarPaso($paso, $datos);

        return redirect()->to($this->siguiente($paso))->with('ok', "«{$config['titulo']}» guardado." . $aviso);
    }

    public function historial()
    {
        return view('matricula.historial', [
            'solicitud' => $this->solicitud,
            'datos'     => $this->solicitud->datos(),
            'original'  => $this->solicitud->original(),
        ]);
    }

    public function guardarHistorial(Request $request)
    {
        if ($bloqueo = $this->bloqueadaSiEnviada()) {
            return $bloqueo;
        }

        $reglas = [];
        foreach (array_keys(config('matriculas.historial')) as $nivel) {
            $reglas["INS_$nivel"] = ['nullable', 'string', 'max:80'];
            $reglas["ANO_$nivel"] = ['nullable', 'integer', 'between:1990,' . date('Y')];
        }
        $validos = $request->validate($reglas, $this->mensajes() + [
            'between' => 'El año debe estar entre :min y :max.',
            'integer' => 'Escriba el año con cuatro dígitos.',
        ]);
        $datos = [];
        foreach (array_keys($reglas) as $campo) {
            // Solo los niveles mostrados en pantalla, para no borrar los demás
            if ($request->exists($campo)) {
                $datos[$campo] = mb_strtoupper(trim((string) ($validos[$campo] ?? '')));
            }
        }

        $this->solicitud->guardarPaso('historial', $datos);

        return redirect()->to($this->siguiente('historial'))->with('ok', '«Historial académico» guardado.');
    }

    public function documentos()
    {
        return view('matricula.documentos', [
            'solicitud'  => $this->solicitud,
            'requeridos' => $this->solicitud->documentosRequeridos(),
            'cargados'   => $this->solicitud->documentos(),
        ]);
    }

    /**
     * Sube los archivos seleccionados (con la fuente del portal van a Google
     * Drive). Ya enviada la solicitud, solo se aceptan los documentos rechazados.
     */
    public function guardarDocumentos(Request $request)
    {
        $requeridos = $this->solicitud->documentosRequeridos();
        $formatos = implode(',', config('matriculas.formatos_documento'));
        $maxKb = config('matriculas.max_mb_documento') * 1024;

        $reglas = [];
        $mensajes = ['max' => 'El archivo supera ' . config('matriculas.max_mb_documento') . ' MB.'];
        foreach ($requeridos as $clave => $doc) {
            // Algunos documentos solo admiten ciertos formatos (p. ej. la foto, solo imagen)
            $propios = isset($doc['formatos']) ? implode(',', $doc['formatos']) : $formatos;
            $reglas["doc.$clave"] = ['nullable', 'file', "mimes:$propios", "max:$maxKb"];
            $mensajes["doc.$clave.mimes"] = 'Formato no permitido. Use: ' . strtoupper(str_replace(',', ', ', $propios)) . '.';
        }
        $request->validate($reglas, $mensajes);

        $subidos = 0;
        $fallidos = [];
        foreach ($request->file('doc', []) as $clave => $archivo) {
            if (! isset($requeridos[$clave]) || ! $this->solicitud->puedeSubir($clave)) {
                continue;
            }
            try {
                $this->solicitud->guardarDocumento($clave, $archivo);
                $subidos++;
            } catch (\Throwable $e) {
                Log::error('Matrícula: fallo al subir documento', ['clave' => $clave, 'error' => $e->getMessage()]);
                $fallidos[] = $requeridos[$clave]['nombre'];
            }
        }

        // Carga inmediata desde la página (un archivo a la vez): responde en JSON
        if ($request->expectsJson()) {
            return $fallidos
                ? response()->json(['ok' => false, 'mensaje' => 'No se pudo cargar el archivo. Intente de nuevo en unos minutos.'], 500)
                : response()->json(['ok' => $subidos > 0, 'mensaje' => $subidos ? 'Documento cargado.' : 'Este documento ya no se puede cambiar.'], $subidos ? 200 : 422);
        }

        $redir = redirect()->route('matricula.documentos');
        if ($fallidos) {
            $redir->with('error', 'No se pudieron cargar: ' . implode(', ', $fallidos) . '. Intente de nuevo en unos minutos.');
        }

        return $redir->with('ok', $subidos ? "$subidos documento(s) cargado(s)." : ($fallidos ? null : 'No seleccionó documentos nuevos.'));
    }

    /** Desde Documentos: define quién firma el pagaré para mostrar sus documentos. */
    public function guardarFirmante(Request $request)
    {
        if ($bloqueo = $this->bloqueadaSiEnviada()) {
            return $bloqueo;
        }
        $datos = $request->validate([
            'FIRMA_CONTRATO'    => ['required', Rule::in(config('matriculas.catalogos.firmante'))],
            'FIRMA_VINCULACION' => ['required', Rule::in(config('matriculas.catalogos.vinculacion'))],
        ], $this->mensajes());

        if ($errores = $this->reglasDeFamilia(array_merge($this->solicitud->datos(), $datos))) {
            return back()->withErrors($errores);
        }

        $this->solicitud->guardarDatos($datos);

        return redirect()->route('matricula.documentos')->with('ok', 'Ya puede cargar los documentos de quien firma el pagaré.');
    }

    public function quitarDocumento(string $clave)
    {
        if ($bloqueo = $this->bloqueadaSiEnviada()) {
            return $bloqueo;
        }
        try {
            $this->solicitud->quitarDocumento($clave);
        } catch (\Throwable $e) {
            Log::error('Matrícula: fallo al quitar documento', ['clave' => $clave, 'error' => $e->getMessage()]);

            return redirect()->route('matricula.documentos')->with('error', 'No se pudo quitar el documento. Intente de nuevo.');
        }

        return redirect()->route('matricula.documentos');
    }

    public function resumen()
    {
        return view('matricula.resumen', [
            'solicitud' => $this->solicitud,
            'datos'     => $this->solicitud->datos(),
            'cambios'   => $this->solicitud->cambios(),
        ]);
    }

    public function enviar(Request $request)
    {
        if ($bloqueo = $this->bloqueadaSiEnviada()) {
            return $bloqueo;
        }
        if (! $this->solicitud->lista()) {
            return redirect()->route('matricula.resumen')->with('error', 'Aún hay pasos sin completar.');
        }

        $request->validate(['acepto' => 'accepted'], [
            'acepto.accepted' => 'Debe confirmar que la información es verídica.',
        ]);

        $this->solicitud->enviar();

        return redirect()->route('matricula.inicio')->with('ok', 'Solicitud enviada.');
    }

    // ---------------------------------------------------------------------

    private function reglas(array $c): array
    {
        $r = [($c['req'] ?? false) ? 'required' : 'nullable'];
        if (isset($c['req_si'])) {
            $r[] = 'required_if:' . implode(',', $c['req_si']);
        }

        switch ($c['tipo'] ?? 'text') {
            case 'date':
                $r[] = 'date';
                $r[] = 'before:today';
                break;
            case 'email':
                $r[] = 'email';
                break;
            case 'digits':
            case 'tel':
                $r[] = 'regex:/^[0-9 ]+$/';
                break;
            case 'select':
                $r[] = Rule::in(config('matriculas.catalogos.' . $c['opciones']));
                break;
            default:
                $r[] = 'string';
        }
        if (isset($c['max'])) {
            $r[] = 'max:' . $c['max'];
        }

        return $r;
    }

    private function mensajes(): array
    {
        return [
            'required'    => 'Este campo es obligatorio.',
            'required_if' => 'Este campo es obligatorio.',
            'email'    => 'Escriba un correo válido.',
            'date'     => 'Fecha no válida.',
            'before'   => 'La fecha debe ser anterior a hoy.',
            'regex'    => 'Use solo números.',
            'in'       => 'Seleccione una opción de la lista.',
            'max'      => 'Máximo :max caracteres.',
        ];
    }

    /** ¿Se cumple alguna condición de 'mostrar_si'? (valor único o lista de valores) */
    private function cumple(array $condiciones, array $datos): bool
    {
        foreach ($condiciones as $campo => $valores) {
            if (in_array($datos[$campo] ?? '', (array) $valores, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Reglas que cruzan pasos: al menos un padre registrado y quien firma
     * el pagaré debe estar registrado. Devuelve [campo => mensaje].
     */
    private function reglasDeFamilia(array $d, ?string $paso = null): array
    {
        $errores = [];
        $madre = $d['REG_MADRE'] ?? '';
        $padre = $d['REG_PADRE'] ?? '';

        if ($madre !== '' && $padre !== '' && $madre !== 'SÍ' && $padre !== 'SÍ') {
            $errores[$paso === 'madre' ? 'REG_MADRE' : 'REG_PADRE'] = 'Debe registrar al menos a la madre o al padre del estudiante.';
        }

        // Quien firma el pagaré (se elige en Documentos) debe estar registrado
        $firma = $paso === null ? ($d['FIRMA_CONTRATO'] ?? '') : '';
        if (in_array($firma, ['MADRE', 'PADRE']) && ($d["REG_$firma"] ?? 'SÍ') !== 'SÍ') {
            $errores['FIRMA_CONTRATO'] = 'No puede firmar ' . ($firma === 'MADRE' ? 'la madre' : 'el padre') . ' porque no se registraron sus datos.';
        }
        if ($firma === 'ACUDIENTE' && ($d['REGISTRA_ACUD'] ?? '') !== 'SÍ') {
            $errores['FIRMA_CONTRATO'] = 'Para que firme el tercer acudiente, primero regístrelo en el paso «Tercer acudiente».';
        }

        return $errores;
    }

    private function siguiente(string $paso): string
    {
        $claves = array_keys($this->solicitud->pasos());
        $i = array_search($paso, $claves);
        $siguiente = $claves[$i + 1] ?? null;

        return $siguiente ? $this->solicitud->pasos()[$siguiente]['ruta'] : route('matricula.resumen');
    }

    private function bloqueadaSiEnviada()
    {
        return $this->solicitud->enviada()
            ? redirect()->route('matricula.inicio')->with('error', 'La solicitud ya fue enviada y no se puede modificar.')
            : null;
    }
}
