@php
    use App\Matrices\Irritacion;
    use App\Matrices\Percepcion;
    use App\Matrices\Potencialidad;
    use App\Matrices\Producto\Catalogo;
    use App\Matrices\Registro;
    use App\Models\VocacionTuristicaTerritorio;

    // Las lecturas del ejemplo salen de las mismas funciones que clasifican
    // una zona de verdad: la portada no puede prometer un veredicto que la
    // aplicación no daría con esas cifras.
    $ejemplo = [
        ['Vocación del territorio', '2.24', VocacionTuristicaTerritorio::vocacionPara(2.24), 'bg-green-500'],
        ['Potencialidad turística', 'FN 1.42 · FX 0.87', Potencialidad::cuadrante(1.42, 0.87), 'bg-amber-500'],
        ['Percepción de la localidad', '71.5 %', Percepcion::interpretacion(0.715), 'bg-green-500'],
        ['Irritación turística', '2.17 · 2.83', Irritacion::clasificar(2.83), 'bg-green-500'],
    ];

    $modulos = [
        ['Diagnóstico', 'Cómo es el territorio y qué vocación tiene, además del inventario de sus recursos.', Registro::GRUPOS, Registro::deGrupo(...)],
        ['Producto', 'Qué ofrece la zona, qué vive quien la visita y a qué mercado se dirige.', Catalogo::GRUPOS, Catalogo::deGrupo(...)],
    ];

    $pasos = [
        ['Se crea la zona', 'El administrador la da de alta con su jefe de zona y su equipo.'],
        ['El equipo llena las matrices', 'Entre todos, y guardando a medias cuando haga falta: el avance se ve criterio a criterio.'],
        ['El jefe de zona valida', 'Revisa cada matriz y la cierra. Si hay que corregir algo, puede reabrirla.'],
        ['La zona tiene sus fichas', 'Un PDF por módulo con el resultado de cada matriz validada, listo para compartir.'],
    ];

    $redes = [
        'Facebook'  => 'https://www.facebook.com/uazuay',
        'Instagram' => 'https://www.instagram.com/uda.oficial/',
        'X'         => 'https://twitter.com/uazuay/',
        'LinkedIn'  => 'https://ec.linkedin.com/school/universidad-del-azuay/',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="motion-safe:scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UDAExplore · Evaluación del potencial turístico</title>
    <meta name="description" content="Herramienta de la Universidad del Azuay para evaluar el potencial turístico de un territorio con treinta matrices en dos módulos, Diagnóstico y Producto, un equipo por zona y fichas de resultados.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans text-gray-900 antialiased bg-gray-50">
    <header class="bg-white border-b border-gray-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2 text-lg font-bold">
                <img src="{{ asset('images/ecuador.png') }}" alt="" class="h-9 w-auto">
                UDAExplore
            </a>
            <nav class="flex items-center gap-6 text-sm font-medium text-gray-600" aria-label="Principal">
                <a href="#matrices" class="hidden sm:inline hover:text-gray-900">Qué se evalúa</a>
                <a href="#proceso" class="hidden sm:inline hover:text-gray-900">Cómo se trabaja</a>
                <a href="#contacto" class="hidden sm:inline hover:text-gray-900">Contacto</a>
                @auth
                    <x-boton :href="route('dashboard')">Ir al panel</x-boton>
                @else
                    <x-boton :href="route('login')">Iniciar sesión</x-boton>
                @endauth
            </nav>
        </div>
    </header>

    <main>
        <section class="bg-white border-b border-gray-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-14 lg:py-20 grid lg:grid-cols-2 gap-12 items-center">
                <div>
                    <h1 class="text-4xl sm:text-5xl font-bold tracking-tight leading-tight text-balance">Evalúa el potencial turístico de un territorio</h1>
                    <p class="mt-5 text-lg text-gray-600 max-w-xl">
                        Treinta matrices en dos módulos, un equipo por zona y un resultado listo para compartir.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        @auth
                            <x-boton :href="route('dashboard')" tamano="grande">Ir al panel</x-boton>
                        @else
                            <x-boton :href="route('login')" tamano="grande">Iniciar sesión</x-boton>
                        @endauth
                        <x-boton href="#matrices" variante="secundario" tamano="grande">Ver qué se evalúa</x-boton>
                    </div>
                    @guest
                        <p class="mt-4 text-sm text-gray-500">Las cuentas las crea el administrador.</p>
                    @endguest
                </div>

                <x-tarjeta :padding="false" class="overflow-hidden">
                    <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between text-sm">
                        <span class="font-semibold">Resultados de una zona</span>
                        <span class="text-gray-500">Ejemplo</span>
                    </div>
                    <dl class="divide-y divide-gray-100">
                        @foreach($ejemplo as [$matriz, $cifra, $lectura, $punto])
                            <div class="px-5 py-4">
                                <dt class="flex flex-wrap justify-between gap-x-4 text-sm text-gray-500">
                                    <span>{{ $matriz }}</span>
                                    <span class="tabular-nums">{{ $cifra }}</span>
                                </dt>
                                <dd class="mt-1 flex items-center gap-2 font-semibold">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $punto }}" aria-hidden="true"></span>
                                    {{ $lectura }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </x-tarjeta>
            </div>
        </section>

        <section id="matrices" class="max-w-6xl mx-auto px-4 sm:px-6 py-16 scroll-mt-4">
            <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">Qué se evalúa</h2>
            <p class="mt-3 text-gray-600 max-w-2xl">Cada matriz mira la zona desde un ángulo distinto y da su propio resultado.</p>

            {{-- Del Registro y del Catálogo, no escritas a mano: una matriz nueva aparece
                 aquí sola, y ninguna puede llamarse distinto que dentro. --}}
            @foreach($modulos as [$modulo, $resumen, $grupos, $deGrupo])
            <h3 class="mt-10 text-xl font-bold">{{ $modulo }}</h3>
            <p class="mt-1 text-gray-600">{{ $resumen }}</p>
            <div class="mt-4 divide-y divide-gray-200 border-y border-gray-200">
                @foreach($grupos as $clave => $grupo)
                    <div class="py-6 grid sm:grid-cols-3 gap-4">
                        <h4 class="font-semibold">{{ $grupo['titulo'] }}</h4>
                        <ul class="sm:col-span-2 grid sm:grid-cols-2 gap-3">
                            @foreach($deGrupo($clave) as $entrada)
                                <li class="flex items-center gap-3 text-gray-700">
                                    <x-icono :nombre="$entrada['icono']" class="w-5 h-5 shrink-0 text-indigo-600" />
                                    {{ $entrada['nombre'] }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            @endforeach
        </section>

        <section id="proceso" class="bg-white border-y border-gray-200 scroll-mt-4">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16">
                <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">Cómo se trabaja</h2>
                <ol class="mt-8 grid sm:grid-cols-2 lg:grid-cols-4 gap-8">
                    @foreach($pasos as [$titulo, $texto])
                        <li>
                            <span class="flex items-center justify-center w-8 h-8 rounded-full bg-indigo-600 text-white text-sm font-bold" aria-hidden="true">{{ $loop->iteration }}</span>
                            <h3 class="mt-4 font-semibold">{{ $titulo }}</h3>
                            <p class="mt-1 text-sm text-gray-600 leading-relaxed">{{ $texto }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    </main>

    <footer id="contacto" class="max-w-6xl mx-auto px-4 sm:px-6 py-12 scroll-mt-4">
        <div class="grid sm:grid-cols-2 gap-8 text-sm text-gray-600">
            <div>
                <h2 class="font-semibold text-gray-900">Universidad del Azuay</h2>
                <address class="mt-2 not-italic leading-relaxed">
                    Av. 24 de Mayo 7-77 y Hernán Malo<br>
                    Cuenca, Ecuador
                </address>
                <p class="mt-3"><a href="tel:+59374091000" class="underline hover:text-gray-900">(593) 7 409 1000</a></p>
                <p class="mt-1"><a href="mailto:comunica@uazuay.edu.ec" class="underline hover:text-gray-900">comunica@uazuay.edu.ec</a></p>
            </div>
            <div class="sm:text-right">
                <h2 class="font-semibold text-gray-900">La universidad en redes</h2>
                <ul class="mt-2 flex flex-wrap sm:justify-end gap-x-5 gap-y-2">
                    @foreach($redes as $red => $enlace)
                        <li><a href="{{ $enlace }}" rel="noopener" class="underline hover:text-gray-900">{{ $red }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <p class="mt-10 text-sm text-gray-500">© {{ date('Y') }} Universidad del Azuay</p>
    </footer>
</body>
</html>
