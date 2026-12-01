{{-- Plantillas HTML estáticas del desglose detallado de solicitudes de vacaciones --}}
<template id="tpl-detalle-vacaciones">
    <div class="space-y-5">
        <section>
            <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-500">Períodos descontados</h3>
            <ul data-lista-periodos class="space-y-2"></ul>
        </section>
        <section data-seccion-reposos class="hidden">
            <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-500">Reposos que interrumpieron disfrute</h3>
            <ul data-lista-reposos class="space-y-2"></ul>
        </section>
        <section>
            <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-500">Historial de movimientos</h3>
            <ul data-lista-historial class="space-y-2"></ul>
        </section>
    </div>
</template>
