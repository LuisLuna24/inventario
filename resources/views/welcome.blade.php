@php
    $number = preg_replace('/\D/', '', (string) config('services.whatsapp.number'));
    $whatsapp = $number
        ? 'https://wa.me/'.$number.'?text='.rawurlencode('Hola, quiero cotizar un trabajo con Two Brothers.')
        : null;

    $services = [
        ['file' => 'servicio-auto.jpg', 'title' => 'Wrap para auto', 'text' => 'Cambia color y estilo de tu carro, completo o por piezas.'],
        ['file' => 'servicio-moto.jpg', 'title' => 'Wrap para moto', 'text' => 'Tanque, carenados y salpicaderas con el diseño que traes en mente.'],
        ['file' => 'servicio-stickers.jpg', 'title' => 'Stickers de corte en vinil', 'text' => 'Mayoreo y menudeo, desde una pieza para ti hasta lotes para tu negocio.'],
        ['file' => 'servicio-personalizados.jpg', 'title' => 'Personalizados', 'text' => 'Tazas, playeras, sudaderas y más, con tu diseño o tu logo.'],
    ];

    $categories = ['auto' => 'Wrap auto', 'moto' => 'Wrap moto', 'stickers' => 'Stickers', 'personalizados' => 'Personalizados'];

    // Obras de ejemplo: cambia título, descripción y coloca la foto en public/img/landing/.
    $works = [
        ['file' => 'obra-auto-1.jpg', 'cat' => 'auto', 'title' => 'Cambio de color completo', 'text' => 'Ejemplo de wrap integral para auto.'],
        ['file' => 'obra-moto-1.jpg', 'cat' => 'moto', 'title' => 'Carenado con gráficos', 'text' => 'Ejemplo de gráficos en vinil sobre carenado de moto.'],
        ['file' => 'obra-sticker-1.jpg', 'cat' => 'stickers', 'title' => 'Sticker de corte', 'text' => 'Ejemplo de sticker recortado a la forma del diseño.'],
        ['file' => 'obra-personalizado-1.jpg', 'cat' => 'personalizados', 'title' => 'Taza personalizada', 'text' => 'Ejemplo de taza con diseño del cliente.'],
        ['file' => 'obra-auto-2.jpg', 'cat' => 'auto', 'title' => 'Detalles en techo y espejos', 'text' => 'Ejemplo de wrap por piezas para auto.'],
        ['file' => 'obra-moto-2.jpg', 'cat' => 'moto', 'title' => 'Tanque personalizado', 'text' => 'Ejemplo de wrap en tanque de moto.'],
        ['file' => 'obra-sticker-2.jpg', 'cat' => 'stickers', 'title' => 'Lote para negocio', 'text' => 'Ejemplo de stickers producidos por volumen.'],
        ['file' => 'obra-personalizado-2.jpg', 'cat' => 'personalizados', 'title' => 'Playera o sudadera', 'text' => 'Ejemplo de prenda con diseño personalizado.'],
    ];

    $finishes = [
        ['file' => 'acabado-tornasol.jpg', 'title' => 'Tornasol', 'text' => 'El color cambia según le pega la luz.'],
        ['file' => 'acabado-mate.jpg', 'title' => 'Mate', 'text' => 'Superficie sobria, sin reflejos.'],
        ['file' => 'acabado-reflejante.jpg', 'title' => 'Reflejante', 'text' => 'Devuelve la luz que recibe de noche.'],
        ['file' => 'acabado-metalico.jpg', 'title' => 'Metálico', 'text' => 'Brillo con apariencia de metal.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Wrap para auto y moto, stickers de corte en vinil por mayoreo y menudeo, y personalizados.">
    <meta name="theme-color" content="#080b18">
    <title>Two Brothers · Vinil, wrap y personalizados</title>

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">

    <script>
        try {
            document.documentElement.classList.toggle('light', localStorage.getItem('flux.appearance') === 'light');
            if (!sessionStorage.getItem('tb-intro') && matchMedia('(prefers-reduced-motion: no-preference)').matches) {
                document.documentElement.classList.add('intro-on');
            }
        } catch (e) {}
    </script>

    @fonts
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body>
    <div id="intro" aria-label="Presentación de Two Brothers">
        <p class="intro-name" aria-hidden="true">
            <span><span class="intro-word">Two</span></span>
            <span><span class="intro-word text-accent">Brothers</span></span>
        </p>
        <button type="button" class="btn btn-secondary" id="intro-skip">Saltar</button>
    </div>

    <a href="#contenido" class="skip-link">Saltar al contenido</a>

    <header class="shell flex min-h-18 items-center justify-between gap-4 py-2">
        <a href="#contenido" class="wordmark">Two <span class="text-accent">Brothers</span></a>
        <nav aria-label="Principal" class="flex items-center gap-2">
            <a class="nav-link max-md:hidden" href="#servicios">Servicios</a>
            <a class="nav-link max-md:hidden" href="#trabajos">Trabajos</a>
            <a class="nav-link max-md:hidden" href="#contacto">Contacto</a>
            <button type="button" id="theme-toggle" class="btn btn-secondary btn-icon">
                <svg class="icon-sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg class="icon-moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>
            </button>
            @if (Route::has('login'))
                @auth
                    <a class="btn btn-secondary" href="{{ route('dashboard') }}">Panel</a>
                @else
                    <a class="btn btn-secondary" href="{{ route('login') }}">Entrar</a>
                @endauth
            @endif
        </nav>
    </header>

    <main id="contenido">
        <section class="hero grid grid-cols-12" aria-labelledby="hero-title">
            <div class="col-span-12 flex flex-col justify-center gap-6 px-4 py-8 max-lg:order-2 sm:px-8 lg:col-span-6 lg:gap-8 lg:px-16 2xl:px-24">
                <h1 id="hero-title" class="hero-title" data-hero>Tu idea en vinil, hecha para <span class="text-accent">destacar</span></h1>
                <p class="lead" data-hero>Wrap para auto y moto, stickers de corte por mayoreo y menudeo, y personalizados.</p>
                <div class="flex flex-wrap items-center gap-4" data-hero>
                    @if ($whatsapp)
                        <a class="btn btn-primary" href="{{ $whatsapp }}" target="_blank" rel="noopener">Cotizar por WhatsApp</a>
                    @else
                        <span class="btn btn-primary" aria-disabled="true">Cotizar por WhatsApp (número pendiente)</span>
                    @endif
                    <a class="btn btn-secondary" href="#trabajos">Ver trabajos</a>
                </div>
            </div>
            <div class="hero-photo col-span-12 lg:col-span-6">
                @include('partials.landing-photo', ['file' => 'hero.jpg', 'label' => 'Moto o auto con wrap (hero)', 'eager' => true])
            </div>
        </section>

        <section id="servicios" class="gallery" aria-labelledby="servicios-title">
            <div class="shell flex flex-wrap items-end justify-between gap-4">
                <h2 id="servicios-title" class="section-title">Lo que hacemos con vinil</h2>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn btn-secondary" data-service="-1">Anterior</button>
                    <button type="button" class="btn btn-secondary" id="services-toggle">Pausar</button>
                    <button type="button" class="btn btn-secondary" data-service="1">Siguiente</button>
                </div>
            </div>
            <div class="gallery-view" tabindex="0" role="region" aria-label="Carrusel de servicios">
                <ul class="gallery-track">
                    @foreach ($services as $service)
                        <li class="panel">
                            @include('partials.landing-photo', ['file' => $service['file'], 'label' => $service['title']])
                            <div>
                                <h3>{{ $service['title'] }}</h3>
                                <p>{{ $service['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section id="trabajos" class="shell section" aria-labelledby="trabajos-title">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between" data-reveal>
                <h2 id="trabajos-title" class="section-title">Trabajos</h2>
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar trabajos">
                    <button type="button" class="chip" data-filter="todos" aria-pressed="true">Todos</button>
                    @foreach ($categories as $key => $label)
                        <button type="button" class="chip" data-filter="{{ $key }}" aria-pressed="false">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <ul class="grid grid-cols-12 gap-4 lg:gap-6">
                @foreach ($works as $work)
                    <li class="col-span-12 sm:col-span-6 lg:col-span-3" data-cat="{{ $work['cat'] }}" data-reveal>
                        <button type="button" class="work" aria-haspopup="dialog"
                            data-title="{{ $work['title'] }}" data-category="{{ $categories[$work['cat']] }}" data-text="{{ $work['text'] }}">
                            <span class="work-media">
                                @include('partials.landing-photo', ['file' => $work['file'], 'label' => $work['title']])
                            </span>
                            <span class="work-title">{{ $work['title'] }}</span>
                            <span class="work-category">{{ $categories[$work['cat']] }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="section carousel" aria-labelledby="acabados-title">
            <div class="shell flex flex-wrap items-end justify-between gap-4" data-reveal>
                <div class="flex flex-col gap-2">
                    <h2 id="acabados-title" class="section-title">Elige el acabado</h2>
                    <p class="lead">Arrastra para verlos.</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="btn btn-secondary" data-slide="-1">Anterior</button>
                    <button type="button" class="btn btn-secondary" data-slide="1">Siguiente</button>
                </div>
            </div>
            <div class="carousel-view">
                <ul class="carousel-track">
                    @foreach ($finishes as $finish)
                        <li class="slide">
                            @include('partials.landing-photo', ['file' => $finish['file'], 'label' => 'Acabado '.mb_strtolower($finish['title'])])
                            <h3>{{ $finish['title'] }}</h3>
                            <p>{{ $finish['text'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    </main>

    <footer id="contacto" class="footer">
        <p class="footer-mark" aria-hidden="true">Two Brothers</p>
        <div class="footer-body shell grid grid-cols-12 gap-8">
            <div class="col-span-12 flex flex-col items-start gap-6 lg:col-span-6">
                <h2 class="section-title">Cuéntanos tu idea</h2>
                @if ($whatsapp)
                    <a class="btn btn-secondary" href="{{ $whatsapp }}" target="_blank" rel="noopener">Escribir al {{ preg_replace('/^52(\d{2})(\d{4})(\d{4})$/', '+52 $1 $2 $3', $number) }}</a>
                @endif
            </div>
            <dl class="col-span-12 grid grid-cols-2 gap-6 lg:col-span-6">
                @foreach (['Dirección', 'Horario', 'Instagram', 'Facebook', 'TikTok'] as $field)
                    <div>
                        <dt>{{ $field }}</dt>
                        <dd>Por confirmar</dd>
                    </div>
                @endforeach
            </dl>
            <p class="col-span-12 text-muted">© {{ date('Y') }} Two Brothers</p>
        </div>
    </footer>

    <dialog id="work-dialog" aria-labelledby="dialog-title">
        <div class="dialog-box">
            <div class="dialog-media"></div>
            <div class="flex flex-col items-start gap-4 p-6 lg:p-8">
                <form method="dialog" class="self-end">
                    <button class="btn btn-secondary" aria-label="Cerrar detalle">
                        <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M3 3l10 10M13 3L3 13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </button>
                </form>
                <h2 id="dialog-title" class="dialog-title"></h2>
                <p class="dialog-category text-accent"></p>
                <p class="dialog-text lead"></p>
            </div>
        </div>
    </dialog>
</body>
</html>
