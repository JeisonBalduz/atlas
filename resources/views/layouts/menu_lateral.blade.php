@push('styles')
<style>
    /* Barra de desplazamiento clara y discreta exclusiva del sidebar */
    #sidebar::-webkit-scrollbar {
        width: 5px;
    }

    #sidebar::-webkit-scrollbar-track {
        background: transparent;
    }

    #sidebar::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        /* slate-300 */
        border-radius: 9999px;
    }

    #sidebar::-webkit-scrollbar-thumb:hover {
        background-color: #94a3b8;
        /* slate-400 */
    }

    /* Tema oscuro opcional del sidebar (restaurable con botón en header) */
    #sidebar[data-theme="dark"] {
        background-color: #18181b;
        border-right-color: #27272a;
    }

    #sidebar[data-theme="dark"]::-webkit-scrollbar-thumb {
        background-color: #27272a;
    }

    #sidebar[data-theme="dark"]::-webkit-scrollbar-thumb:hover {
        background-color: #3f3f46;
    }

    #sidebar[data-theme="dark"] .sidebar-brand-title {
        color: #ffffff;
    }

    #sidebar[data-theme="dark"] .menu-btn {
        color: #a1a1aa;
    }

    #sidebar[data-theme="dark"] .menu-btn:hover {
        color: #ffffff;
        background-color: #27272a;
    }

    #sidebar[data-theme="dark"] .menu-btn.atlas-menu-activo {
        color: #ffffff;
        background-color: #27272a;
    }

    #sidebar[data-theme="dark"] .menu-btn .chevron {
        color: #71717a;
    }

    #sidebar[data-theme="dark"] .menu-btn:hover .chevron {
        color: #ffffff;
    }

    #sidebar[data-theme="dark"] .sidebar-subline {
        border-color: #3f3f46;
    }

    #sidebar[data-theme="dark"] .accordion-content a {
        color: #a1a1aa;
    }

    #sidebar[data-theme="dark"] .accordion-content a:hover,
    #sidebar[data-theme="dark"] .accordion-content a.atlas-menu-activo {
        color: #ffffff;
        background-color: rgba(39, 39, 42, 0.75);
    }

    #sidebar[data-theme="dark"] .sidebar-footer {
        border-top-color: #27272a;
    }

    #sidebar[data-theme="dark"] .sidebar-avatar-ring {
        border-color: #27272a;
    }

    #sidebar[data-theme="dark"] .sidebar-user-name {
        color: #ffffff;
    }

    #sidebar[data-theme="dark"] .sidebar-user-role {
        color: #71717a;
    }

    #sidebar-bubble[data-theme="dark"] .sidebar-bubble-card {
        background-color: #18181b;
        border-color: #27272a;
        box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.5);
    }

    #sidebar-bubble[data-theme="dark"] #sidebar-bubble-list {
        color: #d4d4d8;
    }

    #sidebar-bubble[data-theme="dark"] #sidebar-bubble-list a {
        color: #d4d4d8;
    }

    #sidebar-bubble[data-theme="dark"] #sidebar-bubble-list a:hover,
    #sidebar-bubble[data-theme="dark"] #sidebar-bubble-list a.atlas-menu-activo {
        color: #ffffff;
        background-color: rgba(39, 39, 42, 0.8);
    }

    /* Transición rápida, nítida y sincronizada (200ms) entre sidebar y main */
    #sidebar {
        transform: translateZ(0);
        contain: layout style;
        transition: width 200ms cubic-bezier(0.2, 0.8, 0.2, 1),
                    background-color 200ms ease,
                    border-color 200ms ease !important;
    }

    #main-content {
        transition: margin-left 200ms cubic-bezier(0.2, 0.8, 0.2, 1) !important;
    }

    body.atlas-sidebar-transicion #sidebar {
        overflow-y: hidden !important;
        will-change: width;
    }

    body.atlas-sidebar-transicion #main-content {
        will-change: margin-left;
    }

    #sidebar .sidebar-text {
        opacity: 1;
        transition: opacity 140ms ease-out 40ms;
    }

    #sidebar[data-expanded="false"] .sidebar-text {
        opacity: 0;
        pointer-events: none;
        transition: opacity 70ms ease-out 0ms;
    }

    #hamburger-btn svg {
        transition: transform 180ms ease-out;
    }

    #hamburger-btn:active svg {
        transform: scale(0.9);
    }

    #sidebar .chevron {
        position: absolute;
        right: 14px;
        top: 50%;
        margin-top: -8px;
        transition: transform 200ms cubic-bezier(0.2, 0.8, 0.2, 1), opacity 140ms ease-out 40ms;
    }

    #sidebar[data-expanded="false"] .chevron {
        transition: transform 160ms ease-out, opacity 70ms ease-out 0ms;
    }

    #sidebar[data-expanded="false"] .accordion-content {
        pointer-events: none;
    }

    @media (prefers-reduced-motion: reduce) {
        #sidebar,
        #main-content,
        #sidebar .sidebar-text,
        #sidebar .chevron,
        #hamburger-btn svg {
            transition: none !important;
        }
    }
