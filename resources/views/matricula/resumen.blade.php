@extends('layouts.matricula', ['pasoActual' => 'resumen'])

@section('titulo', 'Revisar y enviar')

@section('paso')
@php
    $ingreso = $solicitud->ingreso();
    $pasos = $solicitud->pasos();
    $pendientes = collect($pasos)->where('completo', false);
@endphp

<div class="space-y-4">
    <div class="bg-white rounded-xl shadow px-6 py-4">
        <h1 class="text-lg font-bold text-cbi-azul">Revisar y enviar</h1>
        <p class="text-sm text-gray-500">
            Verifique la información antes de enviarla.
            @if($ingreso['tipo'] === 'antiguo' && count($cambios))
                Los datos <span class="bg-amber-100 text-amber-800 px-1 rounded">resaltados</span> son los que cambiaron respecto a lo registrado en el colegio.
            @endif
        </p>
    </div>

    @foreach(config('matriculas.orden') as $clave)
        @continue($clave === 'documentos')
        @if($clave === 'historial')
            @php $niveles = collect(config('matriculas.historial'))->filter(fn ($l, $n) => ($datos["INS_$n"] ?? '') !== ''); @endphp
            <div class="bg-white rounded-xl shadow overflow-hidden">
                <div class="px-6 py-2.5 bg-gray-50 border-b flex justify-between items-center">
                    <h2 class="text-sm font-bold">Historial académico</h2>
                    @unless($solicitud->enviada()) <a href="{{ route('matricula.historial') }}" class="text-xs text-cbi-azul hover:underline">Editar</a> @endunless
                </div>
                @if($niveles->isEmpty())
                    <p class="px-6 py-3 text-sm text-gray-400">Sin grados registrados.</p>
                @else
                    <ul class="px-6 py-3 text-sm grid sm:grid-cols-2 gap-x-6 gap-y-1">
                        @foreach($niveles as $nivel => $label)
                            <li><span class="text-gray-400">{{ $label }}:</span> {{ $datos["INS_$nivel"] }} {{ ($datos["ANO_$nivel"] ?? '') !== '' ? '(' . $datos["ANO_$nivel"] . ')' : '' }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @continue
        @endif
        @php $p = config("matriculas.pasos.$clave"); @endphp
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="px-6 py-2.5 bg-gray-50 border-b flex justify-between items-center">
                <h2 class="text-sm font-bold">{{ $p['titulo'] }}</h2>
                @unless($solicitud->enviada()) <a href="{{ route('matricula.paso', $clave) }}" class="text-xs text-cbi-azul hover:underline">Editar</a> @endunless
            </div>
            <dl class="px-6 py-3 grid sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
                @foreach($p['campos'] as $campo => $c)
                    @php
                        $v = $datos[$campo] ?? '';
                        $aplica = ! isset($c['mostrar_si']) || collect($c['mostrar_si'])
                            ->contains(fn ($valores, $cond) => in_array($datos[$cond] ?? '', (array) $valores, true));
                    @endphp
                    @continue(! $aplica)
                    <div class="{{ array_key_exists($campo, $cambios) ? 'bg-amber-50 -mx-2 px-2 rounded' : '' }}">
                        <dt class="text-[11px] text-gray-400">{{ $c['label'] }}</dt>
                        <dd class="{{ $v === '' ? 'text-gray-300' : '' }}">
                            {{ $v === '' ? '—' : (($c['tipo'] ?? '') === 'date' ? \Carbon\Carbon::parse($v)->format('d/m/Y') : $v) }}
                            @if(array_key_exists($campo, $cambios) && $cambios[$campo] !== '')
                                <span class="block text-[11px] text-gray-400 line-through">{{ $cambios[$campo] }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endforeach

    <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="px-6 py-2.5 bg-gray-50 border-b flex justify-between">
            <h2 class="text-sm font-bold">Documentos</h2>
            @unless($solicitud->enviada()) <a href="{{ route('matricula.documentos') }}" class="text-xs text-cbi-azul hover:underline">Editar</a> @endunless
        </div>
        @if($solicitud->firmantePendiente())
            <p class="px-6 pt-3 text-xs text-amber-700">Falta indicar quién firma el pagaré y su situación laboral.</p>
        @else
            <p class="px-6 pt-3 text-sm">
                <span class="text-gray-400">Firma el contrato y el pagaré:</span>
                <b>{{ $solicitud->firmante() }}</b> · {{ mb_strtolower($datos['FIRMA_VINCULACION']) }}
            </p>
        @endif
        <ul class="px-6 py-3 text-sm space-y-1">
            @foreach($solicitud->documentosRequeridos() as $clave => $doc)
                @php $c = $solicitud->documentos()[$clave] ?? null; @endphp
                <li class="flex justify-between gap-4">
                    <span><span class="text-gray-400">{{ $doc['grupo'] }} ·</span> {{ $doc['nombre'] }}</span>
                    @if($c) <span class="text-green-700 text-xs">✓ {{ $c['archivo'] }}</span>
                    @elseif($doc['req']) <span class="text-red-600 text-xs">Falta</span>
                    @else <span class="text-gray-400 text-xs">No aplica / opcional</span> @endif
                </li>
            @endforeach
        </ul>
    </div>

    @unless($solicitud->enviada())
        <form method="POST" action="{{ route('matricula.enviar') }}" class="bg-white rounded-xl shadow p-6">
            @csrf
            @if($pendientes->count())
                <div class="bg-amber-50 border border-amber-300 text-amber-900 rounded-lg px-4 py-3 text-sm mb-4">
                    Para enviar complete: {{ $pendientes->pluck('titulo')->join(', ', ' y ') }}.
                </div>
            @endif

            <label class="flex gap-3 text-sm">
                <input type="checkbox" name="acepto" value="1" class="mt-1" @disabled($pendientes->count())>
                <span>
                    Declaro que la información suministrada es verídica y autorizo al {{ config('matriculas.colegio.nombre') }}
                    el tratamiento de los datos personales conforme a la Ley 1581 de 2012.
                </span>
            </label>
            @error('acepto') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

            <button class="btn-primario mt-4 disabled:opacity-40" @disabled($pendientes->count())>Enviar solicitud de matrícula</button>
        </form>
    @endunless
</div>
@endsection
