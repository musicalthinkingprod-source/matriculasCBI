@extends('layouts.matricula', ['pasoActual' => 'inicio'])

@section('titulo', 'Inicio')

@section('paso')
@php $ingreso = $solicitud->ingreso(); @endphp

@if($solicitud->enviada())
    @php
        $proceso    = $solicitud->proceso();
        $aprobada   = in_array($proceso, ['lista_firma', 'matriculado'], true);
        $firmada    = $proceso === 'matriculado';
        $rechazados = collect($solicitud->documentos())->filter(fn ($d) => $d['estado'] === 'rechazado');
        $firmante   = $solicitud->firmante();
        $paso = fn ($hecho, $actual, $n) => $hecho
            ? '<span class="w-6 h-6 rounded-full bg-cbi-azul text-white grid place-items-center text-xs shrink-0">✓</span>'
            : '<span class="w-6 h-6 rounded-full ' . ($actual ? 'bg-amber-400 text-white' : 'bg-gray-200 text-gray-500') . ' grid place-items-center text-xs shrink-0">' . $n . '</span>';
    @endphp
    <div class="bg-white rounded-xl shadow p-6">
        @if($firmada)
            <div class="w-12 h-12 rounded-full bg-green-100 text-green-600 grid place-items-center text-2xl mb-4">🎓</div>
            <h1 class="text-xl font-bold">¡Matrícula completa!</h1>
            <p class="text-sm text-gray-600 mt-2">
                <b>{{ $ingreso['nombre'] }}</b> quedó matriculado(a) en el {{ config('matriculas.colegio.nombre') }} para {{ config('matriculas.anio') }}.
                Código del estudiante: <b>{{ $solicitud->codigo() }}</b>.
            </p>
        @elseif($aprobada)
            <div class="w-12 h-12 rounded-full bg-green-100 text-green-600 grid place-items-center text-2xl mb-4">✓</div>
            <h1 class="text-xl font-bold">¡Su matrícula fue aprobada!</h1>
            <p class="text-sm text-gray-600 mt-2">
                Revisamos la información y los documentos de <b>{{ $ingreso['nombre'] }}</b> y todo está en orden.
            </p>
        @else
            <div class="w-12 h-12 rounded-full bg-green-100 text-green-600 grid place-items-center text-2xl mb-4">✓</div>
            <h1 class="text-xl font-bold">¡Solicitud enviada!</h1>
            <p class="text-sm text-gray-600 mt-2">
                Recibimos la información de <b>{{ $ingreso['nombre'] }}</b>. La secretaría está revisando los datos y los documentos.
            </p>
        @endif

        <ol class="mt-6 space-y-3 text-sm">
            <li class="flex gap-3">{!! $paso(true, false, 1) !!} Formulario y documentos enviados</li>
            <li class="flex gap-3">{!! $paso($aprobada, ! $aprobada, 2) !!} Revisión por secretaría
                @unless($aprobada)<span class="text-gray-400">(en curso)</span>@endunless</li>
            <li class="flex gap-3">{!! $paso($firmada, $aprobada && ! $firmada, 3) !!} Firma de la matrícula en el colegio</li>
        </ol>

        @if($rechazados->isNotEmpty() && ! $aprobada)
            <div class="mt-6 bg-red-50 border border-red-300 rounded-lg p-4 text-sm text-red-800">
                <b>Debe corregir {{ $rechazados->count() }} documento(s).</b> La secretaría le dejó el motivo en cada uno.
                <a href="{{ route('matricula.documentos') }}" class="underline font-semibold">Ir a documentos →</a>
            </div>
        @endif

        @if($aprobada && ! $firmada)
            <div class="mt-6 bg-green-50 border border-green-300 rounded-lg p-4 text-sm text-green-900">
                <p class="font-bold text-base mb-1">Ya puede acercarse al colegio a firmar</p>
                Puede acercarse <b>{{ config('matriculas.firma.fechas') }}</b>, <b>{{ config('matriculas.firma.horario') }}</b>,
                a firmar la documentación correspondiente para culminar la matrícula.
                <ul class="list-disc list-inside mt-2 space-y-0.5">
                    <li>Código del estudiante: <b>{{ $solicitud->codigo() }}</b></li>
                    @if($firmante)<li>Debe asistir: <b>{{ $firmante }}</b>, con su cédula original.</li>@endif
                </ul>
            </div>
        @elseif(! $aprobada)
            <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4 text-sm text-cbi-azul">
                Cuando la revisión termine, aquí mismo le indicaremos cuándo acercarse a <b>firmar la matrícula</b>.
                Debe asistir quien se registró como firmante, con su cédula original.
            </div>
        @endif

        <a href="{{ route('matricula.resumen') }}" class="btn-secundario mt-6">Ver lo que envié</a>
    </div>
@else
    <div class="bg-white rounded-xl shadow p-6">
        <h1 class="text-xl font-bold">Hola, familia de {{ $ingreso['nombre'] }}</h1>
        <p class="text-sm text-gray-600 mt-2">
            @if($ingreso['tipo'] === 'antiguo')
                Ya tenemos la información que nos entregaron antes. Revísela paso a paso, <b>corrija lo que haya cambiado</b>
                (dirección, teléfonos, EPS, correos…) y complete lo que falte.
            @else
                ¡Bienvenidos al {{ config('matriculas.colegio.nombre') }}! Complete la información del estudiante y su familia
                paso a paso. Puede guardar y continuar después.
            @endif
        </p>

        <div class="grid sm:grid-cols-2 gap-3 mt-6">
            @foreach($solicitud->pasos() as $clave => $p)
                <a href="{{ $p['ruta'] }}" class="flex items-center justify-between border rounded-lg px-4 py-3 hover:border-cbi-azul hover:bg-cbi-crema transition">
                    <span class="text-sm font-medium">{{ $loop->iteration }}. {{ $p['titulo'] }}</span>
                    @if($p['completo'])
                        <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full">Completo</span>
                    @else
                        <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full">Pendiente</span>
                    @endif
                </a>
            @endforeach
        </div>

        @php $primero = collect($solicitud->pasos())->firstWhere('completo', false); @endphp
        <div class="mt-6 flex gap-3">
            @if($primero)
                <a href="{{ $primero['ruta'] }}" class="btn-primario">Continuar: {{ $primero['titulo'] }} →</a>
            @else
                <a href="{{ route('matricula.resumen') }}" class="btn-primario">Revisar y enviar →</a>
            @endif
        </div>
    </div>
@endif
@endsection
