{{-- Plantilla HTML estática del formulario dinámico para gestión de Tablas Maestras --}}
<template id="tpl-form-modal-catalogo">
    <form id="form-modal-catalogo" class="space-y-4" novalidate></form>
</template>

<template id="tpl-campo-input-catalogo">
    <div class="space-y-1.5">
        <label class="block text-sm font-medium text-zinc-900"></label>
        <input
            class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
        />
    </div>
</template>

<template id="tpl-campo-textarea-catalogo">
    <div class="space-y-1.5">
        <label class="block text-sm font-medium text-zinc-900"></label>
        <textarea
            rows="3"
            class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
        ></textarea>
    </div>
</template>
