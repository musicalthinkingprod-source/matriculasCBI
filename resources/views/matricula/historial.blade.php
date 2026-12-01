@extends('layouts.matricula', ['pasoActual' => 'historial'])

@section('titulo', 'Historial académico')

@section('paso')
@php
    $soloLectura = (bool) $solicitud->enviada();
    $gradoMatricula = $solicitud->ingreso()['grado_matricula'];
    // Solo se piden los niveles anteriores al grado al que se matricula
    $orden = array_keys(config('matriculas.historial'));
    $limite = $gradoMatricula + 2;   // PJ = -2 → índice 0
@endphp

<form method="POST" action="{{ route('matricula.historial') }}" class="bg-white rounded-xl shadow overflow-hidden">
    @csrf
    <div class="px-6 py-4 border-b">
        <h1 class="text-lg font-bold text-cbi-azul">Historial académico</h1>
        <p class="text-sm text-gray-500 mt-0.5">Institución y año en que cursó cada grado. Si lo cursó en el CBI escriba <b>CBI</b>.</p>
    </div>

    <fieldset @disabled($soloLectura) class="p-6">
        @if($limite <= 0)
            <p class="text-sm text-gray-500">El estudiante ingresa a {{ config('matriculas.grados')[$gradoMatricula] }}; no hay grados anteriores que registrar.</p>
        @else
            <table class="w-full text-sm">
                <thead class="text-xs text-gray-500 uppercase bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left w-32">Grado</th>
                        <th class="px-3 py-2 text-left">Institución</th>
                        <th class="px-3 py-2 text-left w-28">Año</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach(array_slice($orden, 0, $limite) as $nivel)
                        <tr>
                            <td class="px-3 py-2 font-medium text-gray-600">{{ config('matriculas.historial')[$nivel] }}</td>
                            <td class="px-3 py-2">
                                <input name="INS_{{ $nivel }}" value="{{ old("INS_$nivel", $datos["INS_$nivel"] ?? '') }}" maxlength="80"
                                       class="campo @error("INS_$nivel") border-red-400 @enderror" placeholder="Institución">
                            </td>
                            <td class="px-3 py-2">
                                <input name="ANO_{{ $nivel }}" value="{{ old("ANO_$nivel", $datos["ANO_$nivel"] ?? '') }}" maxlength="4" inputmode="numeric"
                                       class="campo @error("ANO_$nivel") border-red-400 @enderror" placeholder="Año">
                                @error("ANO_$nivel") <p class="text-[11px] text-red-600 mt-0.5">{{ $message }}</p> @enderror
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </fieldset>

    <div class="px-6 py-4 bg-gray-50 border-t flex justify-between">
        <a href="{{ $solicitud->anterior('historial') }}" class="btn-secundario">← Anterior</a>
        @unless($soloLectura)
            <button class="btn-primario">Guardar y continuar →</button>
        @endunless
    </div>
</form>
@endsection
