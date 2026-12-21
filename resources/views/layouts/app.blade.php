<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ATLAS | @yield('titulo', 'Sistema Atlas - INCES')</title>
    @if (!empty($vite_activo))
    {{-- Vite Client solo cuando existe public/hot --}}
    <script type="module" src="http://localhost:5173/@vite/client"></script>
    @endif
    <script defer src="/lib/js/lucideIcons/lucide.min.js"></script>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdn.datatables.net" crossorigin>
    {{-- Flatpickr (CDN oficial + localización en español) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
    {{-- Estilos globales de la aplicacion --}}
    <script nonce="{{ $csp_nonce ?? '' }}">
        (function () {
            var root = document.documentElement;
            var tema = 'dark';
            var expandido = true;
            try {
                if (window.localStorage.getItem('atlas_sidebar_theme') === 'light') tema = 'light';
                if (window.localStorage.getItem('atlas_sidebar_expanded') === 'false') expandido = false;
            } catch (e) {}
            root.setAttribute('data-sidebar-theme', tema);
            root.setAttribute('data-sidebar-expanded', String(expandido));
            root.setAttribute('data-sidebar-boot', '1');
        })();
    </script>
    <link rel="stylesheet" href="/css/app.css">
    <link rel="stylesheet" href="/css/output.css">
    {{-- FAVICON --}}
    <link rel="shortcut icon" href="/assets/icons/favicon.webp" type="image/x-icon">

    @stack('styles')
    {{-- Inyección de css de las vistas --}}
</head>
<body class="bg-atlas-canvas text-zinc-900 antialiased">
    @yield('menu_lateral')
    @hasSection('header')
        <main id="main-content" class="@yield('main_class', 'flex-1 h-screen overflow-y-auto') bg-transparent! flex flex-col px-4! sm:px-5! md:px-6! pt-4! pb-4!">
            @yield('header')
            <div data-bento-shell class="flex-1 w-full">
                @yield('contenido')
            </div>
            @include('layouts.footer')
        </main>
    @else
        <main id="main-content" class="@yield('main_class') bg-transparent!">
            @yield('contenido')
        </main>
    @endif
    @include('components.templates.estados_modal')
    {{-- Motor global de animaciones y rastreo de disparadores --}}
    <script type="module" src="/js/utils/animaciones.js"></script>
    {{-- Controlador global para dropdowns "Opciones" --}}
    <script type="module" src="/js/components/dropdown/dropdownOpciones.js"></script>
    {{-- Inyección de scripts --}}
    @stack('scripts')
    <script nonce="{{ $csp_nonce ?? '' }}">
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>
