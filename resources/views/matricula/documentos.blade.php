@extends('layouts.matricula', ['pasoActual' => 'documentos'])

@section('titulo', 'Documentos')

@section('paso')
@php
    $soloLectura = (bool) $solicitud->enviada();
    $formatos = config('matriculas.formatos_documento');
    $accept = implode(',', array_map(fn ($f) => ".$f", $formatos));
@endphp

<div class="bg-white rounded-xl shadow overflow-hidden">
    <div class="px-6 py-4 border-b">
        <h1 class="text-lg font-bold text-cbi-azul">Documentos</h1>
        <p class="text-sm text-gray-500 mt-0.5">
            Formatos {{ strtoupper(implode(', ', $formatos)) }} · máximo {{ config('matriculas.max_mb_documento') }} MB por archivo.
            Puede tomar una foto clara con el celular.
        </p>
    </div>

    @if($errors->any())
        <div class="mx-6 mt-4 bg-red-50 border border-red-300 text-red-800 rounded-lg px-4 py-2 text-sm">
            @foreach($errors->all() as $e) <p>{{ $e }}</p> @endforeach
        </div>
    @endif

    {{-- Quién firma el pagaré: define los documentos económicos que se piden --}}
    @php $datos = $solicitud->datos(); $pendiente = $solicitud->firmantePendiente(); @endphp
    <form method="POST" action="{{ route('matricula.firmante') }}" id="form-firmante"
          class="mx-6 mt-4 mb-6 rounded-lg border px-4 py-3 {{ $pendiente ? 'bg-amber-50 border-amber-300' : 'bg-cbi-crema border-gray-200' }}">
        @csrf
        <p class="text-sm font-bold {{ $pendiente ? 'text-amber-900' : 'text-cbi-azul' }}">¿Quién firma el contrato y el pagaré?</p>
        <p class="text-xs text-gray-600 mb-2">
            Es el responsable del pago; debe presentarse con su cédula original el día de la firma.
            {{ $pendiente ? 'Al elegirlo aparecerán los certificados económicos que debe cargar.' : 'Según esto se piden los certificados económicos.' }}
        </p>
        <fieldset @disabled($soloLectura) class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <select name="FIRMA_CONTRATO" class="campo sm:w-auto" aria-label="Quién firma el pagaré">
                <option value="">— Quién firma —</option>
                @foreach(['MADRE' => 'REG_MADRE', 'PADRE' => 'REG_PADRE', 'ACUDIENTE' => 'REGISTRA_ACUD'] as $op => $marca)
                    @php
                        $registrado = ($datos[$marca] ?? '') === 'SÍ';
                        $nombre = $solicitud->personas()[$op]['nombre'];
                        $etiqueta = ['MADRE' => 'Madre', 'PADRE' => 'Padre', 'ACUDIENTE' => 'Tercer acudiente'][$op];
                    @endphp
                    <option value="{{ $op }}" @selected(($datos['FIRMA_CONTRATO'] ?? '') === $op) @disabled(! $registrado)>
                        {{ $etiqueta }}{{ $registrado && $nombre !== '' ? " · $nombre" : '' }}{{ $registrado ? '' : ' (no registrado)' }}
                    </option>
                @endforeach
            </select>
            <select name="FIRMA_VINCULACION" class="campo sm:w-auto" aria-label="Situación laboral">
                <option value="">— Situación laboral —</option>
                @foreach(config('matriculas.catalogos.vinculacion') as $op)
                    <option value="{{ $op }}" @selected(($datos['FIRMA_VINCULACION'] ?? '') === $op)>{{ $op }}</option>
                @endforeach
            </select>
            @unless($soloLectura)
                {{-- Se guarda solo al cambiar; el botón queda solo si el navegador no tiene JavaScript --}}
                <noscript><button class="btn-primario">Guardar</button></noscript>
                <span class="text-xs text-cbi-azul hidden" id="firmante-guardando">Guardando…</span>
            @endunless
        </fieldset>
    </form>

    <form id="form-docs" method="POST" action="{{ route('matricula.documentos') }}" enctype="multipart/form-data">
        @csrf
        <ul class="divide-y">
            @foreach($requeridos as $clave => $doc)
                @php $cargado = $cargados[$clave] ?? null; @endphp
                @if($loop->first || $requeridos[array_keys($requeridos)[$loop->index - 1]]['grupo'] !== $doc['grupo'])
                    <li class="px-6 py-2 bg-blue-50 text-xs font-bold uppercase tracking-wide text-cbi-azul">
                        @if($doc['grupo'] === 'Firmante')
                            Certificados económicos de quien firma el pagaré · <span class="normal-case font-semibold">{{ $solicitud->firmante() }} · {{ mb_strtolower($datos['FIRMA_VINCULACION'] ?? '') }}</span>
                        @else
                            Documentos {{ $doc['grupo'] === 'Padres' ? 'de los padres' : 'del estudiante' }}
                        @endif
                    </li>
                @endif
                <li class="px-6 py-4 flex flex-col sm:flex-row sm:items-center gap-3">
                    <div class="flex-1">
                        <p class="text-sm font-medium">
                            {{ $doc['nombre'] }}
                            @if($doc['req']) <span class="text-red-500">*</span> @else <span class="text-xs text-gray-400">(opcional)</span> @endif
                        </p>
                        @isset($doc['ayuda']) <p class="text-[11px] text-gray-400">{{ $doc['ayuda'] }}</p> @endisset

                        @if($cargado)
                            @php
                                [$txtEstado, $clsEstado] = [
                                    'pendiente' => ['En revisión por el colegio', 'text-cbi-azul'],
                                    'aprobado'  => ['Aprobado', 'text-green-700'],
                                    'rechazado' => ['Rechazado: debe cargarlo de nuevo', 'text-red-600 font-semibold'],
                                ][$cargado['estado']] ?? ['Cargado', 'text-green-700'];
                            @endphp
                            <p class="text-xs text-gray-600 mt-1">
                                ✓ {{ $cargado['archivo'] }} · {{ number_format($cargado['kb']) }} KB · {{ $cargado['fecha'] }}
                                · <span class="{{ $clsEstado }}">{{ $txtEstado }}</span>
                            </p>
                            @if($cargado['estado'] === 'rechazado' && !empty($cargado['motivo']))
                                <p class="text-xs text-red-600 mt-0.5">Motivo: {{ $cargado['motivo'] }}</p>
                            @endif
                        @endif
                        <p class="text-xs text-cbi-azul mt-1 hidden" data-seleccion="{{ $clave }}"></p>
                    </div>

                    @if($solicitud->puedeSubir($clave) && ($cargado['estado'] ?? '') !== 'aprobado')
                        <div class="flex items-center gap-2">
                            <label class="zona cursor-pointer border-2 border-dashed rounded-lg px-4 py-2 text-xs text-gray-500 hover:border-cbi-azul hover:text-cbi-azul transition text-center min-w-[170px]"
                                   data-zona="{{ $clave }}">
                                {{ $cargado ? 'Reemplazar archivo' : 'Elegir o arrastrar archivo' }}
                                <input type="file" name="doc[{{ $clave }}]" accept="{{ isset($doc['formatos']) ? implode(',', array_map(fn ($f) => ".$f", $doc['formatos'])) : $accept }}" class="hidden" data-input="{{ $clave }}">
                            </label>
                            @if($cargado && ! $soloLectura)
                                <button type="submit" form="quitar-{{ $clave }}" class="text-xs text-red-600 hover:underline">Quitar</button>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>

        @if(config('matriculas.fuente') === 'demo')
        <div class="px-6 py-4 bg-amber-50 border-t text-xs text-amber-800">
            Versión de prueba: solo se registra el nombre del archivo; no se guarda.
        </div>
        @endif

        <div class="px-6 py-4 bg-gray-50 border-t flex justify-between">
            <a href="{{ $solicitud->anterior('documentos') }}" class="btn-secundario">← Anterior</a>
            {{-- Cada archivo se sube apenas se elige; el botón solo aparece si el navegador no tiene JavaScript --}}
            <noscript><button class="btn-secundario" name="accion" value="guardar">Cargar seleccionados</button></noscript>
            @if(! $soloLectura)
                <a href="{{ route('matricula.resumen') }}" class="btn-primario">Revisar y enviar →</a>
            @endif
        </div>
    </form>

    @foreach($cargados as $clave => $c)
        <form id="quitar-{{ $clave }}" method="POST" action="{{ route('matricula.documentos.quitar', $clave) }}" class="hidden">
            @csrf @method('DELETE')
        </form>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
    // Quién firma / situación laboral: se guarda apenas están los dos datos
    (function () {
        const form = document.getElementById('form-firmante');
        if (!form) return;
        form.querySelectorAll('select').forEach(sel => sel.addEventListener('change', () => {
            const listos = [...form.querySelectorAll('select')].every(s => s.value !== '');
            if (!listos) return;
            document.getElementById('firmante-guardando')?.classList.remove('hidden');
            form.submit();
        }));
    })();

    // Carga inmediata: cada documento se sube apenas se elige o se arrastra
    const maxBytes = {{ config('matriculas.max_mb_documento') }} * 1024 * 1024;
    const formDocs = document.getElementById('form-docs');
    let subiendo = 0;

    function aviso(clave, texto, clase) {
        const p = document.querySelector(`[data-seleccion="${clave}"]`);
        p.textContent = texto;
        p.className = `text-xs mt-1 ${clase}`;
    }

    function subir(clave, input) {
        const archivo = input.files[0];
        if (!archivo) return;
        const zona = document.querySelector(`[data-zona="${clave}"]`);
        const mb = (archivo.size / 1024 / 1024).toFixed(2);
        const permitidos = (input.accept || '').split(',').map(e => e.trim().toLowerCase()).filter(Boolean);
        const ext = '.' + archivo.name.split('.').pop().toLowerCase();
        if (archivo.size > maxBytes) { aviso(clave, `✗ ${archivo.name} (${mb} MB) supera el tamaño máximo.`, 'text-red-600'); input.value = ''; return; }
        if (permitidos.length && !permitidos.includes(ext)) { aviso(clave, `✗ Formato no permitido. Use: ${permitidos.join(', ').toUpperCase()}.`, 'text-red-600'); input.value = ''; return; }

        const datos = new FormData();
        datos.append('_token', formDocs.querySelector('input[name="_token"]').value);
        datos.append(`doc[${clave}]`, archivo);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', formDocs.action);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.upload.onprogress = e => { if (e.lengthComputable) aviso(clave, `Subiendo ${archivo.name}… ${Math.round(e.loaded * 100 / e.total)}%`, 'text-cbi-azul'); };
        xhr.onload = () => {
            subiendo--;
            zona.classList.remove('opacity-50', 'pointer-events-none');
            let r = {};
            try { r = JSON.parse(xhr.responseText); } catch (e) {}
            if (xhr.status === 200 && r.ok) {
                aviso(clave, `✓ ${archivo.name} cargado.`, 'text-green-700 font-semibold');
                if (subiendo === 0) setTimeout(() => location.reload(), 700);   // muestra el estado y avanza el paso
            } else {
                const error = (r.errors && Object.values(r.errors)[0][0]) || r.mensaje || 'No se pudo cargar el archivo. Intente de nuevo.';
                aviso(clave, `✗ ${error}`, 'text-red-600');
                input.value = '';
            }
        };
        xhr.onerror = () => {
            subiendo--;
            zona.classList.remove('opacity-50', 'pointer-events-none');
            aviso(clave, '✗ Sin conexión. Intente de nuevo.', 'text-red-600');
            input.value = '';
        };
        subiendo++;
        zona.classList.add('opacity-50', 'pointer-events-none');
        aviso(clave, `Subiendo ${archivo.name}…`, 'text-cbi-azul');
        xhr.send(datos);
    }

    // Si sale de la página mientras sube, se pierde la carga
    window.addEventListener('beforeunload', e => { if (subiendo > 0) { e.preventDefault(); e.returnValue = ''; } });

    document.querySelectorAll('[data-input]').forEach(input => {
        input.addEventListener('change', () => subir(input.dataset.input, input));
    });

    document.querySelectorAll('[data-zona]').forEach(zona => {
        const input = zona.querySelector('input');
        ['dragenter', 'dragover'].forEach(ev => zona.addEventListener(ev, e => { e.preventDefault(); zona.classList.add('border-cbi-azul', 'bg-blue-50'); }));
        ['dragleave', 'drop'].forEach(ev => zona.addEventListener(ev, e => { e.preventDefault(); zona.classList.remove('border-cbi-azul', 'bg-blue-50'); }));
        zona.addEventListener('drop', e => {
            if (!e.dataTransfer.files.length) return;
            input.files = e.dataTransfer.files;
            subir(zona.dataset.zona, input);
        });
    });
</script>
@endpush
