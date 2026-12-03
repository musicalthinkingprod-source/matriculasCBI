<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B4F96">
    <title>@yield('titulo', 'Matrículas') · {{ config('matriculas.colegio.sigla') }} {{ config('matriculas.anio') }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
        // Colores tomados del escudo del CBI
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        cbi: { azul: '#0B4F96', oscuro: '#083A70', rojo: '#D7261E', rojooscuro: '#B01E17', crema: '#F5F7FB' },
                    },
                    fontFamily: {
                        sans: ['"Nunito Sans"', 'system-ui', 'sans-serif'],
                        titulo: ['Montserrat', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <style type="text/tailwindcss">
        h1, h2 { @apply font-titulo; }
        .campo { @apply w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-cbi-azul/40 focus:border-cbi-azul; }
        .btn { @apply inline-flex items-center justify-center gap-2 font-bold px-5 py-2 rounded-lg text-sm transition; }
        .btn-primario { @apply btn bg-cbi-azul hover:bg-cbi-oscuro text-white shadow-sm; }
        .btn-acento { @apply btn bg-cbi-rojo hover:bg-cbi-rojooscuro text-white shadow-sm; }
        .btn-secundario { @apply btn bg-white border border-gray-300 hover:bg-gray-50 text-gray-700; }
        .franja { background: linear-gradient(90deg, #0B4F96 0 45%, #fff 45% 55%, #D7261E 55% 100%); }
    </style>
</head>
<body class="bg-cbi-crema text-gray-800 min-h-screen flex flex-col antialiased">

    <header class="bg-white shadow-sm">
        <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
            <a href="{{ route('ingreso') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/escudo.png') }}" alt="Escudo {{ config('matriculas.colegio.nombre') }}" class="h-12 w-auto">
                <div class="leading-tight">
                    <p class="font-titulo font-extrabold text-cbi-azul text-sm sm:text-base">{{ config('matriculas.colegio.nombre') }}</p>
                    <p class="text-xs font-bold text-cbi-rojo uppercase tracking-wider">Matrículas {{ config('matriculas.anio') }}</p>
                </div>
            </a>
            @if(session('ingreso'))
                <div class="flex items-center gap-4 text-sm">
                    <div class="hidden sm:block text-right leading-tight">
                        <p class="font-bold text-cbi-oscuro">{{ session('ingreso.nombre') }}</p>
                        <p class="text-xs text-gray-500">
                            {{ session('ingreso.tipo') === 'antiguo' ? 'Estudiante antiguo · Código ' . session('ingreso.codigo') : 'Estudiante nuevo' }}
                        </p>
                    </div>
                    <form method="POST" action="{{ route('salir') }}">
                        @csrf
                        <button class="btn-secundario !px-3 !py-1.5 text-xs">Salir</button>
                    </form>
                </div>
            @endif
        </div>
        <div class="franja h-1"></div>
    </header>

    <main class="flex-1 w-full max-w-6xl mx-auto px-4 py-6">
        @if(session('ok'))
            <div class="mb-4 bg-green-50 border border-green-300 text-green-800 rounded-lg px-4 py-3 text-sm">{{ session('ok') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-50 border border-red-300 text-red-800 rounded-lg px-4 py-3 text-sm">{{ session('error') }}</div>
        @endif

        @yield('contenido')
    </main>

    <footer class="bg-cbi-oscuro text-blue-100 mt-6">
        <div class="franja h-1"></div>
        <div class="max-w-6xl mx-auto px-4 py-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/escudo.png') }}" alt="" class="h-9 w-auto">
                <div class="leading-tight">
                    <p class="font-bold text-white">{{ config('matriculas.colegio.nombre') }}</p>
                    <p class="italic text-blue-200">Peace, Love, Science and Wisdom</p>
                </div>
            </div>
            <p class="text-center sm:text-right text-blue-200">
                @if(config('matriculas.colegio.telefono')) Tel. {{ config('matriculas.colegio.telefono') }} @endif
                @if(config('matriculas.colegio.correo')) · {{ config('matriculas.colegio.correo') }} @endif
                <span class="block">© {{ date('Y') }} · Proceso de matrícula en línea</span>
            </p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
