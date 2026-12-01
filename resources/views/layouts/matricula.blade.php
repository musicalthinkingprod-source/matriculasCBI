@extends('layouts.app')

{{-- Marco del formulario: pasos a la izquierda, contenido a la derecha. Requiere $solicitud. --}}
@section('contenido')
@php
    $pasos = $solicitud->pasos();
    $hechos = collect($pasos)->where('completo', true)->count();
    $ingreso = $solicitud->ingreso();
    $actual = $pasoActual ?? null;
@endphp

<div class="grid lg:grid-cols-[260px_1fr] gap-6">

    <aside class="space-y-4">
        <div class="bg-white rounded-xl shadow p-4">
            <p class="text-xs text-gray-500">Matrícula para</p>
            <p class="font-bold text-cbi-azul">{{ config('matriculas.grados')[$ingreso['grado_matricula']] ?? '—' }} · {{ config('matriculas.anio') }}</p>
            @if($ingreso['tipo'] === 'antiguo')
                <p class="text-[11px] text-gray-400 mt-1">Sujeto a la promoción del año en curso.</p>
            @endif
            <div class="mt-3 h-2 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-full bg-cbi-rojo" style="width: {{ round($hechos / count($pasos) * 100) }}%"></div>
            </div>
            <p class="text-xs text-gray-500 mt-1">{{ $hechos }} de {{ count($pasos) }} pasos completos</p>
        </div>

        <nav class="bg-white rounded-xl shadow p-2 text-sm">
            <a href="{{ route('matricula.inicio') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg {{ $actual === 'inicio' ? 'bg-blue-50 text-cbi-azul font-semibold' : 'hover:bg-gray-50' }}">
                <span class="w-6 h-6 grid place-items-center rounded-full bg-gray-100 text-xs">⌂</span> Inicio
            </a>
            @foreach($pasos as $clave => $p)
                <a href="{{ $p['ruta'] }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg {{ $actual === $clave ? 'bg-blue-50 text-cbi-azul font-semibold' : 'hover:bg-gray-50' }}">
                    <span class="w-6 h-6 grid place-items-center rounded-full text-xs font-bold
                        {{ $p['completo'] ? 'bg-cbi-azul text-white' : 'bg-gray-100 text-gray-500' }}">
                        {{ $p['completo'] ? '✓' : $loop->iteration }}
                    </span>
                    {{ $p['titulo'] }}
                </a>
            @endforeach
            <a href="{{ route('matricula.resumen') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg {{ $actual === 'resumen' ? 'bg-blue-50 text-cbi-azul font-semibold' : 'hover:bg-gray-50' }}">
                <span class="w-6 h-6 grid place-items-center rounded-full bg-gray-100 text-xs">➜</span> Revisar y enviar
            </a>
        </nav>
    </aside>

    <section>
        @if($solicitud->enviada() && $actual !== 'inicio')
            <div class="mb-4 bg-blue-50 border border-blue-200 text-cbi-azul rounded-lg px-4 py-3 text-sm">
                La solicitud fue enviada el {{ \Carbon\Carbon::parse($solicitud->enviada())->format('d/m/Y \a \l\a\s H:i') }}. Solo puede consultarla.
            </div>
        @endif
        @yield('paso')
    </section>
</div>
@endsection
