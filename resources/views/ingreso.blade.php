@extends('layouts.app')

@section('titulo', 'Ingreso')

@section('contenido')
<div class="grid lg:grid-cols-2 gap-6 lg:gap-10 items-stretch max-w-5xl mx-auto lg:mt-4">

    {{-- Bienvenida --}}
    <section class="relative overflow-hidden rounded-2xl bg-cbi-azul text-white p-6 sm:p-8 shadow-lg">
        <img src="{{ asset('images/escudo.png') }}" alt="" aria-hidden="true"
             class="absolute -right-10 -bottom-10 w-64 opacity-10 pointer-events-none select-none">

        <div class="relative">
            <span class="inline-block bg-cbi-rojo text-white text-[11px] font-bold uppercase tracking-wider px-3 py-1 rounded-full">
                Año lectivo {{ config('matriculas.anio') }}
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold mt-4 leading-tight">
                Matricule a su hijo desde casa
            </h1>
            <p class="text-blue-100 mt-3 text-sm sm:text-base">
                Actualice la información, cargue los documentos y solo acérquese al colegio a
                <b class="text-white">firmar el contrato</b>.
            </p>

            <ol class="mt-8 space-y-4">
                @foreach([
                    ['Ingrese', 'Con el documento del estudiante y el código de orden de matrícula que le enviamos por correo.'],
                    ['Diligencie', 'Revise o complete los datos del estudiante y la familia, y cargue los documentos.'],
                    ['Firme', 'Cuando secretaría apruebe la solicitud, acérquese a firmar el contrato y el pagaré.'],
                ] as [$titulo, $texto])
                    <li class="flex gap-4">
                        <span class="shrink-0 w-9 h-9 rounded-full bg-white text-cbi-azul font-titulo font-extrabold grid place-items-center">
                            {{ $loop->iteration }}
                        </span>
                        <div>
                            <p class="font-bold">{{ $titulo }}</p>
                            <p class="text-sm text-blue-100">{{ $texto }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Formulario --}}
    <section class="flex flex-col gap-4">
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <div class="px-6 pt-6 text-center">
                <img src="{{ asset('images/escudo.png') }}" alt="Escudo {{ config('matriculas.colegio.nombre') }}" class="h-20 w-auto mx-auto">
                <h2 class="text-lg font-extrabold text-cbi-azul mt-3">Ingreso de familias</h2>
                <p class="text-xs text-gray-500">Estudiantes antiguos y nuevos admitidos</p>
            </div>

            <form method="POST" action="{{ route('ingresar') }}" class="p-6 space-y-4">
                @csrf

                @if(session('no_encontrado'))
                    <div class="bg-amber-50 border border-amber-300 text-amber-900 rounded-lg px-4 py-3 text-sm">
                        <p class="font-semibold">No encontramos un estudiante con esos datos.</p>
                        <ul class="list-disc list-inside mt-1 space-y-0.5 text-xs">
                            <li>Revise el número de documento y el código de orden (8 letras y números, como aparece en el correo).</li>
                            <li>Si no recibió el correo o perdió el código, comuníquese con la secretaría del colegio.</li>
                        </ul>
                    </div>
                @endif

                <div>
                    <label for="documento" class="block text-sm font-bold text-gray-700 mb-1">Documento del estudiante</label>
                    <input id="documento" name="documento" inputmode="numeric" autocomplete="off" value="{{ old('documento') }}"
                           placeholder="Tarjeta de identidad o registro civil"
                           class="campo !py-2.5 @error('documento') border-red-400 @enderror">
                    @error('documento') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="codigo" class="block text-sm font-bold text-gray-700 mb-1">Código de orden de matrícula</label>
                    <input id="codigo" name="codigo" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="9"
                           value="{{ old('codigo') }}" placeholder="Ej.: K7QM-4TZP"
                           class="campo !py-2.5 font-mono uppercase tracking-widest @error('codigo') border-red-400 @enderror">
                    <p class="text-[11px] text-gray-400 mt-1">Llega en el correo con la orden de matrícula.</p>
                    @error('codigo') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <button class="btn-acento w-full !py-3 text-base">Ingresar</button>

                <p class="text-xs text-gray-400 text-center">
                    Sus datos están protegidos conforme a la Ley 1581 de 2012.
                </p>
            </form>
        </div>

        @if($demo)
            <div class="bg-white/70 border border-dashed border-gray-300 rounded-xl p-4 text-xs text-gray-600">
                <p class="font-bold text-gray-700 mb-2">Modo prueba · casos disponibles</p>
                <table class="w-full">
                    <thead class="text-gray-400"><tr><th class="text-left">Caso</th><th class="text-left">Documento</th><th class="text-left">Código</th></tr></thead>
                    <tbody>
                        @foreach(\App\Services\FuenteDemo::CASOS as $clave => $c)
                            <tr class="cursor-pointer hover:text-cbi-azul" onclick="document.getElementById('documento').value='{{ $c['documento'] }}';document.getElementById('codigo').value='{{ $c['codigo_orden'] }}'">
                                <td class="py-0.5">
                                    {{ ['A-2201' => 'Antiguo habilitado', 'A-1874' => 'Antiguo con retención', 'A-0951' => 'Antiguo grado 11', 'N-ADM0042' => 'Nuevo a Transición', 'N-ADM0057' => 'Nuevo a Pre-Jardín'][$clave] ?? $clave }}
                                </td>
                                <td class="font-mono">{{ $c['documento'] }}</td>
                                <td class="font-mono">{{ $c['codigo_orden'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-2 text-gray-400">Clic en una fila para llenar el formulario.</p>
            </div>
        @endif
    </section>
</div>
@endsection
