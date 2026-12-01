@extends('layouts.matricula', ['pasoActual' => $paso])

@section('titulo', $config['titulo'])

@section('paso')
@php $soloLectura = (bool) $solicitud->enviada(); @endphp

<form method="POST" action="{{ route('matricula.paso', $paso) }}" class="bg-white rounded-xl shadow overflow-hidden">
    @csrf
    <div class="px-6 py-4 border-b">
        <h1 class="text-lg font-bold text-cbi-azul">{{ $config['titulo'] }}</h1>
        @isset($config['ayuda']) <p class="text-sm text-gray-500 mt-0.5">{{ $config['ayuda'] }}</p> @endisset
    </div>

    @if($errors->any())
        <div class="mx-6 mt-4 bg-red-50 border border-red-300 text-red-800 rounded-lg px-4 py-2 text-sm">
            Revise los campos marcados en rojo.
        </div>
    @endif

    <fieldset @disabled($soloLectura) class="p-6 grid sm:grid-cols-2 gap-x-5 gap-y-4">
        @foreach($config['campos'] as $campo => $c)
            @php
                $tipo = $c['tipo'] ?? 'text';
                $valor = old($campo, $datos[$campo] ?? '');
                $previo = (string) ($original[$campo] ?? '');
                $modificado = $previo !== '' && $previo !== (string) ($datos[$campo] ?? '');
            @endphp
            <div class="{{ ($c['ancho'] ?? 1) == 2 ? 'sm:col-span-2' : '' }}"
                 @isset($c['mostrar_si']) data-mostrar-si='@json($c['mostrar_si'])' @endisset>
                <label for="{{ $campo }}" class="flex items-center gap-2 text-xs font-medium text-gray-600 mb-1">
                    {{ $c['label'] }}
                    @if($c['req'] ?? false)<span class="text-red-500">*</span>@endif
                    @isset($c['req_si'])<span class="text-red-500" data-req-si='@json($c['req_si'])'>*</span>@endisset
                    @if($modificado)
                        <span class="bg-amber-100 text-amber-800 px-1.5 rounded text-[10px]" title="Registrado antes: {{ $previo }}">modificado</span>
                    @endif
                </label>

                @if($tipo === 'select')
                    <select id="{{ $campo }}" name="{{ $campo }}" class="campo @error($campo) border-red-400 @enderror">
                        <option value="">— Seleccione —</option>
                        @foreach(config('matriculas.catalogos.' . $c['opciones']) as $op)
                            <option value="{{ $op }}" @selected($valor === $op)>{{ $op }}</option>
                        @endforeach
                        @if($valor !== '' && ! in_array($valor, config('matriculas.catalogos.' . $c['opciones'])))
                            {{-- Valor viejo escrito a mano: se muestra para que lo cambien por una opción válida --}}
                            <option value="" selected disabled>{{ $valor }} (seleccione una opción)</option>
                        @endif
                    </select>
                @elseif($tipo === 'textarea')
                    <textarea id="{{ $campo }}" name="{{ $campo }}" rows="2" maxlength="{{ $c['max'] ?? '' }}"
                              class="campo @error($campo) border-red-400 @enderror">{{ $valor }}</textarea>
                @else
                    <input id="{{ $campo }}" name="{{ $campo }}" value="{{ $valor }}"
                           type="{{ ['date' => 'date', 'email' => 'email', 'tel' => 'tel'][$tipo] ?? 'text' }}"
                           @if(in_array($tipo, ['digits', 'tel'])) inputmode="numeric" @endif
                           @if($tipo === 'date') max="{{ date('Y-m-d') }}" @endif
                           @isset($c['max']) maxlength="{{ $c['max'] }}" @endisset
                           class="campo @error($campo) border-red-400 @enderror">
                @endif

                @error($campo)
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @else
                    @isset($c['ayuda']) <p class="text-[11px] text-gray-400 mt-1">{{ $c['ayuda'] }}</p> @endisset
                @enderror
            </div>
        @endforeach
    </fieldset>

    <div class="px-6 py-4 bg-gray-50 border-t flex justify-between">
        <a href="{{ $solicitud->anterior($paso) }}" class="btn-secundario">← Anterior</a>
        @unless($soloLectura)
            <button class="btn-primario">Guardar y continuar →</button>
        @endunless
    </div>
</form>
@endsection

@push('scripts')
<script>
    // Muestra u oculta campos según lo que la familia va eligiendo ('mostrar_si' en config).
    // Si el campo de la condición no está en este paso, se usa el dato ya guardado.
    const guardados = @json($datos);

    const valor = campo => {
        const el = document.querySelector(`[name="${campo}"]`);
        return el ? el.value : (guardados[campo] ?? '');
    };
    const cumple = condiciones => Object.entries(condiciones)
        .some(([campo, v]) => (Array.isArray(v) ? v : [v]).includes(valor(campo)));

    function actualizar() {
        document.querySelectorAll('[data-mostrar-si]').forEach(div => {
            div.classList.toggle('hidden', !cumple(JSON.parse(div.dataset.mostrarSi)));
        });
        document.querySelectorAll('[data-req-si]').forEach(span => {
            const [campo, v] = JSON.parse(span.dataset.reqSi);
            span.classList.toggle('hidden', valor(campo) !== v);
        });
    }

    document.querySelectorAll('select, input').forEach(el => el.addEventListener('change', actualizar));
    actualizar();
</script>
@endpush