</style>
@endpush
<!-- SIDEBAR BLANCO ARMÓNICO (Abierto por defecto, alternable a oscuro desde el header) -->
<aside id="sidebar" data-expanded="true" data-theme="light"
    class="w-20 data-[expanded=true]:w-64 bg-white h-screen fixed left-0 top-0 flex flex-col py-6 z-50 overflow-y-auto overflow-x-hidden border-r border-slate-200/90 shadow-[0_15px_30px_rgba(0,0,0,0.05)]">

    <!-- Logo Header -->
    <div class="flex items-center h-10 px-5 mb-8 shrink-0">
        <div class="flex items-center justify-center w-10 h-10 overflow-hidden rounded-xl shrink-0">
            <img src="/assets/icons/logo_atlas.png" class="object-cover w-full h-full" alt="Atlas Logo">
        </div>
        <span
            class="sidebar-brand-title ml-4 text-xl font-bold tracking-tight text-marca whitespace-nowrap sidebar-text">ATLAS</span>
    </div>

    <!-- Navegación Principal -->
    @php
        $puedeVer = static fn (string $permiso): bool => \App\Services\ContextoSesion::tienePermiso($permiso);
        $puedeVerAlguno = static fn (array $permisos): bool => \App\Services\ContextoSesion::tieneAlgunPermiso($permisos);
    @endphp
    <nav class="flex flex-col flex-1 w-full gap-1.5 px-3">

        <!-- Inicio -->
        <div class="menu-item-container" data-menu="inicio">
            <a href="/inicio"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="house" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span
                        class="text-sm font-medium whitespace-nowrap sidebar-text">Inicio</span>
                </div>
            </a>
        </div>

        <!-- Portal (Autogestión Empleado) -->
        @if ($puedeVerAlguno(['portalEmpleado.vacaciones', 'portalEmpleado.ausencias', 'portalEmpleado.perfil', 'portalEmpleado.familiares']))
        <div class="menu-item-container" data-menu="mi_portal">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="user-round-cog" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Portal</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1.5 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        @if ($puedeVer('portalEmpleado.vacaciones'))
                        <a href="/mi-portal/vacaciones"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Vacaciones
                        </a>
                        @endif
                        @if ($puedeVer('portalEmpleado.ausencias'))
                        <a href="/mi-portal/ausencias"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Permisos y Reposos
                        </a>
                        @endif
                        @if ($puedeVer('portalEmpleado.perfil'))
                        <a href="/mi-portal/perfil"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Perfil
                        </a>
                        @endif
                        @if ($puedeVer('portalEmpleado.familiares'))
                        <a href="/mi-portal/familiares"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Carga Familiar
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Nómina -->
        @if ($puedeVerAlguno(['registroEmpleado.crear', 'registroEmpleado.ver', 'registroFamiliar.crear', 'registroFamiliar.ver', 'jubilados.ver']))
        <div class="menu-item-container" data-menu="nomina">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="users" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span
                        class="text-sm font-medium whitespace-nowrap sidebar-text">Nómina</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1.5 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        @if ($puedeVer('registroEmpleado.crear'))
                        <a href="/empleado/registrar"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Registrar empleado
                        </a>
                        @endif
                        @if ($puedeVer('registroFamiliar.crear'))
                        <a href="/empleado/registrar/familiar"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Registrar familiar
                        </a>
                        @endif
                        @if ($puedeVer('registroEmpleado.ver'))
                        <a href="/empleado/registros"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Ver Empleados
                        </a>
                        @endif
                        @if ($puedeVer('registroFamiliar.ver'))
                        <a href="/empleado/registros/familiar"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Ver Familiares
                        </a>
                        @endif
                        @if ($puedeVer('jubilados.ver'))
                        <a href="/jubilados"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Registro de Jubilados
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Movimientos de Personal -->
        @if ($puedeVerAlguno(['ingresos.ver', 'ingresos.jefatura', 'egresos.ver', 'movilizacion.ver', 'movimientosHistorial.ver']))
        <div class="menu-item-container" data-menu="movimientos">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="arrow-left-right" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Movimientos</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1.5 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        @if ($puedeVer('ingresos.ver'))
                        <a href="/ingresos"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Ingresos (Postulantes)
                        </a>
                        @endif
                        @if ($puedeVer('ingresos.jefatura'))
                        <a href="/ingresos/jefatura"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Revisión Jefatura
                        </a>
                        @endif
                        @if ($puedeVer('egresos.ver'))
                        <a href="/egresos"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Egresos
                        </a>
                        @endif
                        @if ($puedeVer('movilizacion.ver'))
                        <a href="/traslados"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Traslados
                        </a>
                        @endif
                        @if ($puedeVer('movimientosHistorial.ver'))
                        <a href="/movimientos/historial"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Historial de Movimientos
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Tablas Maestras -->
        <div class="menu-item-container" data-menu="tablasmaestras">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="bookmark" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span
                        class="text-sm font-medium whitespace-nowrap sidebar-text">Tablas Maestras</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1.5 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/tablasmaestras"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Tablas Maestras
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Beneficios -->
        <div class="menu-item-container" data-menu="beneficios">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="heart-handshake" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span
                        class="text-sm font-medium whitespace-nowrap sidebar-text">Beneficios</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1.5 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/beneficios"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Asignar beneficio
                        </a>
                        <a href="/beneficios/precarga"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Precarga de beneficios
                        </a>
                        <a href="/beneficios/detalles"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Detalles generales
                        </a>
                        <a href="/hcm"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Póliza HCM
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vacaciones -->
        <div class="menu-item-container" data-menu="vacaciones">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="palmtree" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span
                        class="text-sm font-medium whitespace-nowrap sidebar-text">Vacaciones</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1.5 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/vacaciones"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Gestionar vacaciones
                        </a>
                        <a href="/vacaciones/colectivas/precarga"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Precarga de vacaciones
                        </a>
                        <a href="/vacaciones/detalles"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Detalles generales
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ausencias -->
        <div class="menu-item-container" data-menu="ausencias">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="user-minus" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span
                        class="text-sm font-medium whitespace-nowrap sidebar-text">Ausencias</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1.5 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/ausencia"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Permisos y reposos
                        </a>
                        <a href="/ausencia/detalles"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Detalles generales
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Asistencias -->
        <div class="menu-item-container" data-menu="asistencias">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="calendar-check-2" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span
                        class="text-sm font-medium whitespace-nowrap sidebar-text">Asistencias</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1.5 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/asistencia"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Gestionar Asistencias
                        </a>
                        <a href="/asistencia/empleado"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Marcar Asistencia
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Usuarios -->
        <div class="menu-item-container" data-menu="usuarios">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="user-cog" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span
                        class="text-sm font-medium whitespace-nowrap sidebar-text">Usuarios</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1.5 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/usuarios"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Gestionar Usuarios
                        </a>
                        <a href="/roles-permisos"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Roles y Permisos
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Archivo -->
        <div class="menu-item-container" data-menu="archivo">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="folder-open" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span
                        class="text-sm font-medium whitespace-nowrap sidebar-text">Archivo</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1.5 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/ficha-tecnica"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Ficha técnica
                        </a>
                        <a href="/archivos/cargar"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Cargar archivos
                        </a>
                        <a href="/archivos"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Archivos
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Administrador -->
        <div class="menu-item-container" data-menu="administrador">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-2xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-200 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="database" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-105"></i>
                    <span
                        class="text-sm font-medium whitespace-nowrap sidebar-text">Administrador</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1.5 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/base-datos"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Base de datos
                        </a>
                        <a href="/auditoria"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-all duration-200 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Auditoría
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </nav>

    <!-- Avatar Usuario Abajo Expandible -->
    <div class="sidebar-footer w-full px-5 mt-6 pt-4 border-t border-slate-100">
        <div class="flex items-center w-full h-12 text-left rounded-full group">
            <div
                class="sidebar-avatar-ring w-10 h-10 overflow-hidden transition-colors border-2 rounded-full shrink-0 border-slate-200 group-hover:border-marca-300">
                <img src="/assets/icons/usuarioPrueba.webp" class="object-cover w-full h-full shrink-0" alt="User">
            </div>
            <div
                class="flex flex-col justify-center flex-1 ml-3 truncate sidebar-text">
                <p class="sidebar-user-name text-sm font-semibold leading-tight text-slate-800 truncate">{{ $usuario->username ?? $usuario->empleado_nombre ?? $usuario->nombre_usuario ?? 'Usuario' }}</p>
                <p class="sidebar-user-role text-[11px] font-semibold text-marca-600 mt-0.5 uppercase tracking-wider truncate">{{ $usuario->role ?? $usuario->rol ?? 'Usuario' }}</p>
            </div>
        </div>
    </div>
</aside>

<!-- BURBUJA DE SUBMENÚ DEL SIDEBAR (Blanca armónica o oscura según tema) -->
<div id="sidebar-bubble" data-theme="light"
    class="fixed transition-all duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] origin-top-left transform scale-95 opacity-0 pointer-events-none z-100">
    <div
        class="sidebar-bubble-card bg-white/95 backdrop-blur-md border border-slate-200 rounded-2xl py-2 min-w-56 shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-colors duration-200">
        <ul id="sidebar-bubble-list" class="flex flex-col gap-0.5 text-sm font-medium text-slate-600">
            <!-- Se llena con JS -->
        </ul>
    </div>
</div>

@push('scripts')
<script type="module" src="/js/menuLateral.js"></script>
@endpush
