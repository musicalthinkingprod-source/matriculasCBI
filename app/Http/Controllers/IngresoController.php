<?php

namespace App\Http\Controllers;

use App\Contracts\FuenteMatricula;
use Illuminate\Http\Request;

class IngresoController extends Controller
{
    public function formulario()
    {
        if (session('ingreso')) {
            return redirect()->route('matricula.inicio');
        }

        return view('ingreso', [
            'demo' => config('matriculas.fuente') === 'demo',
        ]);
    }

    public function ingresar(Request $request, FuenteMatricula $fuente)
    {
        // Acepta el código con o sin guion, en mayúsculas o minúsculas
        $codigo = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->input('codigo')));
        $request->merge(['codigo' => strlen($codigo) === 8 ? substr($codigo, 0, 4) . '-' . substr($codigo, 4) : $codigo]);

        $datos = $request->validate([
            'documento' => ['required', 'digits_between:6,15'],
            'codigo'    => ['required', 'regex:/^[A-Z0-9]{4}-[A-Z0-9]{4}$/'],
        ], [
            'documento.required'       => 'Escriba el número de documento del estudiante.',
            'documento.digits_between' => 'El documento debe tener solo números (entre 6 y 15 dígitos).',
            'codigo.required'          => 'Escriba el código de orden de matrícula que le llegó por correo.',
            'codigo.regex'             => 'El código tiene 8 letras y números, por ejemplo K7QM-4TZP.',
        ]);

        $ingreso = $fuente->identificar($datos['documento'], $datos['codigo']);

        if (! $ingreso) {
            return back()->withInput()->with('no_encontrado', true);
        }

        $request->session()->regenerate();
        session(['ingreso' => $ingreso]);

        return redirect()->route($ingreso['habilitado'] ? 'matricula.inicio' : 'no_habilitado');
    }

    public function noHabilitado()
    {
        $ingreso = session('ingreso');
        if (! $ingreso) {
            return redirect()->route('ingreso');
        }
        if ($ingreso['habilitado']) {
            return redirect()->route('matricula.inicio');
        }

        return view('no-habilitado', compact('ingreso'));
    }

    public function salir(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('ingreso');
    }
}
