{{-- Plantillas HTML estáticas compartidas para el modal de carga familiar --}}
<template id="tpl-modal-familiares-vacio">
    <div class="flex flex-col items-center justify-center gap-4 py-10 text-center">
        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-zinc-500">
            <i data-lucide="users" class="h-6 w-6" aria-hidden="true"></i>
        </div>
        <div class="max-w-sm space-y-1">
            <p class="text-sm font-semibold text-zinc-900">Este trabajador no tiene familiares registrados</p>
            <p class="text-xs text-zinc-500">Puedes asociar su carga familiar ahora mismo usando el botón inferior.</p>
        </div>
        <a
            data-enlace-asignar-familiar
            href="/empleado/registrar/familiar"
            class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2"
        >
            <i data-lucide="user-plus" class="h-4 w-4" aria-hidden="true"></i>
            <span>Asignar familiar a este trabajador</span>
        </a>
    </div>
</template>

<template id="tpl-modal-familiares-tabla">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
            <div class="text-xs text-zinc-600">
                Total registrados: <strong data-total-familiares class="text-zinc-900">0</strong>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @component('components.boton_refrescar_tabla', [
                    'titulo' => 'Refrescar carga familiar del trabajador',
                ])
                @endcomponent
                <a
                    data-enlace-agregar-familiar
                    href="/empleado/registrar/familiar"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-marca px-3 py-1.5 text-xs font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2"
                >
                    <i data-lucide="user-plus" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>Agregar familiar</span>
                </a>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                    <tr>
                        <th class="px-3.5 py-2.5">Cédula</th>
                        <th class="px-3.5 py-2.5">Nombre completo</th>
                        <th class="px-3.5 py-2.5">Parentesco</th>
                        <th class="px-3.5 py-2.5">Nacimiento / Edad</th>
                        <th class="px-3.5 py-2.5 text-center">Género</th>
                        <th class="px-3.5 py-2.5 text-center">Tomo / Folio</th>
                        <th class="px-3.5 py-2.5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody data-tbody-familiares class="divide-y divide-slate-100 bg-white"></tbody>
            </table>
        </div>
    </div>
</template>
