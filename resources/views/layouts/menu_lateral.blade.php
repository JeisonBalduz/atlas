<!-- SIDEBAR FLOTANTE TIPO CARD (Scroll contenido en <nav>, sin recorte en esquinas) -->
<aside id="sidebar" data-expanded="true" data-theme="dark"
    class="w-20 data-[expanded=true]:w-64 h-[calc(100vh-2rem)] fixed left-4 top-4 bottom-4 rounded-2xl flex flex-col py-5 z-50 overflow-hidden shadow-atlas">

    <!-- Logo Header -->
    <div class="flex items-center h-10 px-5 mb-6 shrink-0">
        <div class="sidebar-brand-mark flex items-center justify-center w-10 h-10 shrink-0">
            <img src="/assets/icons/logo_atlas.svg" width="38" height="38" class="object-contain w-9 h-9" alt="Logo Atlas">
        </div>
        <span
            class="sidebar-brand-title font-display ml-3.5 text-xl font-bold tracking-tight text-marca whitespace-nowrap sidebar-text">ATLAS</span>
    </div>

    <!-- Navegación Principal (Scroll interno oculto que no choca con esquinas) -->
    <nav class="flex flex-col flex-1 min-h-0 w-full gap-1 px-3 overflow-y-auto overflow-x-hidden">

        <!-- Inicio -->
        <div class="menu-item-container" data-menu="inicio">
            <a href="/inicio"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="house" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Inicio</span>
                </div>
            </a>
        </div>

        <!-- Portal -->
        <div class="menu-item-container" data-menu="mi_portal">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="user-round-cog" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Portal</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/mi-portal/vacaciones"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Vacaciones
                        </a>
                        <a href="/mi-portal/ausencias"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Ausencias
                        </a>
                        <a href="/mi-portal/perfil"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Perfil
                        </a>
                        <a href="/mi-portal/familiares"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Familiares
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Nómina -->
        <div class="menu-item-container" data-menu="nomina">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="users" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Nómina</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/empleado/registrar"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Nuevo empleado
                        </a>
                        <a href="/empleado/registrar/familiar"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Nuevo familiar
                        </a>
                        <a href="/empleado/registros"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Empleados
                        </a>
                        <a href="/empleado/registros/familiar"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Familiares
                        </a>
                        <a href="/jubilados"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Jubilados
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Movimientos -->
        <div class="menu-item-container" data-menu="movimientos">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="arrow-left-right" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Movimientos</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/ingresos"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Ingresos
                        </a>
                        <a href="/ingresos/jefatura"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Jefatura
                        </a>
                        <a href="/egresos"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Egresos
                        </a>
                        <a href="/traslados"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Traslados
                        </a>
                        <a href="/movimientos/historial"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Historial
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Catálogos -->
        <div class="menu-item-container" data-menu="tablasmaestras">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="bookmark" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Catálogos</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/tablasmaestras"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Tablas
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Beneficios -->
        <div class="menu-item-container" data-menu="beneficios">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="heart-handshake" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Beneficios</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/beneficios"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Asignar
                        </a>
                        <a href="/beneficios/precarga"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Precarga
                        </a>
                        <a href="/beneficios/detalles"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Detalles
                        </a>
                        <a href="/hcm"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            HCM
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vacaciones -->
        <div class="menu-item-container" data-menu="vacaciones">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="palmtree" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Vacaciones</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/vacaciones"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Vacaciones
                        </a>
                        <a href="/vacaciones/colectivas/precarga"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Precarga
                        </a>
                        <a href="/vacaciones/detalles"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Detalles
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ausencias -->
        <div class="menu-item-container" data-menu="ausencias">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="user-minus" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Ausencias</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/ausencia"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Permisos
                        </a>
                        <a href="/ausencia/detalles"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Detalles
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Asistencias -->
        <div class="menu-item-container" data-menu="asistencias">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="calendar-check-2" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Asistencias</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/asistencia"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Asistencias
                        </a>
                        <a href="/asistencia/empleado"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Marcar
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Usuarios -->
        <div class="menu-item-container" data-menu="usuarios">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="user-cog" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Usuarios</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/usuarios"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Usuarios
                        </a>
                        <a href="/roles-permisos"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Roles
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Archivo -->
        <div class="menu-item-container" data-menu="archivo">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="folder-open" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Archivo</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/ficha-tecnica"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Ficha
                        </a>
                        <a href="/archivos/cargar"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Cargar
                        </a>
                        <a href="/archivos"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Archivos
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Administrador -->
        <div class="menu-item-container" data-menu="administrador">
            <button type="button"
                class="cursor-pointer menu-btn w-full h-11 flex items-center justify-start rounded-xl text-slate-600 hover:text-marca hover:bg-marca-50/80 active:scale-[0.98] transition-colors duration-150 px-[18px] group relative">
                <div class="flex items-center gap-3.5">
                    <i data-lucide="database" class="w-5 h-5 shrink-0"></i>
                    <span class="text-sm font-medium whitespace-nowrap sidebar-text">Admin</span>
                </div>
                <i data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-hover:text-marca shrink-0 sidebar-text chevron"></i>
            </button>
            <div
                class="accordion-content grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr]">
                <div class="overflow-hidden">
                    <div class="relative flex flex-col gap-0.5 py-1 ml-6">
                        <div class="sidebar-subline absolute left-0 border-l-2 top-2 bottom-2 border-slate-200"></div>
                        <a href="/base-datos"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Respaldos
                        </a>
                        <a href="/auditoria"
                            class="py-2 pl-4 pr-3 ml-1 rounded-xl text-sm transition-colors duration-150 text-slate-500 hover:text-marca hover:bg-marca-50/60">
                            Auditoría
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </nav>

    <!-- Avatar Usuario Abajo Expandible -->
    <div class="sidebar-footer w-full px-5 mt-4 pt-4 border-t border-slate-100 shrink-0">
        <div class="flex items-center w-full h-11 text-left group">
            @php
                $nombreSidebar = trim((string) ($usuario->username ?? $usuario->empleado_nombre ?? $usuario->nombre_usuario ?? 'U'));
                $partesSidebar = preg_split('/\s+/', $nombreSidebar, -1, PREG_SPLIT_NO_EMPTY) ?: ['U'];
                $inicialesSidebar = strtoupper(mb_substr($partesSidebar[0], 0, 1) . (isset($partesSidebar[1]) ? mb_substr($partesSidebar[1], 0, 1) : mb_substr($partesSidebar[0], 1, 1)));
            @endphp
            <div class="sidebar-avatar-ring inline-flex w-10 h-10 shrink-0 items-center justify-center rounded-full bg-marca text-xs font-bold text-white" aria-hidden="true">
                {{ $inicialesSidebar !== '' ? $inicialesSidebar : 'U' }}
            </div>
            <div class="flex flex-col justify-center flex-1 ml-3 truncate sidebar-text">
                <p class="sidebar-user-name text-sm font-semibold leading-tight text-slate-800 truncate">{{ $usuario->username ?? $usuario->empleado_nombre ?? $usuario->nombre_usuario ?? 'Usuario' }}</p>
                <p class="sidebar-user-role text-[11px] font-semibold text-marca-600 mt-0.5 uppercase tracking-wider truncate">{{ $usuario->role ?? $usuario->rol ?? 'Usuario' }}</p>
            </div>
        </div>
    </div>
