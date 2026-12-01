{{-- Plantillas HTML estáticas para grupos de permisos en modal y formulario de usuarios --}}
<template id="tpl-form-permisos-usuario">
    <form id="form-permisos-usuario" class="space-y-3 max-h-[60vh] overflow-y-auto pr-1" novalidate>
        <div class="flex items-center justify-between gap-2 pb-1">
            <span class="text-xs font-medium text-zinc-500">Marca o desmarca los permisos específicos de esta cuenta.</span>
            <div class="flex items-center gap-2">
                <button type="button" data-marcar-todos="1" class="rounded-lg bg-slate-200 px-2.5 py-1 text-xs font-medium text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-slate-300 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">Marcar todos</button>
                <button type="button" data-marcar-todos="0" class="rounded-lg bg-slate-200 px-2.5 py-1 text-xs font-medium text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-slate-300 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">Ninguno</button>
            </div>
        </div>
        <div data-slot-grupos-permisos class="space-y-3"></div>
    </form>
</template>

<template id="tpl-grupo-permisos">
    <section class="rounded-2xl border border-slate-200 bg-slate-50 p-3.5 space-y-2.5">
        <h4 data-grupo-titulo class="text-xs font-bold uppercase tracking-wider text-zinc-600"></h4>
        <div data-grupo-checks class="grid grid-cols-1 gap-2"></div>
    </section>
</template>

<template id="tpl-item-permiso">
    <label class="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-white p-2.5 text-xs hover:bg-slate-50 cursor-pointer">
        <input type="checkbox" name="permiso_ids[]" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
        <span class="min-w-0">
            <strong data-permiso-codigo class="block text-zinc-900"></strong>
            <span data-permiso-descripcion class="block text-zinc-500"></span>
        </span>
    </label>
</template>
