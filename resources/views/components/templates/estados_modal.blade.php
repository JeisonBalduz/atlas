{{-- Plantillas HTML estáticas globales para estados de carga, vacío y error --}}
<template id="tpl-estado-cargando">
    <div class="flex flex-col items-center justify-center gap-3 py-10 text-center" role="status" aria-live="polite">
        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-marca-50 text-marca">
            <i data-lucide="loader-2" class="h-5 w-5 animate-spin" aria-hidden="true"></i>
        </div>
        <div class="space-y-1">
            <p data-estado-mensaje class="text-sm font-medium text-zinc-900">Consultando información...</p>
            <p data-estado-subtitulo class="hidden text-xs text-zinc-500"></p>
        </div>
    </div>
</template>

<template id="tpl-estado-vacio">
    <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center">
        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-marca-100 text-marca-800">
            <i data-estado-icono data-lucide="inbox" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="max-w-sm space-y-1">
            <p data-estado-titulo class="text-sm font-semibold text-zinc-900">Sin registros disponibles</p>
            <p data-estado-descripcion class="hidden text-xs text-zinc-500"></p>
        </div>
    </div>
</template>

<template id="tpl-estado-error">
    <div class="flex flex-col items-center justify-center gap-4 py-10 text-center">
        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-red-50 text-red-600">
            <i data-lucide="alert-circle" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="space-y-1">
            <p data-estado-titulo class="text-sm font-semibold text-zinc-900">No se pudo cargar la información</p>
            <p data-estado-mensaje class="text-xs text-zinc-500"></p>
        </div>
        <button
            type="button"
            data-estado-reintentar
            class="hidden inline-flex items-center gap-1.5 rounded-lg bg-zinc-900 px-3.5 py-2 text-xs font-semibold text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-zinc-800 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 cursor-pointer"
        >
            <i data-lucide="refresh-cw" class="h-3.5 w-3.5" aria-hidden="true"></i>
            <span data-estado-reintentar-texto>Reintentar</span>
        </button>
    </div>
</template>
