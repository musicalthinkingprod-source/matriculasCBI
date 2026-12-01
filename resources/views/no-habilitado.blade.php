@extends('layouts.app')

@section('titulo', 'Matrícula no disponible')

@section('contenido')
<div class="max-w-lg mx-auto mt-4 bg-white rounded-2xl shadow-lg p-6">
    <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-600 grid place-items-center text-2xl font-bold mb-4">!</div>
    <h1 class="text-lg font-bold">La matrícula de {{ $ingreso['nombre'] }} aún no está habilitada</h1>
    <p class="text-sm text-gray-600 mt-2">Encontramos al estudiante, pero hay asuntos pendientes antes de continuar:</p>

    <ul class="mt-4 space-y-2">
        @foreach($ingreso['motivos'] as $motivo)
            <li class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-2 text-sm text-amber-900">{{ $motivo }}</li>
        @endforeach
    </ul>

    <p class="text-sm text-gray-600 mt-4">
        Comuníquese con la secretaría del colegio
        @if(config('matriculas.colegio.telefono')) al {{ config('matriculas.colegio.telefono') }} @endif
        para resolverlos. Una vez resueltos podrá ingresar nuevamente con los mismos datos.
    </p>

    <form method="POST" action="{{ route('salir') }}" class="mt-6">
        @csrf
        <button class="bg-gray-100 hover:bg-gray-200 px-5 py-2 rounded-lg text-sm font-semibold">Volver</button>
    </form>
</div>
@endsection
