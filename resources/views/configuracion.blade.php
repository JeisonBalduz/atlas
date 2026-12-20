@extends('layouts.app')

@section('titulo', 'Configuración')

@section('main_class', 'ml-64 flex-1 h-screen overflow-y-auto px-4 sm:px-6 md:px-10 xl:px-12 pb-8 pt-5')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
<div class="w-full max-w-none grid grid-cols-1 md:grid-cols-12 gap-4 sm:gap-6">
    {{-- Cabecera --}}
    <header class="col-span-full flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-1">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-md bg-marca px-2.5 py-1 text-xs font-semibold text-white mb-2.5">
                <i data-lucide="palette" class="w-3.5 h-3.5" aria-hidden="true"></i>
                Apariencia del entorno
            </span>
            <h1 data-animar-texto class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-zinc-900">
                Configuración de Apariencia
            </h1>
            <p data-animar-texto class="mt-1 text-sm text-zinc-500">
                Personaliza exclusivamente el tema del menú lateral. El resto de la interfaz se mantiene en superficie clara institucional.
            </p>
        </div>
    </header>

    {{-- Selector Principal (8 cols — con icono) --}}
    <section class="col-span-full lg:col-span-8 rounded-2xl bg-white p-5 sm:p-6 shadow-atlas-card">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-5 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-marca-50 text-marca">
                    <i data-lucide="panel-left" class="w-4 h-4" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 class="font-display text-base sm:text-lg font-bold text-zinc-900">Tema del Menú Lateral (Sidebar)</h2>
                    <p class="text-xs sm:text-sm text-zinc-500 mt-0.5">Selecciona cómo prefieres visualizar la barra de navegación izquierda.</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-md bg-grafito-800 px-2.5 py-1 text-xs font-semibold text-white">
                <i data-lucide="hard-drive" class="w-3.5 h-3.5 text-white" aria-hidden="true"></i>
                Guardado en este navegador
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            {{-- Opción: Oscuro Grafito --}}
            <button
                type="button"
                data-opcion-tema-sidebar="dark"
                aria-pressed="true"
                class="group relative flex flex-col text-left rounded-2xl border border-slate-200 bg-slate-50/70 p-4 transition-[transform,border-color,background-color,box-shadow] duration-250 ease-(--ease-atlas-tactile) hover:border-marca-300 hover:bg-white active:scale-[0.985] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
            >
                {{-- Miniatura visual realista --}}
                <div class="w-full h-36 rounded-xl border border-slate-200/80 bg-slate-100/90 p-2.5 mb-4 flex gap-2 overflow-hidden">
                    <div class="w-1/4 h-full rounded-lg bg-grafito-950 p-1.5 flex flex-col justify-between shrink-0">
                        <div class="space-y-1.5">
                            <div class="h-2.5 w-full rounded-sm bg-grafito-700/80"></div>
                            <div class="h-2 w-full rounded-sm bg-marca-500/80"></div>
                            <div class="h-2 w-4/5 rounded-sm bg-grafito-800"></div>
                            <div class="h-2 w-3/4 rounded-sm bg-grafito-800"></div>
                        </div>
                        <div class="flex items-center gap-1">
                            <div class="w-3 h-3 rounded-full bg-grafito-700"></div>
                            <div class="h-1.5 flex-1 rounded-sm bg-grafito-700"></div>
                        </div>
                    </div>
                    <div class="flex-1 flex flex-col gap-2">
                        <div class="h-5 w-full rounded-md bg-white border border-slate-200/70 flex items-center justify-end px-1.5 gap-1">
                            <div class="w-2 h-2 rounded-full bg-slate-200"></div>
                            <div class="w-2 h-2 rounded-full bg-marca-200"></div>
                        </div>
                        <div class="flex-1 rounded-lg bg-white border border-slate-200/70 p-2 grid grid-cols-3 gap-1.5">
                            <div class="col-span-2 rounded-md bg-marca-50 border border-marca-100"></div>
                            <div class="rounded-md bg-marca"></div>
                            <div class="rounded-md bg-slate-100"></div>
                            <div class="rounded-md bg-slate-100"></div>
                            <div class="rounded-md bg-slate-100"></div>
                        </div>
                        <div class="h-3 w-full rounded-md bg-white border border-slate-200/70"></div>
                    </div>
                </div>

                <div class="flex items-start justify-between gap-3 w-full">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-display text-sm font-bold text-zinc-900">Oscuro (Grafito)</span>
                            <span class="inline-flex items-center rounded-md bg-marca px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white">
                                Recomendado
                            </span>
                        </div>
                        <p class="text-xs text-zinc-500 mt-1 leading-relaxed">
                            Carbón azulado amigable (<code class="text-[11px] font-mono text-zinc-700">#111622</code>) que enmarca el contenido claro con contraste elegante.
                        </p>
                    </div>
                    <span data-tema-check class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-slate-300 bg-white text-white transition-colors duration-200">
                        <i data-lucide="check" class="w-3.5 h-3.5" aria-hidden="true"></i>
                    </span>
                </div>
            </button>

            {{-- Opción: Claro Blanco --}}
            <button
                type="button"
                data-opcion-tema-sidebar="light"
                aria-pressed="false"
                class="group relative flex flex-col text-left rounded-2xl border border-slate-200 bg-slate-50/70 p-4 transition-[transform,border-color,background-color,box-shadow] duration-250 ease-(--ease-atlas-tactile) hover:border-marca-300 hover:bg-white active:scale-[0.985] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
            >
                {{-- Miniatura visual realista --}}
                <div class="w-full h-36 rounded-xl border border-slate-200/80 bg-slate-100/90 p-2.5 mb-4 flex gap-2 overflow-hidden">
                    <div class="w-1/4 h-full rounded-lg bg-white border border-slate-200/80 p-1.5 flex flex-col justify-between shrink-0">
                        <div class="space-y-1.5">
                            <div class="h-2.5 w-full rounded-sm bg-marca/15"></div>
                            <div class="h-2 w-full rounded-sm bg-marca-100"></div>
                            <div class="h-2 w-4/5 rounded-sm bg-slate-100"></div>
                            <div class="h-2 w-3/4 rounded-sm bg-slate-100"></div>
                        </div>
                        <div class="flex items-center gap-1">
                            <div class="w-3 h-3 rounded-full bg-slate-200"></div>
                            <div class="h-1.5 flex-1 rounded-sm bg-slate-200"></div>
                        </div>
                    </div>
                    <div class="flex-1 flex flex-col gap-2">
                        <div class="h-5 w-full rounded-md bg-white border border-slate-200/70 flex items-center justify-end px-1.5 gap-1">
                            <div class="w-2 h-2 rounded-full bg-slate-200"></div>
                            <div class="w-2 h-2 rounded-full bg-marca-200"></div>
                        </div>
                        <div class="flex-1 rounded-lg bg-white border border-slate-200/70 p-2 grid grid-cols-3 gap-1.5">
                            <div class="col-span-2 rounded-md bg-marca-50 border border-marca-100"></div>
                            <div class="rounded-md bg-marca"></div>
                            <div class="rounded-md bg-slate-100"></div>
                            <div class="rounded-md bg-slate-100"></div>
                            <div class="rounded-md bg-slate-100"></div>
                        </div>
                        <div class="h-3 w-full rounded-md bg-white border border-slate-200/70"></div>
                    </div>
                </div>

                <div class="flex items-start justify-between gap-3 w-full">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-display text-sm font-bold text-zinc-900">Claro (Blanco)</span>
                        </div>
                        <p class="text-xs text-zinc-500 mt-1 leading-relaxed">
                            Superficie blanca luminosa con bordes sutiles y acentos activos en azul institucional.
                        </p>
                    </div>
                    <span data-tema-check class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-slate-300 bg-white text-white transition-colors duration-200">
                        <i data-lucide="check" class="w-3.5 h-3.5" aria-hidden="true"></i>
                    </span>
                </div>
            </button>
        </div>
    </section>

    {{-- Card Resumen / Sincronización (4 cols) --}}
    <aside class="col-span-full lg:col-span-4 flex flex-col gap-4">
        <div class="relative min-h-52">
            <div class="atlas-scoop-tr absolute inset-0 rounded-2xl bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden">
                <div class="absolute bottom-0 right-0 w-28 h-28 translate-y-1/3 translate-x-1/4 rounded-full bg-[radial-gradient(circle,rgba(255,255,255,0.16),transparent_70%)] pointer-events-none"></div>
            </div>
            <div class="absolute top-0 right-0 z-20 flex h-10 w-10 items-center justify-center rounded-xl bg-white text-marca shadow-atlas-card">
                <i data-lucide="panel-left" class="w-5 h-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 text-white">
                <p class="text-xs font-semibold uppercase tracking-wider text-marca-200 pr-12">Tema activo actual</p>
                <p data-tema-actual-label class="font-display text-2xl font-bold text-white mt-2">Oscuro (Grafito)</p>
                <p class="text-xs text-marca-100/90 mt-3 leading-relaxed">
                    El cambio se aplica al instante y permanece sincronizado con el botón rápido de luna/sol en la barra superior.
                </p>
            </div>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-atlas-card flex flex-col gap-3 overflow-hidden">
            <div class="flex items-start gap-2.5 rounded-xl bg-sky-600 px-3.5 py-3 text-xs font-medium text-white leading-relaxed">
                <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5 text-white" aria-hidden="true"></i>
                <span>Esta opción modifica <strong>únicamente</strong> el menú lateral; el Header, Main y Footer mantienen siempre su diseño claro formal.</span>
            </div>

            <div class="atlas-dock-bottom">
                <button
                    type="button"
                    data-btn-restablecer-tema
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-medium text-zinc-700 shadow-atlas-card transition-[background-color,color,transform] duration-150 hover:bg-marca hover:text-white active:scale-[0.975] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    <i data-lucide="rotate-ccw" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
                    <span>Restablecer</span>
                </button>
            </div>
        </div>
    </aside>
</div>
@endsection