</aside>

<!-- BURBUJA DE SUBMENÚ DEL SIDEBAR -->
<div id="sidebar-bubble" data-theme="dark"
    class="fixed transition-[opacity,transform] duration-160 ease-(--ease-atlas-out) origin-top-left transform scale-95 opacity-0 pointer-events-none z-100">
    <div
        class="sidebar-bubble-card bg-white rounded-2xl py-2 min-w-52 shadow-atlas-modal transition-colors duration-160">
        <ul id="sidebar-bubble-list" class="flex flex-col gap-0.5 text-sm font-medium text-slate-600">
            <!-- Se llena con JS -->
        </ul>
    </div>
</div>

<script nonce="{{ $csp_nonce ?? '' }}">
    (function () {
        var root = document.documentElement;
        var tema = root.getAttribute('data-sidebar-theme') === 'light' ? 'light' : 'dark';
        var expandido = root.getAttribute('data-sidebar-expanded') === 'false' ? 'false' : 'true';
        var sb = document.getElementById('sidebar');
        var bb = document.getElementById('sidebar-bubble');
        if (sb) {
            sb.setAttribute('data-theme', tema);
            sb.setAttribute('data-expanded', expandido);
        }
        if (bb) bb.setAttribute('data-theme', tema);
    })();
</script>

@push('scripts')
<script type="module" src="/js/menuLateral.js"></script>
@endpush
